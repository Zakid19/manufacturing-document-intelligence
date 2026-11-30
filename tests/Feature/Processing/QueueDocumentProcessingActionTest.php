<?php

namespace Tests\Feature\Processing;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentType;
use App\Models\User;
use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\Processing\Actions\QueueDocumentProcessingAction;
use App\Modules\Processing\Jobs\ProcessDocumentJob;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use RuntimeException;
use Tests\TestCase;

class QueueDocumentProcessingActionTest extends TestCase
{
  use RefreshDatabase;

  private User $staff;
  private DocumentType $documentType;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);

    $this->staff = User::factory()->create([
      'is_active' => true,
    ]);
    $this->staff->assignRole('staff');

    $this->documentType = DocumentType::query()->create([
      'code' => 'QUEUE-TEST',
      'name' => 'Queue Test Document',
      'description' => 'Document type for queue tests',
      'is_active' => true,
    ]);

    $this->mock(AIProviderInterface::class);
    Bus::fake();

    config([
      'ai.default' => 'groq',
      'ai.providers.groq.model' => 'qwen/qwen3.8-27b',
    ]);
  }

  public function test_action_creates_attempt_and_dispatches_job_with_groq_model(): void
  {
    $document = $this->createDocument();

    $attempt = app(QueueDocumentProcessingAction::class)
      ->execute($document, $this->staff);

    $this->assertSame(1, $attempt->attempt_number);
    $this->assertSame('groq', $attempt->provider);
    $this->assertSame('qwen/qwen3.8-27b', $attempt->model_name);
    $this->assertSame(
      DocumentProcessingAttempt::STATUS_QUEUED,
      $attempt->status
    );

    $this->assertSame(
      Document::STATUS_PROCESSING,
      $document->fresh()->status
    );

    $this->assertDatabaseHas('document_processing_logs', [
      'processing_attempt_id' => $attempt->id,
      'stage' => 'orchestration',
      'status' => 'queued',
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.processing_queued',
      'subject_type' => DocumentProcessingAttempt::class,
      'subject_id' => $attempt->id,
      'actor_id' => $this->staff->id,
    ]);

    Bus::assertDispatched(ProcessDocumentJob::class, function (
      ProcessDocumentJob $job
    ) use ($attempt): bool {
      return $job->processingAttemptId === $attempt->id;
    });
  }

  public function test_repeated_dispatch_request_reuses_active_attempt_without_duplicate_job(): void
  {
    $document = $this->createDocument();

    $action = app(QueueDocumentProcessingAction::class);

    $firstAttempt = $action->execute($document, $this->staff);
    $secondAttempt = $action->execute($document->fresh(), $this->staff);

    $this->assertSame($firstAttempt->id, $secondAttempt->id);
    $this->assertSame(1, $document->processingAttempts()->count());

    Bus::assertDispatchedTimes(ProcessDocumentJob::class, 1);
  }

  public function test_retry_after_failed_attempt_creates_next_attempt_number(): void
  {
    $document = $this->createDocument();

    $document->processingAttempts()->create([
      'attempt_number' => 1,
      'idempotency_key' => 'previous-failed-attempt-' . uniqid(),
      'provider' => 'groq',
      'model_name' => 'qwen/qwen3.8-27b',
      'status' => DocumentProcessingAttempt::STATUS_FAILED,
      'completed_at' => now(),
      'error_code' => 'PROCESSING_JOB_FAILED',
      'error_message' => 'Previous attempt failed.',
    ]);

    $document->update([
      'status' => Document::STATUS_PROCESSING_FAILED,
    ]);

    $attempt = app(QueueDocumentProcessingAction::class)
      ->execute($document->fresh(), $this->staff);

    $this->assertSame(2, $attempt->attempt_number);
    $this->assertSame(
      DocumentProcessingAttempt::STATUS_QUEUED,
      $attempt->status
    );

    $this->assertSame(2, $document->processingAttempts()->count());

    Bus::assertDispatched(ProcessDocumentJob::class, function (
      ProcessDocumentJob $job
    ) use ($attempt): bool {
      return $job->processingAttemptId === $attempt->id;
    });
  }

  public function test_existing_running_attempt_is_reused_without_creating_another_attempt(): void
  {
    $document = $this->createDocument();

    $existingAttempt = $document->processingAttempts()->create([
      'attempt_number' => 1,
      'idempotency_key' => 'existing-running-' . uniqid(),
      'provider' => 'groq',
      'model_name' => 'qwen/qwen3.8-27b',
      'status' => DocumentProcessingAttempt::STATUS_RUNNING,
      'started_at' => now(),
    ]);

    $document->update([
      'status' => Document::STATUS_PROCESSING,
    ]);

    $result = app(QueueDocumentProcessingAction::class)
      ->execute($document->fresh(), $this->staff);

    $this->assertSame($existingAttempt->id, $result->id);
    $this->assertSame(1, $document->processingAttempts()->count());

    Bus::assertNothingDispatched();
  }

  public function test_action_rejects_document_status_that_cannot_be_processed(): void
  {
    $document = $this->createDocument(Document::STATUS_PENDING_REVIEW);

    try {
      app(QueueDocumentProcessingAction::class)
        ->execute($document, $this->staff);

      $this->fail('Expected invalid document status to be rejected.');
    } catch (RuntimeException $exception) {
      $this->assertSame(
        'Dokumen tidak dapat diproses dari status saat ini.',
        $exception->getMessage()
      );
    }

    $this->assertSame(0, $document->processingAttempts()->count());
    Bus::assertNothingDispatched();
  }

  public function test_user_cannot_queue_processing_for_another_users_document(): void
  {
    $otherUser = User::factory()->create([
      'is_active' => true,
    ]);
    $otherUser->assignRole('staff');

    $document = $this->createDocument(
      Document::STATUS_UPLOADED,
      $otherUser
    );

    $this->expectException(AuthorizationException::class);

    app(QueueDocumentProcessingAction::class)
      ->execute($document, $this->staff);
  }

  public function test_processing_status_endpoint_returns_latest_attempt_and_logs(): void
  {
    $document = $this->createDocument(Document::STATUS_PROCESSING);

    $attempt = $document->processingAttempts()->create([
      'attempt_number' => 1,
      'idempotency_key' => 'status-endpoint-' . uniqid(),
      'provider' => 'groq',
      'model_name' => 'qwen/qwen3.8-27b',
      'status' => DocumentProcessingAttempt::STATUS_QUEUED,
    ]);

    $attempt->logs()->create([
      'stage' => 'orchestration',
      'status' => 'queued',
      'message' => 'Queued for processing.',
    ]);

    $this->actingAs($this->staff)
      ->getJson(route('documents.processing-status', $document))
      ->assertOk()
      ->assertJsonPath('document_status', Document::STATUS_PROCESSING)
      ->assertJsonPath('attempt.attempt_number', 1)
      ->assertJsonPath('attempt.status', 'queued')
      ->assertJsonPath('attempt.provider', 'groq')
      ->assertJsonPath('attempt.model_name', 'qwen/qwen3.8-27b')
      ->assertJsonPath('attempt.logs.0.stage', 'orchestration')
      ->assertJsonPath('attempt.logs.0.status', 'queued');
  }

  private function createDocument(
    string $status = Document::STATUS_UPLOADED,
    ?User $owner = null
  ): Document {
    return Document::query()->create([
      'document_code' => 'DOC-QUEUE-' . strtoupper(uniqid()),
      'document_type_id' => $this->documentType->id,
      'status' => $status,
      'uploaded_by' => ($owner ?? $this->staff)->id,
    ]);
  }
}
