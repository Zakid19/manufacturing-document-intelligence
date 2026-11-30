<?php

namespace App\Modules\Workflow\Actions;

use App\Models\Document;
use App\Models\DocumentReview;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignDocumentReviewAction
{
  public function __construct(
    private readonly AuditLogService $auditLogService
  ) {}

  public function execute(
    DocumentReview $review,
    User $manager,
    User $assignedBy
  ): DocumentReview {
    return DB::transaction(function () use (
      $review,
      $manager,
      $assignedBy
    ) {
      // Consistent lock order: document, review, manager.
      $document = Document::query()
        ->lockForUpdate()
        ->findOrFail($review->document_id);

      $lockedReview = DocumentReview::query()
        ->lockForUpdate()
        ->findOrFail($review->id);

      if (
        $lockedReview->status !== DocumentReview::STATUS_PENDING
        || $document->status !== Document::STATUS_PENDING_REVIEW
      ) {
        throw ValidationException::withMessages([
          'review' => 'Review ini tidak lagi berada dalam antrean review aktif.',
        ]);
      }

      if (
        ! $assignedBy->is_active
        || ! $assignedBy->can('reviews.assign')
      ) {
        throw new AuthorizationException(
          'Anda tidak memiliki izin untuk melakukan assignment review.'
        );
      }

      $lockedManager = User::query()
        ->lockForUpdate()
        ->findOrFail($manager->id);

      if (! $lockedManager->is_active) {
        throw ValidationException::withMessages([
          'manager_id' => 'Akun Manager yang dipilih tidak aktif.',
        ]);
      }

      if (! $lockedManager->hasRole('manager')) {
        throw ValidationException::withMessages([
          'manager_id' => 'Review hanya dapat ditugaskan kepada pengguna dengan role Manager.',
        ]);
      }

      $previousAssigneeId = $lockedReview->assigned_to;

      $lockedReview->update([
        'assigned_to' => $lockedManager->id,
      ]);

      // Record successful review assignment.
      $this->auditLogService->record(
        $assignedBy,
        $lockedReview,
        'document.review_assigned',
        'Document review assigned to a manager.',
        [
          'document_id' => $document->id,
          'document_code' => $document->document_code,
          'review_round' => $lockedReview->review_round,
          'previous_assignee_id' => $previousAssigneeId,
          'assigned_to' => $lockedManager->id,
          'assigned_by' => $assignedBy->id,
        ]
      );

      return $lockedReview->load([
        'document',
        'submitter',
        'assignee',
        'extractedDocumentData',
      ]);
    }, 3);
  }
}
