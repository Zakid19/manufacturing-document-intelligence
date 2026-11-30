<?php

namespace App\Modules\Processing\Actions;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\User;
use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\Audit\Services\AuditLogService;
use App\Modules\Processing\Jobs\ProcessDocumentJob;
use App\Modules\Processing\Services\ProcessingAttemptLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class QueueDocumentProcessingAction
{
  public function __construct(
    private readonly ProcessingAttemptLogger $logger,
    private readonly AuditLogService $auditLogService
  ) {}

  public function execute(
    Document $document,
    User $user
  ): DocumentProcessingAttempt {
    Gate::forUser($user)->authorize('process', $document);

    // Resolve the configured provider before creating an attempt.
    app(AIProviderInterface::class);

    [$attempt, $created] = DB::transaction(
      function () use ($document, $user): array {
        $lockedDocument = Document::query()
          ->lockForUpdate()
          ->findOrFail($document->id);

        $activeAttempt = $lockedDocument
          ->processingAttempts()
          ->whereIn('status', [
            DocumentProcessingAttempt::STATUS_QUEUED,
            DocumentProcessingAttempt::STATUS_RUNNING,
          ])
          ->latest('id')
          ->first();

        if ($activeAttempt) {
          return [$activeAttempt, false];
        }

        $allowedStatuses = [
          Document::STATUS_UPLOADED,
          Document::STATUS_PROCESSING_FAILED,
          Document::STATUS_EXTRACTED,
          Document::STATUS_NEEDS_CORRECTION,
        ];

        if (! in_array($lockedDocument->status, $allowedStatuses, true)) {
          throw new RuntimeException(
            'Dokumen tidak dapat diproses dari status saat ini.'
          );
        }

        $provider = (string) config('ai.default', 'mock');

        $modelName = match ($provider) {
          'mock' => 'mock-v1',
          default => config("ai.providers.{$provider}.model"),
        };

        $nextAttemptNumber = (
          (int) $lockedDocument
            ->processingAttempts()
            ->max('attempt_number')
        ) + 1;

        $attempt = $lockedDocument
          ->processingAttempts()
          ->create([
            'attempt_number' => $nextAttemptNumber,
            'idempotency_key' => (string) Str::uuid(),
            'provider' => $provider,
            'model_name' => $modelName,
            'status' => DocumentProcessingAttempt::STATUS_QUEUED,
          ]);

        $lockedDocument->update([
          'status' => Document::STATUS_PROCESSING,
        ]);

        $this->logger->log(
          $attempt,
          'orchestration',
          'queued',
          'Document processing has been queued.',
          [
            'attempt_number' => $nextAttemptNumber,
            'provider' => $provider,
            'model_name' => $modelName,
          ]
        );

        $this->auditLogService->record(
          $user,
          $attempt,
          'document.processing_queued',
          'Document processing has been queued.',
          [
            'document_id' => $lockedDocument->id,
            'document_code' => $lockedDocument->document_code,
            'attempt_number' => $nextAttemptNumber,
            'provider' => $provider,
            'model_name' => $modelName,
          ]
        );

        return [$attempt, true];
      },
      3
    );

    if (! $created) {
      return $attempt;
    }

    try {
      ProcessDocumentJob::dispatch($attempt->id);
    } catch (Throwable $exception) {
      $this->markDispatchFailure($attempt, $exception, $user);

      throw new RuntimeException(
        'Gagal memasukkan dokumen ke processing queue.',
        previous: $exception
      );
    }

    return $attempt->fresh([
      'document',
      'logs',
    ]);
  }

  private function markDispatchFailure(
    DocumentProcessingAttempt $attempt,
    Throwable $exception,
    User $user
  ): void {
    DB::transaction(function () use (
      $attempt,
      $exception,
      $user
    ): void {
      $lockedAttempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->find($attempt->id);

      if (! $lockedAttempt) {
        return;
      }

      if (in_array($lockedAttempt->status, [
        DocumentProcessingAttempt::STATUS_SUCCEEDED,
        DocumentProcessingAttempt::STATUS_FAILED,
      ], true)) {
        return;
      }

      $lockedAttempt->update([
        'status' => DocumentProcessingAttempt::STATUS_FAILED,
        'completed_at' => now(),
        'error_code' => 'QUEUE_DISPATCH_FAILED',
        'error_message' => 'Unable to dispatch processing job.',
      ]);

      $lockedAttempt->document()->update([
        'status' => Document::STATUS_PROCESSING_FAILED,
      ]);

      $this->logger->log(
        $lockedAttempt,
        'orchestration',
        'failed',
        'Unable to dispatch processing job.',
        [
          'exception_class' => $exception::class,
        ]
      );

      $this->auditLogService->record(
        $user,
        $lockedAttempt,
        'document.processing_dispatch_failed',
        'Unable to dispatch document processing job.',
        [
          'document_id' => $lockedAttempt->document_id,
          'attempt_number' => $lockedAttempt->attempt_number,
          'exception_class' => $exception::class,
        ]
      );
    }, 3);
  }
}
