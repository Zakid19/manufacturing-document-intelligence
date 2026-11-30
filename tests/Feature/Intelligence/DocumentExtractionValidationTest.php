<?php

namespace Tests\Feature\Intelligence;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentType;
use App\Models\DocumentValidation;
use App\Models\ExtractedDocumentData;
use App\Models\ExtractedDocumentItem;
use App\Models\User;
use App\Modules\Intelligence\Actions\ValidateDocumentExtractionAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentExtractionValidationTest extends TestCase
{
  use RefreshDatabase;

  private User $user;
  private DocumentType $documentType;
  private Document $document;
  private DocumentProcessingAttempt $attempt;

  protected function setUp(): void
  {
    parent::setUp();

    $this->user = User::factory()->create();

    $this->documentType = DocumentType::query()->create([
      'code' => 'COMMERCIAL_INVOICE',
      'name' => 'Commercial Invoice',
      'description' => 'Commercial invoice document',
      'is_active' => true,
    ]);

    $this->document = Document::query()->create([
      'document_code' => 'DOC-VALIDATION-001',
      'document_type_id' => $this->documentType->id,
      'status' => Document::STATUS_EXTRACTED,
      'uploaded_by' => $this->user->id,
    ]);

    $this->attempt = DocumentProcessingAttempt::query()->create([
      'document_id' => $this->document->id,
      'classified_document_type_id' => $this->documentType->id,
      'attempt_number' => 1,
      'idempotency_key' => 'validation-test-' . uniqid(),
      'provider' => 'groq',
      'model_name' => 'qwen/qwen3.8-27b',
      'status' => DocumentProcessingAttempt::STATUS_SUCCEEDED,
      'classification_confidence' => 0.9900,
      'classification_result' => [
        'status' => 'classified',
        'document_type_code' => 'COMMERCIAL_INVOICE',
      ],
      'started_at' => now()->subMinute(),
      'completed_at' => now(),
    ]);
  }

  public function test_valid_extraction_is_marked_as_passed(): void
  {
    $extraction = $this->createValidExtraction();

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_PASSED, $validation->status);
    $this->assertSame(0, $validation->summary['error_count']);
    $this->assertSame(0, $validation->summary['warning_count']);
    $this->assertCount(0, $validation->issues);
    $this->assertNotNull($validation->validated_at);
  }

  public function test_date_inconsistency_is_marked_as_warning(): void
  {
    $extraction = $this->createValidExtraction([
      'due_date' => '2026-01-05',
    ]);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_WARNING, $validation->status);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'DUE_DATE_BEFORE_DOCUMENT_DATE'
      )
    );
  }

  public function test_missing_required_fields_cause_failed_validation(): void
  {
    $extraction = $this->createValidExtraction([
      'document_number' => null,
      'supplier_name' => null,
      'total_amount' => null,
    ]);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_FAILED, $validation->status);
    $this->assertGreaterThanOrEqual(3, $validation->summary['error_count']);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'REQUIRED_FIELD_MISSING'
          && $issue->field_path === 'document_number'
      )
    );
  }

  public function test_invalid_currency_format_causes_failed_validation(): void
  {
    $extraction = $this->createValidExtraction([
      'currency_code' => 'US1',
    ]);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_FAILED, $validation->status);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'INVALID_CURRENCY_FORMAT'
      )
    );
  }

  public function test_invalid_line_item_quantity_causes_failed_validation(): void
  {
    $extraction = $this->createValidExtraction();

    $extraction->items()->update([
      'quantity' => 0,
    ]);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_FAILED, $validation->status);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'INVALID_ITEM_QUANTITY'
      )
    );
  }

  public function test_line_total_mismatch_is_reported_as_warning(): void
  {
    $extraction = $this->createValidExtraction();

    $extraction->items()->update([
      'line_total' => 90,
    ]);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_WARNING, $validation->status);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'LINE_TOTAL_MISMATCH'
      )
    );
  }

  public function test_subtotal_and_header_total_mismatches_are_reported_as_warnings(): void
  {
    $extraction = $this->createValidExtraction([
      'subtotal' => 120,
      'tax_amount' => 10,
      'total_amount' => 140,
    ]);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_WARNING, $validation->status);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'SUBTOTAL_ITEMS_MISMATCH'
      )
    );
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'HEADER_TOTAL_MISMATCH'
      )
    );
  }

  public function test_revalidation_updates_existing_record_and_replaces_issues(): void
  {
    $extraction = $this->createValidExtraction([
      'currency_code' => 'US1',
    ]);

    $action = app(ValidateDocumentExtractionAction::class);

    $firstValidation = $action->execute($extraction);

    $this->assertSame(DocumentValidation::STATUS_FAILED, $firstValidation->status);
    $this->assertDatabaseCount('document_validations', 1);
    $this->assertDatabaseHas('document_validation_issues', [
      'document_validation_id' => $firstValidation->id,
      'issue_code' => 'INVALID_CURRENCY_FORMAT',
    ]);

    $extraction->update([
      'currency_code' => 'USD',
    ]);

    $secondValidation = $action->execute($extraction->fresh());

    $this->assertSame($firstValidation->id, $secondValidation->id);
    $this->assertSame(DocumentValidation::STATUS_PASSED, $secondValidation->status);
    $this->assertDatabaseCount('document_validations', 1);
    $this->assertDatabaseCount('document_validation_issues', 0);
  }

  private function createValidExtraction(array $overrides = []): ExtractedDocumentData
  {
    $fields = array_merge([
      'document_number' => 'INV-2026-001',
      'document_date' => '2026-02-10',
      'supplier_name' => 'PT Supplier Indonesia',
      'buyer_name' => 'PT Buyer Indonesia',
      'currency_code' => 'USD',
      'subtotal' => 100,
      'tax_amount' => 10,
      'total_amount' => 110,
      'due_date' => '2026-03-10',
      'expected_delivery_date' => '2026-02-20',
      'payment_terms' => 'Net 30',
    ], $overrides);

    $extraction = ExtractedDocumentData::query()->create(array_merge([
      'document_id' => $this->document->id,
      'processing_attempt_id' => $this->attempt->id,
      'based_on_extraction_id' => null,
      'created_by' => $this->user->id,
      'extraction_version' => 1,
      'extraction_source' => 'ai',
      'supplier_address' => 'Jakarta, Indonesia',
      'buyer_address' => 'Bandung, Indonesia',
      'extraction_data' => [
        'ai_metadata' => [
          'document_type_code' => 'COMMERCIAL_INVOICE',
        ],
      ],
    ], $fields));

    ExtractedDocumentItem::query()->create([
      'extracted_document_data_id' => $extraction->id,
      'line_number' => 1,
      'description' => 'Industrial component',
      'quantity' => 2,
      'unit' => 'pcs',
      'unit_price' => 50,
      'line_total' => 100,
    ]);

    return $extraction->fresh();
  }
}
