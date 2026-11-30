<?php

namespace Tests\Feature\Workflow;

use App\Models\Document;
use App\Models\DocumentApproval;
use App\Models\DocumentReview;
use App\Models\DocumentType;
use App\Models\ExtractedDocumentData;
use App\Models\User;
use App\Models\VerifiedDocument;
use App\Modules\Intelligence\Actions\ValidateDocumentExtractionAction;
use App\Modules\Workflow\Actions\AssignDocumentReviewAction;
use App\Modules\Workflow\Actions\DecideDocumentReviewAction;
use App\Modules\Workflow\Actions\SaveExtractionCorrectionAction;
use App\Modules\Workflow\Actions\SubmitDocumentForReviewAction;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DocumentWorkflowIntegrationTest extends TestCase
{
  use RefreshDatabase;

  private User $staff;
  private User $manager;
  private User $otherManager;
  private DocumentType $documentType;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);

    $this->staff = User::factory()->create([
      'is_active' => true,
    ]);
    $this->staff->assignRole('staff');

    $this->manager = User::factory()->create([
      'is_active' => true,
    ]);
    $this->manager->assignRole('manager');

    $this->otherManager = User::factory()->create([
      'is_active' => true,
    ]);
    $this->otherManager->assignRole('manager');

    $this->documentType = DocumentType::query()->create([
      'code' => 'COMMERCIAL_INVOICE',
      'name' => 'Commercial Invoice',
      'description' => 'Commercial invoice for workflow integration tests',
      'is_active' => true,
    ]);
  }

  public function test_staff_submission_manager_assignment_and_approval_create_verified_snapshot(): void
  {
    $document = $this->createDocument();
    $extraction = $this->createValidExtraction($document, 1);

    $validation = app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $this->assertNotSame('failed', $validation->status);

    $review = app(SubmitDocumentForReviewAction::class)
      ->execute($document, $this->staff);

    $this->assertSame(1, $review->review_round);
    $this->assertSame(
      DocumentReview::STATUS_PENDING,
      $review->status
    );
    $this->assertSame(
      $extraction->id,
      $review->extracted_document_data_id
    );
    $this->assertSame(
      Document::STATUS_PENDING_REVIEW,
      $document->fresh()->status
    );

    $assignedReview = app(AssignDocumentReviewAction::class)
      ->execute($review, $this->manager, $this->manager);

    $this->assertSame(
      $this->manager->id,
      $assignedReview->assigned_to
    );

    $approval = app(DecideDocumentReviewAction::class)
      ->execute(
        $review,
        $this->manager,
        DocumentApproval::DECISION_APPROVED
      );

    $this->assertSame(
      DocumentApproval::DECISION_APPROVED,
      $approval->decision
    );
    $this->assertNull($approval->reason);

    $this->assertSame(
      DocumentReview::STATUS_APPROVED,
      $review->fresh()->status
    );
    $this->assertNotNull($review->fresh()->completed_at);

    $this->assertSame(
      Document::STATUS_APPROVED,
      $document->fresh()->status
    );

    $snapshot = VerifiedDocument::query()
      ->where('document_approval_id', $approval->id)
      ->with('items')
      ->firstOrFail();

    $this->assertSame($document->id, $snapshot->document_id);
    $this->assertSame($extraction->id, $snapshot->extracted_document_data_id);
    $this->assertSame(1, $snapshot->snapshot_version);
    $this->assertSame('INV-WORKFLOW-001', $snapshot->document_number);
    $this->assertSame('PT Contoh Supplier', $snapshot->supplier_name);
    $this->assertSame('PT Contoh Buyer', $snapshot->buyer_name);
    $this->assertSame('IDR', $snapshot->currency_code);
    $this->assertEquals(100000, (float) $snapshot->total_amount);

    $this->assertCount(1, $snapshot->items);
    $this->assertSame('Komponen mesin', $snapshot->items->first()->description);
    $this->assertEquals(2, (float) $snapshot->items->first()->quantity);
    $this->assertEquals(100000, (float) $snapshot->items->first()->line_total);

    $this->assertSame(1, VerifiedDocument::query()
      ->where('document_id', $document->id)
      ->count());

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.submitted_for_review',
      'subject_type' => DocumentReview::class,
      'subject_id' => $review->id,
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.review_assigned',
      'subject_type' => DocumentReview::class,
      'subject_id' => $review->id,
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.approved',
      'subject_type' => DocumentApproval::class,
      'subject_id' => $approval->id,
    ]);
  }

  public function test_rejection_requires_reason_and_corrected_extraction_can_be_resubmitted_as_next_round(): void
  {
    $document = $this->createDocument();
    $originalExtraction = $this->createValidExtraction($document, 1);

    app(ValidateDocumentExtractionAction::class)
      ->execute($originalExtraction);

    $firstReview = app(SubmitDocumentForReviewAction::class)
      ->execute($document, $this->staff);

    app(AssignDocumentReviewAction::class)
      ->execute($firstReview, $this->manager, $this->manager);

    try {
      app(DecideDocumentReviewAction::class)->execute(
        $firstReview,
        $this->manager,
        DocumentApproval::DECISION_REJECTED
      );

      $this->fail('A rejection without a reason should be rejected.');
    } catch (ValidationException $exception) {
      $this->assertArrayHasKey('reason', $exception->errors());
    }

    $this->assertSame(
      DocumentReview::STATUS_PENDING,
      $firstReview->fresh()->status
    );
    $this->assertSame(
      Document::STATUS_PENDING_REVIEW,
      $document->fresh()->status
    );
    $this->assertDatabaseMissing('document_approvals', [
      'document_review_id' => $firstReview->id,
    ]);

    $rejection = app(DecideDocumentReviewAction::class)
      ->execute(
        $firstReview,
        $this->manager,
        DocumentApproval::DECISION_REJECTED,
        'Nomor dokumen perlu dikoreksi.'
      );

    $this->assertSame(
      DocumentApproval::DECISION_REJECTED,
      $rejection->decision
    );
    $this->assertSame(
      'Nomor dokumen perlu dikoreksi.',
      $rejection->reason
    );
    $this->assertSame(
      Document::STATUS_REJECTED,
      $document->fresh()->status
    );
    $this->assertSame(
      DocumentReview::STATUS_REJECTED,
      $firstReview->fresh()->status
    );

    $this->assertSame(
      0,
      VerifiedDocument::query()
        ->where('document_id', $document->id)
        ->count()
    );

    $correctedData = [
      'document_number' => 'INV-WORKFLOW-001-CORRECTED',
      'document_date' => '2026-10-15',
      'supplier_name' => 'PT Contoh Supplier',
      'supplier_address' => 'Jakarta',
      'buyer_name' => 'PT Contoh Buyer',
      'buyer_address' => 'Bandung',
      'currency_code' => 'IDR',
      'subtotal' => 100000,
      'tax_amount' => 0,
      'total_amount' => 100000,
      'due_date' => null,
      'expected_delivery_date' => null,
      'payment_terms' => 'Net 30',
      'items' => [
        [
          'description' => 'Komponen mesin hasil koreksi',
          'quantity' => 2,
          'unit' => 'pcs',
          'unit_price' => 50000,
          'line_total' => 100000,
        ],
      ],
    ];

    $correctedExtraction = app(SaveExtractionCorrectionAction::class)
      ->execute(
        $document->fresh(),
        $originalExtraction,
        $this->staff,
        $correctedData
      );

    $this->assertSame(2, $correctedExtraction->extraction_version);
    $this->assertSame(
      $originalExtraction->id,
      $correctedExtraction->based_on_extraction_id
    );
    $this->assertSame('manual', $correctedExtraction->extraction_source);
    $this->assertSame(
      'INV-WORKFLOW-001-CORRECTED',
      $correctedExtraction->document_number
    );

    $correctedValidation = $correctedExtraction->validations()
      ->latest('id')
      ->firstOrFail();

    $this->assertNotSame('failed', $correctedValidation->status);

    $secondReview = app(SubmitDocumentForReviewAction::class)
      ->execute($document->fresh(), $this->staff);

    $this->assertSame(2, $secondReview->review_round);
    $this->assertSame(
      $correctedExtraction->id,
      $secondReview->extracted_document_data_id
    );
    $this->assertSame(
      Document::STATUS_PENDING_REVIEW,
      $document->fresh()->status
    );

    app(AssignDocumentReviewAction::class)
      ->execute($secondReview, $this->manager, $this->manager);

    $secondApproval = app(DecideDocumentReviewAction::class)
      ->execute(
        $secondReview,
        $this->manager,
        DocumentApproval::DECISION_APPROVED
      );

    $this->assertSame(
      DocumentApproval::DECISION_APPROVED,
      $secondApproval->decision
    );
    $this->assertSame(
      Document::STATUS_APPROVED,
      $document->fresh()->status
    );

    $snapshot = VerifiedDocument::query()
      ->where('document_approval_id', $secondApproval->id)
      ->with('items')
      ->firstOrFail();

    $this->assertSame(1, $snapshot->snapshot_version);
    $this->assertSame(
      $correctedExtraction->id,
      $snapshot->extracted_document_data_id
    );
    $this->assertSame(
      'INV-WORKFLOW-001-CORRECTED',
      $snapshot->document_number
    );
    $this->assertSame(
      'Komponen mesin hasil koreksi',
      $snapshot->items->first()->description
    );

    $this->assertSame(2, $document->reviews()->count());
    $this->assertSame(2, $document->extractedData()->count());

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.rejected',
      'subject_type' => DocumentApproval::class,
      'subject_id' => $rejection->id,
    ]);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.approved',
      'subject_type' => DocumentApproval::class,
      'subject_id' => $secondApproval->id,
    ]);
  }

  public function test_manager_who_is_not_assigned_cannot_decide_review(): void
  {
    $document = $this->createDocument();
    $extraction = $this->createValidExtraction($document, 1);

    app(ValidateDocumentExtractionAction::class)
      ->execute($extraction);

    $review = app(SubmitDocumentForReviewAction::class)
      ->execute($document, $this->staff);

    app(AssignDocumentReviewAction::class)
      ->execute($review, $this->manager, $this->manager);

    try {
      app(DecideDocumentReviewAction::class)->execute(
        $review,
        $this->otherManager,
        DocumentApproval::DECISION_APPROVED
      );

      $this->fail('An unassigned manager must not decide this review.');
    } catch (ValidationException $exception) {
      $this->assertArrayHasKey('review', $exception->errors());
    }

    $this->assertSame(
      DocumentReview::STATUS_PENDING,
      $review->fresh()->status
    );
    $this->assertSame(
      Document::STATUS_PENDING_REVIEW,
      $document->fresh()->status
    );
    $this->assertDatabaseMissing('document_approvals', [
      'document_review_id' => $review->id,
    ]);
    $this->assertDatabaseMissing('verified_documents', [
      'document_id' => $document->id,
    ]);
  }

  private function createDocument(): Document
  {
    return Document::query()->create([
      'document_code' => 'DOC-WORKFLOW-' . strtoupper(uniqid()),
      'document_type_id' => $this->documentType->id,
      'status' => Document::STATUS_EXTRACTED,
      'uploaded_by' => $this->staff->id,
    ]);
  }

  private function createValidExtraction(
    Document $document,
    int $version
  ): ExtractedDocumentData {
    $extraction = ExtractedDocumentData::query()->create([
      'document_id' => $document->id,
      'processing_attempt_id' => null,
      'based_on_extraction_id' => null,
      'created_by' => $this->staff->id,
      'extraction_version' => $version,
      'extraction_source' => 'ai',
      'document_number' => 'INV-WORKFLOW-001',
      'document_date' => '2026-10-15',
      'supplier_name' => 'PT Contoh Supplier',
      'supplier_address' => 'Jakarta',
      'buyer_name' => 'PT Contoh Buyer',
      'buyer_address' => 'Bandung',
      'currency_code' => 'IDR',
      'subtotal' => 100000,
      'tax_amount' => 0,
      'total_amount' => 100000,
      'due_date' => null,
      'expected_delivery_date' => null,
      'payment_terms' => 'Net 30',
      'extraction_data' => [
        'ai_metadata' => [
          'document_type_code' => 'COMMERCIAL_INVOICE',
        ],
      ],
    ]);

    $extraction->items()->create([
      'line_number' => 1,
      'description' => 'Komponen mesin',
      'quantity' => 2,
      'unit' => 'pcs',
      'unit_price' => 50000,
      'line_total' => 100000,
    ]);

    return $extraction;
  }
}
