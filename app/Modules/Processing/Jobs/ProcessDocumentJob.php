<?php

namespace App\Modules\Processing\Jobs;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Modules\Audit\Services\AuditLogService;
use App\Modules\Processing\Contracts\DocumentProcessingExecutor;
use App\Modules\Processing\Services\ProcessingAttemptLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessDocumentJob implements ShouldQueue
{
  use Dispatchable;
  use InteractsWithQueue;
  use Queueable;
  use SerializesModels;

  public int $tries = 3;

  public array $backoff = [30, 120, 300];

  public int $timeout = 150;

  public bool $failOnTimeout = true;

  public function __construct(
    public readonly int $processingAttemptId
  ) {}

  public function handle(
    DocumentProcessingExecutor $executor,
    ProcessingAttemptLogger $logger,
    AuditLogService $auditLogService
  ): void {
    $attempt = DB::transaction(function () use (
      $logger,
      $auditLogService
    ) {
      $attempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->find($this->processingAttemptId);

      if (! $attempt) {
        return null;
      }

      if (in_array($attempt->status, [
        DocumentProcessingAttempt::STATUS_FAILED,
        DocumentProcessingAttempt::STATUS_SUCCEEDED,
      ], true)) {
        return null;
      }

      if ($attempt->status === DocumentProcessingAttempt::STATUS_QUEUED) {
        $attempt->update([
          'status' => DocumentProcessingAttempt::STATUS_RUNNING,
          'started_at' => now(),
        ]);

        $attempt->document()->update([
          'status' => Document::STATUS_PROCESSING,
        ]);

        $logger->log(
          $attempt,
          'orchestration',
          'started',
          'Processing worker started the attempt.',
          [
            'queue_attempt' => $this->attempts(),
          ]
        );

        // Record processing started.
        $auditLogService->record(
          null,
          $attempt,
          'document.processing_started',
          'Processing worker started the attempt.',
          [
            'document_id' => $attempt->document_id,
            'attempt_number' => $attempt->attempt_number,
            'queue_attempt' => $this->attempts(),
            'provider' => $attempt->provider,
          ]
        );
      } else {
        $logger->log(
          $attempt,
          'orchestration',
          'retrying',
          'Processing job is being retried.',
          [
            'queue_attempt' => $this->attempts(),
          ]
        );
      }

      return $attempt;
    }, 3);

    if (! $attempt) {
      return;
    }

    try {
      $executor->execute(
        $attempt->fresh([
          'document',
          'document.file',
        ])
      );

      $this->markExecutionSucceeded(
        $logger,
        $auditLogService
      );
    } catch (Throwable $exception) {
      try {
        $logger->log(
          $attempt,
          'orchestration',
          'retrying',
          'Processing execution failed and may be retried.',
          [
            'queue_attempt' => $this->attempts(),
            'exception_class' => $exception::class,
            'exception_code' => (string) $exception->getCode(),
          ]
        );
      } catch (Throwable $loggingException) {
        report($loggingException);
      }

      throw $exception;
    }
  }

  private function markExecutionSucceeded(
    ProcessingAttemptLogger $logger,
    AuditLogService $auditLogService
  ): void {
    DB::transaction(function () use (
      $logger,
      $auditLogService
    ): void {
      $attempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->find($this->processingAttemptId);

      if (! $attempt) {
        return;
      }

      if ($attempt->status !== DocumentProcessingAttempt::STATUS_RUNNING) {
        return;
      }

      $attempt->update([
        'status' => DocumentProcessingAttempt::STATUS_SUCCEEDED,
        'completed_at' => now(),
        'error_code' => null,
        'error_message' => null,
      ]);

      $logger->log(
        $attempt,
        'orchestration',
        'succeeded',
        'Processing executor completed successfully.',
        [
          'queue_attempt' => $this->attempts(),
        ]
      );

      // Record processing success.
      $auditLogService->record(
        null,
        $attempt,
        'document.processing_succeeded',
        'Processing executor completed successfully.',
        [
          'document_id' => $attempt->document_id,
          'attempt_number' => $attempt->attempt_number,
          'queue_attempt' => $this->attempts(),
          'provider' => $attempt->provider,
        ]
      );
    }, 3);
  }

  public function failed(?Throwable $exception): void
  {
    DB::transaction(function () use ($exception): void {
      $attempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->find($this->processingAttemptId);

      if (! $attempt) {
        return;
      }

      if (in_array($attempt->status, [
        DocumentProcessingAttempt::STATUS_FAILED,
        DocumentProcessingAttempt::STATUS_SUCCEEDED,
      ], true)) {
        return;
      }

      $attempt->update([
        'status' => DocumentProcessingAttempt::STATUS_FAILED,
        'completed_at' => now(),
        'error_code' => 'PROCESSING_JOB_FAILED',
        'error_message' => 'Processing failed after all retry attempts.',
      ]);

      $attempt->document()->update([
        'status' => Document::STATUS_PROCESSING_FAILED,
      ]);

      app(ProcessingAttemptLogger::class)->log(
        $attempt,
        'orchestration',
        'failed',
        'Processing failed after all retry attempts.',
        [
          'exception_class' => $exception
            ? $exception::class
            : null,
          'exception_code' => $exception
            ? (string) $exception->getCode()
            : null,
        ]
      );

      // Record final processing failure.
      app(AuditLogService::class)->record(
        null,
        $attempt,
        'document.processing_failed',
        'Processing failed after all retry attempts.',
        [
          'document_id' => $attempt->document_id,
          'attempt_number' => $attempt->attempt_number,
          'exception_class' => $exception
            ? $exception::class
            : null,
          'exception_code' => $exception
            ? (string) $exception->getCode()
            : null,
        ]
      );
    }, 3);
  }
}
