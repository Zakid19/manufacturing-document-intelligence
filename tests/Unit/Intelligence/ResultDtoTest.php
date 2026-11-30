<?php

namespace Tests\Unit\Intelligence;

use App\Modules\Intelligence\DTOs\DocumentClassificationResult;
use App\Modules\Intelligence\DTOs\DocumentInformationExtractionResult;
use PHPUnit\Framework\TestCase;

class ResultDtoTest extends TestCase
{
  public function test_document_classification_result_maps_properties_to_array(): void
  {
    $result = new DocumentClassificationResult(
      status: 'classified',
      documentTypeId: 7,
      documentTypeCode: 'PURCHASE_ORDER',
      confidence: 0.94,
      evidence: ['purchase order', 'order quantity'],
      reason: 'Document indicators matched.',
      provider: 'mock',
      model: 'mock-v1',
      promptVersion: 3,
      requiresVisualProcessing: false,
    );

    $this->assertSame([
      'status' => 'classified',
      'document_type_id' => 7,
      'document_type_code' => 'PURCHASE_ORDER',
      'confidence' => 0.94,
      'evidence' => ['purchase order', 'order quantity'],
      'reason' => 'Document indicators matched.',
      'provider' => 'mock',
      'model' => 'mock-v1',
      'prompt_version' => 3,
      'requires_visual_processing' => false,
    ], $result->toArray());
  }

  public function test_document_information_extraction_result_maps_properties_to_array(): void
  {
    $fields = [
      'document_number' => 'INV-001',
      'total_amount' => 1500.50,
      'additional_fields' => [],
    ];

    $items = [
      [
        'line_number' => 1,
        'description' => 'Steel plate',
        'quantity' => 10.0,
        'unit' => 'PCS',
        'unit_price' => 150.05,
        'line_total' => 1500.50,
      ],
    ];

    $evidence = [
      [
        'field_path' => 'document_number',
        'page_number' => 1,
        'quoted_text' => 'INV-001',
        'bounding_box' => null,
      ],
    ];

    $result = new DocumentInformationExtractionResult(
      documentTypeCode: 'COMMERCIAL_INVOICE',
      fields: $fields,
      items: $items,
      evidence: $evidence,
      provider: 'mock',
      model: 'mock-v1',
      promptVersion: 2,
    );

    $this->assertSame([
      'document_type_code' => 'COMMERCIAL_INVOICE',
      'fields' => $fields,
      'items' => $items,
      'evidence' => $evidence,
      'provider' => 'mock',
      'model' => 'mock-v1',
      'prompt_version' => 2,
    ], $result->toArray());
  }
}
