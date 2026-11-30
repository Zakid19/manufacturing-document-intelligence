<?php

namespace Tests\Feature\Processing;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentType;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogService;
use App\Modules\Processing\Contracts\DocumentProcessingExecutor;
use App\Modules\Processing\Jobs\ProcessDocumentJob;
use App\Modules\Processing\Services\ProcessingAttemptLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ProcessDocumentJobTest extends TestCase
{
  use RefreshDatabase;

  private User $user;
  private Document $document;
  private DocumentProcessingAttempt $attempt;

  protected function setUp(): void
  {
    parent::setUp();

    $this->user = User::factory()->create();

    $documentType = DocumentType::query()->create([
      'code' => 'COMMERCIAL_INVOICE',
      'name' => 'Commercial Invoice',
      'description' => 'Commercial invoice document',
      'is_active' => true,
    ]);

    $this->document = Document::query()->create([
      'document_code' => 'DOC-QUEUE-' . uniqid(),
      'document_type_id' => $documentType->id,
      'status' => Document::STATUS_UPLOADED,
      'uploaded_by' => $this->user->id,
    ]);

    $this->attempt = $this->document->processingAttempts()->create([
      'classified_document_type_id' => null,
      'attempt_number' => 1,
      'idempotency_key' => 'queue-test-' . uniqid(),
      'provider' => 'groq',
      'model_name' => 'qwen/qwen3.8-27b',
      'status' => DocumentProcessingAttempt::STATUS_QUEUED,
    ]);
  }

  public function test_job_has_expected_retry_backoff_and_timeout_configuration(): void
  {
    $job = new ProcessDocumentJob($this->attempt->id);

    $this->assertSame(3, $job->tries);
    $this->assertSame([30, 120, 300], $job->backoff);
    $this->assertSame(150, $job->timeout);
    $this->assertTrue($job->failOnTimeout);
  }

  public function test_queued_attempt_is_started_and_success_is_recorded(): void
  {
    $executor = new class implements DocumentProcessingExecutor {
      public bool $called = false;
      public ?string $observedAttemptStatus = null;
      public ?string $observedDocumentStatus = null;

      public function execute(DocumentProcessingAttempt $attempt): void
      {
        $this->called = true;
        $this->observedAttemptStatus = $attempt->status;
        $this->observedDocumentStatus = $attempt->document->status;

        // The real pipeline executor marks the document extracted
        // after its extraction and persistence stages succeed.
        $attempt->document->update([
          'status' => Document::STATUS_EXTRACTED,
        ]);
      }
    };

    app()->instance(DocumentProcessingExecutor::class, $executor);

    $job = new ProcessDocumentJob($this->attempt->id);
    $job->handle(
      $executor,
      app(ProcessingAttemptLogger::class),
      app(AuditLogService::class)
    );

    $this->assertTrue($executor->called);
    $this->assertSame(
      DocumentProcessingAttempt::STATUS_RUNNING,
      $executor->observedAttemptStatus
    );
    $this->assertSame(
      Document::STATUS_PROCESSING,
      $executor->observedDocumentStatus
    );

    $this->assertSame(
      DocumentProcessingAttempt::STATUS_SUCCEEDED,
      $this->attempt->fresh()->status
    );

    $this->assertNotNull($this->attempt->fresh()->started_at);
    $this->assertNotNull($this->attempt->fresh()->completed_at);

    $this->assertSame(
      Document::STATUS_EXTRACTED,
      $this->document->fresh()->status
    );

    $this->assertDatabaseHas('document_processing_logs', [
      'processing_attempt_id' => $this->attempt->id,
      'stage' => 'orchestration',
      'status' => 'started',
    ]);

    $this->assertDatabaseHas('document_processing_logs', [
      'processing_attempt_id' => $this->attempt->id,
      'stage' => 'orchestration',
      'status' => 'succeeded',
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.processing_started',
      'subject_id' => $this->attempt->id,
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.processing_succeeded',
      'subject_id' => $this->attempt->id,
    ]);
  }

  public function test_job_does_not_execute_an_already_succeeded_attempt(): void
  {
    $this->attempt->update([
      'status' => DocumentProcessingAttempt::STATUS_SUCCEEDED,
      'completed_at' => now(),
    ]);

    $executor = new class implements DocumentProcessingExecutor {
      public bool $called = false;

      public function execute(DocumentProcessingAttempt $attempt): void
      {
        $this->called = true;
      }
    };

    $job = new ProcessDocumentJob($this->attempt->id);
    $job->handle(
      $executor,
      app(ProcessingAttemptLogger::class),
      app(AuditLogService::class)
    );

    $this->assertFalse($executor->called);
    $this->assertSame(
      DocumentProcessingAttempt::STATUS_SUCCEEDED,
      $this->attempt->fresh()->status
    );
  }

  public function test_job_does_not_execute_an_already_failed_attempt(): void
  {
    $this->attempt->update([
      'status' => DocumentProcessingAttempt::STATUS_FAILED,
      'completed_at' => now(),
    ]);

    $executor = new class implements DocumentProcessingExecutor {
      public bool $called = false;

      public function execute(DocumentProcessingAttempt $attempt): void
      {
        $this->called = true;
      }
    };

    $job = new ProcessDocumentJob($this->attempt->id);
    $job->handle(
      $executor,
      app(ProcessingAttemptLogger::class),
      app(AuditLogService::class)
    );

    $this->assertFalse($executor->called);
    $this->assertSame(
      DocumentProcessingAttempt::STATUS_FAILED,
      $this->attempt->fresh()->status
    );
  }

  public function test_executor_exception_is_rethrown_so_laravel_can_retry_the_job(): void
  {
    $executor = new class implements DocumentProcessingExecutor {
      public function execute(DocumentProcessingAttempt $attempt): void
      {
        throw new RuntimeException('Simulated temporary processing failure.');
      }
    };

    $job = new ProcessDocumentJob($this->attempt->id);

    try {
      $job->handle(
        $executor,
        app(ProcessingAttemptLogger::class),
        app(AuditLogService::class)
      );

      $this->fail('Expected the processing exception to be rethrown.');
    } catch (RuntimeException $exception) {
      $this->assertSame(
        'Simulated temporary processing failure.',
        $exception->getMessage()
      );
    }

    $this->assertSame(
      DocumentProcessingAttempt::STATUS_RUNNING,
      $this->attempt->fresh()->status
    );

    $this->assertSame(
      Document::STATUS_PROCESSING,
      $this->document->fresh()->status
    );

    $this->assertDatabaseHas('document_processing_logs', [
      'processing_attempt_id' => $this->attempt->id,
      'stage' => 'orchestration',
      'status' => 'retrying',
    ]);
  }

  public function test_running_attempt_can_be_retried_and_then_succeed(): void
  {
    $this->attempt->update([
      'status' => DocumentProcessingAttempt::STATUS_RUNNING,
      'started_at' => now()->subMinute(),
    ]);

    $this->document->update([
      'status' => Document::STATUS_PROCESSING,
    ]);

    $executor = new class implements DocumentProcessingExecutor {
      public bool $called = false;

      public function execute(DocumentProcessingAttempt $attempt): void
      {
        $this->called = true;

        $attempt->document->update([
          'status' => Document::STATUS_EXTRACTED,
        ]);
      }
    };

    $job = new ProcessDocumentJob($this->attempt->id);
    $job->handle(
      $executor,
      app(ProcessingAttemptLogger::class),
      app(AuditLogService::class)
    );

    $this->assertTrue($executor->called);

    $this->assertSame(
      DocumentProcessingAttempt::STATUS_SUCCEEDED,
      $this->attempt->fresh()->status
    );

    $this->assertSame(
      Document::STATUS_EXTRACTED,
      $this->document->fresh()->status
    );

    $this->assertDatabaseHas('document_processing_logs', [
      'processing_attempt_id' => $this->attempt->id,
      'stage' => 'orchestration',
      'status' => 'retrying',
    ]);
  }

  public function test_failed_callback_marks_attempt_and_document_as_failed(): void
  {
    $this->attempt->update([
      'status' => DocumentProcessingAttempt::STATUS_RUNNING,
      'started_at' => now()->subMinutes(5),
    ]);

    $this->document->update([
      'status' => Document::STATUS_PROCESSING,
    ]);

    $job = new ProcessDocumentJob($this->attempt->id);
    $job->failed(new RuntimeException('Final queue failure.'));

    $this->assertSame(
      DocumentProcessingAttempt::STATUS_FAILED,
      $this->attempt->fresh()->status
    );

    $this->assertSame(
      'PROCESSING_JOB_FAILED',
      $this->attempt->fresh()->error_code
    );

    $this->assertSame(
      'Processing failed after all retry attempts.',
      $this->attempt->fresh()->error_message
    );

    $this->assertNotNull($this->attempt->fresh()->completed_at);

    $this->assertSame(
      Document::STATUS_PROCESSING_FAILED,
      $this->document->fresh()->status
    );

    $this->assertDatabaseHas('document_processing_logs', [
      'processing_attempt_id' => $this->attempt->id,
      'stage' => 'orchestration',
      'status' => 'failed',
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.processing_failed',
      'subject_id' => $this->attempt->id,
    ]);
  }

  public function test_failed_callback_does_not_overwrite_a_succeeded_attempt(): void
  {
    $this->attempt->update([
      'status' => DocumentProcessingAttempt::STATUS_SUCCEEDED,
      'completed_at' => now(),
    ]);

    $this->document->update([
      'status' => Document::STATUS_EXTRACTED,
    ]);

    $job = new ProcessDocumentJob($this->attempt->id);
    $job->failed(new RuntimeException('Late failure callback.'));

    $this->assertSame(
      DocumentProcessingAttempt::STATUS_SUCCEEDED,
      $this->attempt->fresh()->status
    );

    $this->assertSame(
      Document::STATUS_EXTRACTED,
      $this->document->fresh()->status
    );

    $this->assertDatabaseMissing('document_processing_logs', [
      'processing_attempt_id' => $this->attempt->id,
      'stage' => 'orchestration',
      'status' => 'failed',
    ]);
  }
}
