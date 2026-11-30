<?php

namespace App\Modules\Processing\Services;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Modules\Documents\Services\PdfTextExtractionService;
use App\Modules\Intelligence\Actions\PersistDocumentExtractionAction;
use App\Modules\Intelligence\Services\DocumentClassificationService;
use App\Modules\Intelligence\Services\DocumentInformationExtractionService;
use App\Modules\Processing\Contracts\DocumentProcessingExecutor;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentProcessingPipelineExecutor implements DocumentProcessingExecutor
{
  public function __construct(
    private readonly PdfTextExtractionService $pdfTextExtractionService,
    private readonly DocumentClassificationService $classificationService,
    private readonly DocumentInformationExtractionService $informationExtractionService,
    private readonly PersistDocumentExtractionAction $persistDocumentExtractionAction,
    private readonly ProcessingAttemptLogger $logger,
  ) {}

  public function execute(DocumentProcessingAttempt $attempt): void
  {
    $attempt = DocumentProcessingAttempt::query()
      ->with(['document.file'])
      ->findOrFail($attempt->id);

    if (! $attempt->document) {
      throw new RuntimeException(
        'Processing attempt is not associated with a document.'
      );
    }

    if (! $attempt->document->file) {
      throw new RuntimeException(
        'The document file record could not be found.'
      );
    }

    // Idempotency: a completed extraction means this attempt has already
    // passed the persistence stage. Do not call the AI provider again.
    if ($attempt->extractedData()->exists()) {
      $this->markAsSucceeded($attempt);
      return;
    }

    $startedAt = hrtime(true);

    $pdfResult = $this->pdfTextExtractionService->extract(
      $attempt->document->file
    );

    $this->logger->log(
      $attempt,
      'pdf_extraction',
      'succeeded',
      'PDF text extraction completed.',
      [
        'page_count' => $pdfResult->pageCount,
        'character_count' => $pdfResult->characterCount,
        'has_extractable_text' => $pdfResult->hasExtractableText,
        'sha256_hash' => $pdfResult->sha256Hash,
      ],
      $this->durationInMilliseconds($startedAt)
    );

    $classification = $this->classificationService->classify(
      $attempt,
      $pdfResult
    );

    if ($classification->status !== 'classified') {
      $this->markAsClassificationOutcome(
        $attempt,
        $classification->status,
        $classification->reason
      );

      return;
    }

    // Refresh because classification service updates the attempt's
    // classified_document_type_id and classification_result.
    $attempt->refresh();

    $extractionStartedAt = hrtime(true);

    $extractionResult = $this->informationExtractionService->extract(
      $attempt,
      $pdfResult
    );

    $this->logger->log(
      $attempt,
      'information_extraction',
      'succeeded',
      'Document information extraction completed.',
      [
        'document_type_code' => $extractionResult->documentTypeCode,
        'item_count' => count($extractionResult->items),
        'evidence_count' => count($extractionResult->evidence),
      ],
      $this->durationInMilliseconds($extractionStartedAt)
    );

    $this->persistDocumentExtractionAction->execute(
      $attempt,
      $extractionResult
    );

    $this->markAsSucceeded($attempt);
  }

  private function markAsSucceeded(
    DocumentProcessingAttempt $attempt
  ): void {
    DB::transaction(function () use ($attempt): void {
      $lockedAttempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->findOrFail($attempt->id);

      if ($lockedAttempt->status === DocumentProcessingAttempt::STATUS_SUCCEEDED) {
        return;
      }

      $lockedAttempt->update([
        'status' => DocumentProcessingAttempt::STATUS_SUCCEEDED,
        'completed_at' => now(),
        'error_code' => null,
        'error_message' => null,
      ]);

      $lockedAttempt->document()->update([
        'status' => Document::STATUS_EXTRACTED,
      ]);

      $this->logger->log(
        $lockedAttempt,
        'orchestration',
        'succeeded',
        'Document processing pipeline completed.',
        [
          'extracted_document_data_id' => $lockedAttempt
            ->extractedData()
            ->value('id'),
        ]
      );
    }, 3);
  }

  private function markAsClassificationOutcome(
    DocumentProcessingAttempt $attempt,
    string $classificationStatus,
    ?string $reason
  ): void {
    DB::transaction(function () use (
      $attempt,
      $classificationStatus,
      $reason
    ): void {
      $lockedAttempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->findOrFail($attempt->id);

      $errorCode = 'CLASSIFICATION_' . strtoupper(
        preg_replace('/[^a-z0-9]+/i', '_', $classificationStatus)
      );

      $safeMessage = $reason
        ?: 'The document could not be classified as a supported document type.';

      $lockedAttempt->update([
        'status' => DocumentProcessingAttempt::STATUS_FAILED,
        'completed_at' => now(),
        'error_code' => $errorCode,
        'error_message' => mb_substr($safeMessage, 0, 1000),
      ]);

      $lockedAttempt->document()->update([
        'status' => Document::STATUS_PROCESSING_FAILED,
      ]);

      $this->logger->log(
        $lockedAttempt,
        'orchestration',
        'failed',
        'Processing stopped because classification did not produce a supported document type.',
        [
          'classification_status' => $classificationStatus,
          'error_code' => $errorCode,
        ]
      );
    }, 3);
  }

  private function durationInMilliseconds(int $startedAt): int
  {
    return (int) round(
      (hrtime(true) - $startedAt) / 1_000_000
    );
  }
}
