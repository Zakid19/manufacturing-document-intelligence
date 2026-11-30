<?php

namespace Tests\Unit\AI;

use App\Modules\AI\Providers\MockProvider;
use PHPUnit\Framework\TestCase;

class MockProviderTest extends TestCase
{
  private MockProvider $provider;

  protected function setUp(): void
  {
    parent::setUp();

    $this->provider = new MockProvider();
  }

  public function test_it_classifies_purchase_order_content(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'Classify the document.',
      userPrompt: <<<'PROMPT'
<document_content>
Purchase Order No: PO-123.
Order Quantity: 100.
Delivery Date: 2026-01-01.
</document_content>
PROMPT,
      options: ['stage' => 'classification'],
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('mock', $response['provider']);
    $this->assertSame('mock-v1', $response['model']);
    $this->assertSame('STOP', $response['finish_reason']);
    $this->assertSame('PURCHASE_ORDER', $decoded['document_type_code']);
    $this->assertEqualsWithDelta(0.9, $decoded['confidence'], 0.000001);
    $this->assertContains('purchase order', $decoded['evidence']);
    $this->assertSame($decoded, $response['raw']);
  }

  public function test_it_classifies_commercial_invoice_content(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'Classify the document.',
      userPrompt: <<<'PROMPT'
<document_content>
Commercial Invoice Number: INV-001.
Bill To: Example Buyer.
Amount Due: 1000 USD.
</document_content>
PROMPT,
      options: ['stage' => 'classification'],
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('COMMERCIAL_INVOICE', $decoded['document_type_code']);
    $this->assertEqualsWithDelta(0.9, $decoded['confidence'], 0.000001);
    $this->assertContains('commercial invoice', $decoded['evidence']);
  }

  public function test_it_returns_unknown_when_no_classification_indicators_are_found(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'Classify the document.',
      userPrompt: '<document_content>General company information.</document_content>',
      options: ['stage' => 'classification'],
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('UNKNOWN', $decoded['document_type_code']);
    $this->assertSame(0.2, $decoded['confidence']);
    $this->assertSame([], $decoded['evidence']);
  }

  public function test_it_returns_unknown_when_classification_indicators_are_ambiguous(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'Classify the document.',
      userPrompt: '<document_content>Purchase Order invoice number</document_content>',
      options: ['stage' => 'classification'],
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('UNKNOWN', $decoded['document_type_code']);
    $this->assertSame(0.4, $decoded['confidence']);
    $this->assertSame([], $decoded['evidence']);
  }

  public function test_it_builds_empty_extraction_fields_for_supported_document_types(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'Extract document information.',
      userPrompt: <<<'PROMPT'
<document_type_code>
PURCHASE_ORDER
</document_type_code>
PROMPT,
      options: ['stage' => 'information_extraction'],
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('PURCHASE_ORDER', $decoded['document_type_code']);
    $this->assertArrayHasKey('document_number', $decoded['fields']);
    $this->assertArrayHasKey('total_amount', $decoded['fields']);
    $this->assertNull($decoded['fields']['document_number']);
    $this->assertNull($decoded['fields']['total_amount']);
    $this->assertSame([], $decoded['items']);
    $this->assertSame([], $decoded['evidence']);
  }

  public function test_it_returns_empty_extraction_for_unsupported_document_type(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'Extract document information.',
      userPrompt: <<<'PROMPT'
<document_type_code>
DELIVERY_NOTE
</document_type_code>
PROMPT,
      options: ['stage' => 'information_extraction'],
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('DELIVERY_NOTE', $decoded['document_type_code']);
    $this->assertSame([], $decoded['fields']);
    $this->assertSame([], $decoded['items']);
    $this->assertSame([], $decoded['evidence']);
  }

  public function test_it_returns_default_mock_response_for_unknown_stage(): void
  {
    $response = $this->provider->generate(
      systemPrompt: 'System prompt.',
      userPrompt: 'User prompt.',
    );

    $decoded = json_decode($response['text'], true, 512, JSON_THROW_ON_ERROR);

    $this->assertTrue($decoded['mock']);
    $this->assertSame('Mock AI Provider is working.', $decoded['message']);
    $this->assertNull($decoded['document_type']);
    $this->assertSame([], $decoded['fields']);
    $this->assertSame($decoded, $response['raw']);
  }
}
