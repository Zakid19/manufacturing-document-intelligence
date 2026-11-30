<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use App\Modules\Reporting\Services\DocumentStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentStatisticsTest extends TestCase
{
  use RefreshDatabase;

  public function test_it_generates_document_statistics_correctly(): void
  {
    $user = User::factory()->create([
      'is_active' => true,
    ]);

    $invoice = DocumentType::query()->create([
      'code' => 'INVOICE',
      'name' => 'Invoice',
      'is_active' => true,
    ]);

    $purchaseOrder = DocumentType::query()->create([
      'code' => 'PURCHASE_ORDER',
      'name' => 'Purchase Order',
      'is_active' => true,
    ]);

    // Invoice document
    $this->createDocument(
      $user,
      $invoice,
      'DOC-STAT-001',
      Document::STATUS_UPLOADED,
      now()->subDays(2)
    );

    // Second invoice document
    $this->createDocument(
      $user,
      $invoice,
      'DOC-STAT-002',
      Document::STATUS_APPROVED,
      now()->subDays(1)
    );

    // Document without assigned type
    $this->createDocument(
      $user,
      null,
      'DOC-STAT-003',
      Document::STATUS_UPLOADED,
      now()->subDay()
    );

    // Document outside the selected period
    $this->createDocument(
      $user,
      $purchaseOrder,
      'DOC-STAT-004',
      Document::STATUS_APPROVED,
      now()->subDays(60)
    );

    // Soft-deleted document must not be counted
    $deletedDocument = $this->createDocument(
      $user,
      $purchaseOrder,
      'DOC-STAT-005',
      Document::STATUS_UPLOADED,
      now()->subDay()
    );

    $deletedDocument->delete();

    $statistics = app(DocumentStatisticsService::class)->generate([
      'start_date' => now()->subDays(7)->toDateString(),
      'end_date' => now()->toDateString(),
      'document_type_id' => null,
    ]);

    $this->assertSame(3, $statistics['total']);

    $this->assertSame([
      Document::STATUS_APPROVED => 1,
      Document::STATUS_UPLOADED => 2,
    ], $statistics['by_status']);

    $this->assertSame([
      [
        'label' => 'Invoice',
        'total' => 2,
      ],
      [
        'label' => 'Unassigned',
        'total' => 1,
      ],
    ], $statistics['by_type']);
  }

  public function test_it_filters_documents_by_document_type(): void
  {
    $user = User::factory()->create([
      'is_active' => true,
    ]);

    $invoice = DocumentType::query()->create([
      'code' => 'INVOICE',
      'name' => 'Invoice',
      'is_active' => true,
    ]);

    $purchaseOrder = DocumentType::query()->create([
      'code' => 'PURCHASE_ORDER',
      'name' => 'Purchase Order',
      'is_active' => true,
    ]);

    $this->createDocument(
      $user,
      $invoice,
      'DOC-FILTER-001',
      Document::STATUS_UPLOADED,
      now()->subDay()
    );

    $this->createDocument(
      $user,
      $purchaseOrder,
      'DOC-FILTER-002',
      Document::STATUS_APPROVED,
      now()->subDay()
    );

    $statistics = app(DocumentStatisticsService::class)->generate([
      'start_date' => now()->subDays(7)->toDateString(),
      'end_date' => now()->toDateString(),
      'document_type_id' => $invoice->id,
    ]);

    $this->assertSame(1, $statistics['total']);

    $this->assertSame([
      Document::STATUS_UPLOADED => 1,
    ], $statistics['by_status']);

    $this->assertSame([
      [
        'label' => 'Invoice',
        'total' => 1,
      ],
    ], $statistics['by_type']);
  }

  private function createDocument(
    User $user,
    ?DocumentType $type,
    string $documentCode,
    string $status,
    $createdAt
  ): Document {
    $document = Document::query()->create([
      'document_code' => $documentCode,
      'document_type_id' => $type?->id,
      'status' => $status,
      'uploaded_by' => $user->id,
    ]);

    $document->forceFill([
      'created_at' => $createdAt,
    ])->saveQuietly();

    return $document;
  }
}
