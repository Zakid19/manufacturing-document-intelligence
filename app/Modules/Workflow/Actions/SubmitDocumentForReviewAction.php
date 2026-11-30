<?php

namespace App\Modules\Workflow\Actions;

use App\Models\Document;
use App\Models\DocumentApproval;
use App\Models\DocumentReview;
use App\Models\DocumentValidation;
use App\Models\ExtractedDocumentData;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitDocumentForReviewAction
{
  public function __construct(
    private readonly DocumentWorkflowStateTransitionAction $stateTransition,
    private readonly AuditLogService $auditLogService
  ) {}

  public function execute(
    Document $document,
    User $user
  ): DocumentReview {
    return DB::transaction(function () use ($document, $user) {
      $lockedDocument = Document::query()
        ->lockForUpdate()
        ->findOrFail($document->id);

      if (! $user->is_active || ! $user->can('reviews.submit')) {
        throw new AuthorizationException(
          'Akun Anda tidak memiliki izin untuk mengajukan review.'
        );
      }

      if (! $lockedDocument->isOwnedBy($user)) {
        throw new AuthorizationException(
          'Kamu tidak memiliki akses untuk mengajukan dokumen ini.'
        );
      }

      $allowedStatuses = [
        Document::STATUS_EXTRACTED,
        Document::STATUS_NEEDS_CORRECTION,
        Document::STATUS_READY_FOR_REVIEW,
        Document::STATUS_REJECTED,
      ];

      if (! in_array($lockedDocument->status, $allowedStatuses, true)) {
        throw ValidationException::withMessages([
          'document' => 'Status dokumen belum memungkinkan untuk diajukan ke review.',
        ]);
      }

      /*
             * Previous review round.
             */
      $latestReview = DocumentReview::query()
        ->where('document_id', $lockedDocument->id)
        ->orderByDesc('review_round')
        ->lockForUpdate()
        ->first();

      $previousRejectedExtraction = null;

      if ($lockedDocument->status === Document::STATUS_REJECTED) {
        if (
          ! $latestReview
          || $latestReview->status !== DocumentReview::STATUS_REJECTED
        ) {
          throw ValidationException::withMessages([
            'review' => 'Riwayat penolakan terakhir tidak ditemukan atau tidak valid.',
          ]);
        }

        $previousApproval = DocumentApproval::query()
          ->where('document_review_id', $latestReview->id)
          ->lockForUpdate()
          ->first();

        if (
          ! $previousApproval
          || $previousApproval->decision !== DocumentApproval::DECISION_REJECTED
          || blank($previousApproval->reason)
        ) {
          throw ValidationException::withMessages([
            'review' => 'Alasan penolakan pada review sebelumnya tidak ditemukan.',
          ]);
        }

        $previousRejectedExtraction = ExtractedDocumentData::query()
          ->whereKey($latestReview->extracted_document_data_id)
          ->where('document_id', $lockedDocument->id)
          ->first();

        if (! $previousRejectedExtraction) {
          throw ValidationException::withMessages([
            'extraction' => 'Extraction yang ditolak pada review sebelumnya tidak ditemukan.',
          ]);
        }
      }

      /*
             * Latest extraction.
             */
      $extraction = ExtractedDocumentData::query()
        ->where('document_id', $lockedDocument->id)
        ->orderByDesc('extraction_version')
        ->lockForUpdate()
        ->first();

      if (! $extraction) {
        throw ValidationException::withMessages([
          'extraction' => 'Dokumen belum memiliki hasil extraction.',
        ]);
      }

      /*
             * Enforce correction after rejection.
             */
      if ($previousRejectedExtraction) {
        if (
          (int) $extraction->id
          === (int) $previousRejectedExtraction->id
        ) {
          throw ValidationException::withMessages([
            'extraction' => 'Dokumen harus memiliki extraction versi baru setelah penolakan.',
          ]);
        }

        if (
          (int) $extraction->based_on_extraction_id
          !== (int) $previousRejectedExtraction->id
        ) {
          throw ValidationException::withMessages([
            'extraction' => 'Extraction terbaru harus merupakan hasil koreksi dari extraction yang ditolak.',
          ]);
        }

        if (
          (int) $extraction->extraction_version
          <= (int) $previousRejectedExtraction->extraction_version
        ) {
          throw ValidationException::withMessages([
            'extraction' => 'Versi extraction terbaru harus lebih tinggi dari versi sebelumnya.',
          ]);
        }
      }

      /*
             * Validation check.
             */
      $validation = $extraction->validations()
        ->orderByDesc('id')
        ->first();

      if (! $validation) {
        throw ValidationException::withMessages([
          'validation' => 'Extraction belum memiliki hasil validasi. Jalankan validasi terlebih dahulu.',
        ]);
      }

      if ($validation->status === DocumentValidation::STATUS_FAILED) {
        throw ValidationException::withMessages([
          'validation' => 'Extraction masih memiliki kesalahan validasi yang harus diperbaiki.',
        ]);
      }

      /*
             * Prevent duplicate pending review.
             */
      $pendingReviewExists = DocumentReview::query()
        ->where('document_id', $lockedDocument->id)
        ->where('status', DocumentReview::STATUS_PENDING)
        ->exists();

      if ($pendingReviewExists) {
        throw ValidationException::withMessages([
          'review' => 'Dokumen sudah memiliki pengajuan review yang masih aktif.',
        ]);
      }

      /*
             * Create new review round.
             */
      $latestRound = DocumentReview::query()
        ->where('document_id', $lockedDocument->id)
        ->max('review_round');

      $nextRound = ((int) $latestRound) + 1;

      $review = $lockedDocument->reviews()->create([
        'extracted_document_data_id' => $extraction->id,
        'review_round' => $nextRound,
        'submitted_by' => $user->id,
        'assigned_to' => null,
        'status' => DocumentReview::STATUS_PENDING,
        'submitted_at' => now(),
        'completed_at' => null,
      ]);

      $this->stateTransition->execute(
        $lockedDocument,
        $allowedStatuses,
        Document::STATUS_PENDING_REVIEW
      );

      // Record successful review submission.
      $this->auditLogService->record(
        $user,
        $review,
        'document.submitted_for_review',
        'Document submitted for manager review.',
        [
          'document_id' => $lockedDocument->id,
          'document_code' => $lockedDocument->document_code,
          'review_round' => $nextRound,
          'extraction_id' => $extraction->id,
          'extraction_version' => $extraction->extraction_version,
          'validation_status' => $validation->status,
        ]
      );

      return $review->load([
        'document',
        'extractedDocumentData',
        'submitter',
      ]);
    }, 3);
  }
}
