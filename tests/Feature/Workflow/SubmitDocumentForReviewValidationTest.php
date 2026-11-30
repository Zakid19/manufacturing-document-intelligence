<?php

namespace Tests\Feature\Workflow;

use App\Models\Document;
use App\Models\DocumentReview;
use App\Models\DocumentType;
use App\Models\DocumentValidation;
use App\Models\ExtractedDocumentData;
use App\Models\User;
use App\Modules\Workflow\Actions\SubmitDocumentForReviewAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SubmitDocumentForReviewValidationTest extends TestCase
{
  use RefreshDatabase;

  private User $user;
  private Document $document;
  private ExtractedDocumentData $extraction;

  protected function setUp(): void
  {
    parent::setUp();

    Permission::findOrCreate('reviews.submit', 'web');

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('reviews.submit');

    $documentType = DocumentType::query()->create([
      'code' => 'COMMERCIAL_INVOICE',
      'name' => 'Commercial Invoice',
      'description' => 'Commercial invoice document',
      'is_active' => true,
    ]);

    $this->document = Document::query()->create([
      'document_code' => 'DOC-REVIEW-' . uniqid(),
      'document_type_id' => $documentType->id,
      'status' => Document::STATUS_EXTRACTED,
      'uploaded_by' => $this->user->id,
    ]);

    $this->extraction = ExtractedDocumentData::query()->create([
      'document_id' => $this->document->id,
      'processing_attempt_id' => null,
      'based_on_extraction_id' => null,
      'created_by' => null,
      'extraction_version' => 1,
      'extraction_source' => 'ai',
      'document_number' => 'INV-REVIEW-001',
      'document_date' => '2026-02-10',
      'supplier_name' => 'PT Supplier Indonesia',
      'buyer_name' => 'PT Buyer Indonesia',
      'currency_code' => 'USD',
      'subtotal' => 100,
      'tax_amount' => 10,
      'total_amount' => 110,
      'extraction_data' => [],
    ]);
  }

  public function test_passed_validation_allows_submission_without_manual_correction(): void
  {
    $this->createValidation(DocumentValidation::STATUS_PASSED);

    $review = app(SubmitDocumentForReviewAction::class)->execute(
      $this->document,
      $this->user
    );

    $this->assertInstanceOf(DocumentReview::class, $review);
    $this->assertSame(DocumentReview::STATUS_PENDING, $review->status);
    $this->assertSame($this->extraction->id, $review->extracted_document_data_id);
    $this->assertSame(1, $review->review_round);

    $this->assertSame(
      Document::STATUS_PENDING_REVIEW,
      $this->document->fresh()->status
    );

    $this->assertDatabaseHas('audit_logs', [
      'actor_id' => $this->user->id,
      'event' => 'document.submitted_for_review',
      'subject_type' => $review->getMorphClass(),
      'subject_id' => $review->id,
    ]);
  }

  public function test_warning_validation_allows_submission(): void
  {
    $this->createValidation(DocumentValidation::STATUS_WARNING);

    $review = app(SubmitDocumentForReviewAction::class)->execute(
      $this->document,
      $this->user
    );

    $this->assertSame(DocumentReview::STATUS_PENDING, $review->status);
    $this->assertSame(
      Document::STATUS_PENDING_REVIEW,
      $this->document->fresh()->status
    );
  }

  public function test_failed_validation_blocks_submission(): void
  {
    $this->createValidation(DocumentValidation::STATUS_FAILED);

    try {
      app(SubmitDocumentForReviewAction::class)->execute(
        $this->document,
        $this->user
      );

      $this->fail('Expected failed validation to block review submission.');
    } catch (ValidationException $exception) {
      $this->assertArrayHasKey('validation', $exception->errors());
    }

    $this->assertDatabaseCount('document_reviews', 0);
    $this->assertSame(
      Document::STATUS_EXTRACTED,
      $this->document->fresh()->status
    );
  }

  public function test_missing_validation_record_blocks_submission(): void
  {
    try {
      app(SubmitDocumentForReviewAction::class)->execute(
        $this->document,
        $this->user
      );

      $this->fail('Expected missing validation to block review submission.');
    } catch (ValidationException $exception) {
      $this->assertArrayHasKey('validation', $exception->errors());
      $this->assertStringContainsString(
        'belum memiliki hasil validasi',
        $exception->errors()['validation'][0]
      );
    }

    $this->assertDatabaseCount('document_reviews', 0);
    $this->assertSame(
      Document::STATUS_EXTRACTED,
      $this->document->fresh()->status
    );
  }

  public function test_duplicate_pending_review_is_blocked(): void
  {
    $this->createValidation(DocumentValidation::STATUS_PASSED);

    DocumentReview::query()->create([
      'document_id' => $this->document->id,
      'extracted_document_data_id' => $this->extraction->id,
      'review_round' => 1,
      'submitted_by' => $this->user->id,
      'assigned_to' => null,
      'status' => DocumentReview::STATUS_PENDING,
      'submitted_at' => now(),
      'completed_at' => null,
    ]);

    try {
      app(SubmitDocumentForReviewAction::class)->execute(
        $this->document,
        $this->user
      );

      $this->fail('Expected duplicate pending review to be blocked.');
    } catch (ValidationException $exception) {
      $this->assertArrayHasKey('review', $exception->errors());
    }

    $this->assertDatabaseCount('document_reviews', 1);
  }

  public function test_user_without_submit_permission_is_denied(): void
  {
    $unauthorizedUser = User::factory()->create();
    $this->createValidation(DocumentValidation::STATUS_PASSED);

    $this->expectException(AuthorizationException::class);

    app(SubmitDocumentForReviewAction::class)->execute(
      $this->document,
      $unauthorizedUser
    );
  }

  public function test_user_cannot_submit_another_users_document(): void
  {
    $otherUser = User::factory()->create();
    $otherUser->givePermissionTo('reviews.submit');

    $this->createValidation(DocumentValidation::STATUS_PASSED);

    $this->expectException(AuthorizationException::class);

    app(SubmitDocumentForReviewAction::class)->execute(
      $this->document,
      $otherUser
    );
  }

  private function createValidation(string $status): DocumentValidation
  {
    return $this->extraction->validations()->create([
      'status' => $status,
      'summary' => [
        'error_count' => $status === DocumentValidation::STATUS_FAILED ? 1 : 0,
        'warning_count' => $status === DocumentValidation::STATUS_WARNING ? 1 : 0,
      ],
      'validated_at' => now(),
    ]);
  }
}
