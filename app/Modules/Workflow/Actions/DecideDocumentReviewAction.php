<?php

namespace App\Modules\Workflow\Actions;

use App\Models\Document;
use App\Models\DocumentApproval;
use App\Models\DocumentReview;
use App\Models\ExtractedDocumentData;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecideDocumentReviewAction
{
  public function __construct(
    private readonly CreateVerifiedDocumentSnapshotAction $snapshotAction,
    private readonly DocumentWorkflowStateTransitionAction $stateTransition,
    private readonly AuditLogService $auditLogService
  ) {}

  public function execute(
    DocumentReview $review,
    User $reviewer,
    string $decision,
    ?string $reason = null
  ): DocumentApproval {
    if (! in_array($decision, [
      DocumentApproval::DECISION_APPROVED,
      DocumentApproval::DECISION_REJECTED,
    ], true)) {
      throw ValidationException::withMessages([
        'decision' => 'Keputusan review tidak valid.',
      ]);
    }

    if (
      $decision === DocumentApproval::DECISION_REJECTED
      && blank($reason)
    ) {
      throw ValidationException::withMessages([
        'reason' => 'Alasan penolakan wajib diisi.',
      ]);
    }

    return DB::transaction(function () use (
      $review,
      $reviewer,
      $decision,
      $reason
    ) {
      $document = Document::query()
        ->lockForUpdate()
        ->findOrFail($review->document_id);

      $lockedReview = DocumentReview::query()
        ->lockForUpdate()
        ->findOrFail($review->id);

      if (! $reviewer->is_active || ! $reviewer->hasRole('manager')) {
        throw ValidationException::withMessages([
          'review' => 'Hanya Manager aktif yang dapat memutuskan review.',
        ]);
      }

      $requiredPermission = $decision === DocumentApproval::DECISION_APPROVED
        ? 'reviews.approve'
        : 'reviews.reject';

      if (! $reviewer->can($requiredPermission)) {
        throw ValidationException::withMessages([
          'review' => 'Anda tidak memiliki izin untuk melakukan keputusan ini.',
        ]);
      }

      if ((int) $lockedReview->assigned_to !== (int) $reviewer->id) {
        throw ValidationException::withMessages([
          'review' => 'Review ini tidak ditugaskan kepada akun Anda.',
        ]);
      }

      if (
        $lockedReview->status !== DocumentReview::STATUS_PENDING
        || $document->status !== Document::STATUS_PENDING_REVIEW
      ) {
        throw ValidationException::withMessages([
          'review' => 'Review sudah tidak berada dalam status pending.',
        ]);
      }

      if (
        DocumentApproval::query()
        ->where('document_review_id', $lockedReview->id)
        ->exists()
      ) {
        throw ValidationException::withMessages([
          'review' => 'Keputusan untuk review ini sudah pernah dibuat.',
        ]);
      }

      $extraction = ExtractedDocumentData::query()
        ->whereKey($lockedReview->extracted_document_data_id)
        ->where('document_id', $document->id)
        ->lockForUpdate()
        ->first();

      if (! $extraction) {
        throw ValidationException::withMessages([
          'review' => 'Data extraction yang terhubung dengan review tidak ditemukan.',
        ]);
      }

      $now = now();

      $approval = DocumentApproval::query()->create([
        'document_review_id' => $lockedReview->id,
        'reviewer_id' => $reviewer->id,
        'decision' => $decision,
        'reason' => $decision === DocumentApproval::DECISION_REJECTED
          ? trim($reason)
          : null,
        'decided_at' => $now,
      ]);

      $lockedReview->update([
        'status' => $decision,
        'completed_at' => $now,
      ]);

      $targetStatus = $decision === DocumentApproval::DECISION_APPROVED
        ? Document::STATUS_APPROVED
        : Document::STATUS_REJECTED;

      $this->stateTransition->execute(
        $document,
        [Document::STATUS_PENDING_REVIEW],
        $targetStatus
      );

      if ($decision === DocumentApproval::DECISION_APPROVED) {
        $this->snapshotAction->execute(
          $approval,
          $document,
          $extraction
        );
      }

      // Record the final review decision.
      $event = $decision === DocumentApproval::DECISION_APPROVED
        ? 'document.approved'
        : 'document.rejected';

      $description = $decision === DocumentApproval::DECISION_APPROVED
        ? 'Document review approved by manager.'
        : 'Document review rejected by manager.';

      $this->auditLogService->record(
        $reviewer,
        $approval,
        $event,
        $description,
        [
          'document_id' => $document->id,
          'document_code' => $document->document_code,
          'review_id' => $lockedReview->id,
          'review_round' => $lockedReview->review_round,
          'extraction_id' => $extraction->id,
          'extraction_version' => $extraction->extraction_version,
          'decision' => $decision,
        ]
      );

      return $approval->load([
        'review',
        'reviewer',
        'verifiedDocument.items',
      ]);
    }, 3);
  }
}
