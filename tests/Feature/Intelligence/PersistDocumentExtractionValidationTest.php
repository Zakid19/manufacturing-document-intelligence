<?php

namespace Tests\Feature\Intelligence;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentType;
use App\Models\DocumentValidation;
use App\Models\ExtractedDocumentData;
use App\Models\User;
use App\Modules\Intelligence\Actions\PersistDocumentExtractionAction;
use App\Modules\Intelligence\DTOs\DocumentInformationExtractionResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersistDocumentExtractionValidationTest extends TestCase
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
      'document_code' => 'DOC-AUTO-VALIDATION-001',
      'document_type_id' => $this->documentType->id,
      'status' => Document::STATUS_EXTRACTED,
      'uploaded_by' => $this->user->id,
    ]);

    $this->attempt = DocumentProcessingAttempt::query()->create([
      'document_id' => $this->document->id,
      'classified_document_type_id' => $this->documentType->id,
      'attempt_number' => 1,
      'idempotency_key' => 'auto-validation-' . uniqid(),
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

  public function test_new_ai_extraction_is_automatically_validated_when_persisted(): void
  {
    $extraction = app(PersistDocumentExtractionAction::class)->execute(
      $this->attempt,
      $this->validResult()
    );

    $this->assertDatabaseCount('extracted_document_data', 1);
    $this->assertDatabaseCount('document_validations', 1);

    $validation = $extraction->validations->first();

    $this->assertNotNull($validation);
    $this->assertSame(DocumentValidation::STATUS_PASSED, $validation->status);
    $this->assertNotNull($validation->validated_at);
    $this->assertSame('groq', data_get($extraction->extraction_data, 'ai_metadata.provider'));
    $this->assertCount(1, $extraction->items);
  }

  public function test_invalid_ai_extraction_is_persisted_with_failed_validation(): void
  {
    $result = $this->validResult([
      'document_number' => null,
    ]);

    $extraction = app(PersistDocumentExtractionAction::class)->execute(
      $this->attempt,
      $result
    );

    $validation = $extraction->validations->first();

    $this->assertNotNull($validation);
    $this->assertSame(DocumentValidation::STATUS_FAILED, $validation->status);
    $this->assertTrue(
      $validation->issues->contains(
        fn($issue) => $issue->issue_code === 'REQUIRED_FIELD_MISSING'
          && $issue->field_path === 'document_number'
      )
    );
  }

  public function test_repeated_persistence_for_same_attempt_does_not_duplicate_extraction_or_validation(): void
  {
    $action = app(PersistDocumentExtractionAction::class);
    $result = $this->validResult();

    $firstExtraction = $action->execute($this->attempt, $result);
    $secondExtraction = $action->execute($this->attempt, $result);

    $this->assertSame($firstExtraction->id, $secondExtraction->id);
    $this->assertDatabaseCount('extracted_document_data', 1);
    $this->assertDatabaseCount('document_validations', 1);
    $this->assertSame(
      DocumentValidation::STATUS_PASSED,
      $secondExtraction->validations->first()->status
    );
  }

  private function validResult(array $fieldOverrides = []): DocumentInformationExtractionResult
  {
    $fields = array_merge([
      'document_number' => 'INV-AUTO-001',
      'document_date' => '2026-02-10',
      'supplier_name' => 'PT Supplier Indonesia',
      'supplier_address' => 'Jakarta, Indonesia',
      'buyer_name' => 'PT Buyer Indonesia',
      'buyer_address' => 'Bandung, Indonesia',
      'currency_code' => 'USD',
      'subtotal' => 100,
      'tax_amount' => 10,
      'total_amount' => 110,
      'due_date' => '2026-03-10',
      'expected_delivery_date' => '2026-02-20',
      'payment_terms' => 'Net 30',
      'additional_fields' => [],
    ], $fieldOverrides);

    return new DocumentInformationExtractionResult(
      documentTypeCode: 'COMMERCIAL_INVOICE',
      fields: $fields,
      items: [
        [
          'line_number' => 1,
          'description' => 'Industrial component',
          'quantity' => 2,
          'unit' => 'pcs',
          'unit_price' => 50,
          'line_total' => 100,
        ],
      ],
      evidence: [
        [
          'field_path' => 'document_number',
          'page_number' => 1,
          'quoted_text' => 'Invoice No: INV-AUTO-001',
          'bounding_box' => null,
        ],
      ],
      provider: 'groq',
      model: 'qwen/qwen3.8-27b',
      promptVersion: 1,
    );
  }
}
