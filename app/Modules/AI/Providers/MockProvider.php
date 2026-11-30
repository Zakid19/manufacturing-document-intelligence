<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\Contracts\AIProviderInterface;

class MockProvider implements AIProviderInterface
{
  public function generate(
    string $systemPrompt,
    string $userPrompt,
    array $attachments = [],
    array $options = []
  ): array {
    $stage = $options['stage'] ?? null;

    $documentContent = $this->extractDocumentContent($userPrompt);

    if ($stage === 'classification') {
      $mockResponse = $this->buildClassificationResponse(
        $documentContent
      );
    } elseif ($stage === 'information_extraction') {
      $documentTypeCode = $this->extractDocumentTypeCode(
        $userPrompt
      );

      $mockResponse = $this->buildExtractionResponse(
        $documentTypeCode
      );
    } else {
      $mockResponse = [
        'mock' => true,
        'message' => 'Mock AI Provider is working.',
        'document_type' => null,
        'fields' => [],
      ];
    }

    return [
      'text' => json_encode(
        $mockResponse,
        JSON_PRETTY_PRINT
          | JSON_UNESCAPED_SLASHES
          | JSON_UNESCAPED_UNICODE
      ),
      'provider' => 'mock',
      'model' => 'mock-v1',
      'finish_reason' => 'STOP',
      'usage' => [],
      'raw' => $mockResponse,
    ];
  }

  private function extractDocumentContent(string $userPrompt): string
  {
    $matched = preg_match(
      '/<document_content>(.*?)<\/document_content>/s',
      $userPrompt,
      $matches
    );

    return $matched === 1 ? trim($matches[1]) : '';
  }

  private function extractDocumentTypeCode(string $userPrompt): string
  {
    $matched = preg_match(
      '/<document_type_code>\s*(.*?)\s*<\/document_type_code>/s',
      $userPrompt,
      $matches
    );

    return $matched === 1
      ? strtoupper(trim($matches[1]))
      : 'UNKNOWN';
  }

  private function buildClassificationResponse(string $content): array
  {
    $normalized = mb_strtolower($content);

    $purchaseOrderIndicators = [
      'purchase order',
      'purchase order no',
      'po number',
      'po no',
      'order quantity',
      'delivery date',
      'ship to',
    ];

    $commercialInvoiceIndicators = [
      'commercial invoice',
      'invoice number',
      'invoice no',
      'bill to',
      'amount due',
      'total invoice',
      'unit price',
      'payment terms',
    ];

    $purchaseOrderMatches = $this->matchedIndicators(
      $normalized,
      $purchaseOrderIndicators
    );

    $commercialInvoiceMatches = $this->matchedIndicators(
      $normalized,
      $commercialInvoiceIndicators
    );

    $purchaseOrderScore = count($purchaseOrderMatches);
    $commercialInvoiceScore = count($commercialInvoiceMatches);

    if ($purchaseOrderScore === 0 && $commercialInvoiceScore === 0) {
      return [
        'mock' => true,
        'document_type_code' => 'UNKNOWN',
        'confidence' => 0.20,
        'evidence' => [],
        'reason' => 'No recognizable document indicators were found.',
      ];
    }

    if ($purchaseOrderScore === $commercialInvoiceScore) {
      return [
        'mock' => true,
        'document_type_code' => 'UNKNOWN',
        'confidence' => 0.40,
        'evidence' => [],
        'reason' => 'The document indicators are ambiguous.',
      ];
    }

    if ($purchaseOrderScore > $commercialInvoiceScore) {
      return [
        'mock' => true,
        'document_type_code' => 'PURCHASE_ORDER',
        'confidence' => min(
          0.95,
          0.70 + ($purchaseOrderScore * 0.05)
        ),
        'evidence' => $purchaseOrderMatches,
        'reason' => 'Mock classification based on purchase order indicators.',
      ];
    }

    return [
      'mock' => true,
      'document_type_code' => 'COMMERCIAL_INVOICE',
      'confidence' => min(
        0.95,
        0.70 + ($commercialInvoiceScore * 0.05)
      ),
      'evidence' => $commercialInvoiceMatches,
      'reason' => 'Mock classification based on commercial invoice indicators.',
    ];
  }

  private function buildExtractionResponse(string $documentTypeCode): array
  {
    if (! in_array($documentTypeCode, [
      'COMMERCIAL_INVOICE',
      'PURCHASE_ORDER',
    ], true)) {
      return [
        'document_type_code' => $documentTypeCode,
        'fields' => [],
        'items' => [],
        'evidence' => [],
      ];
    }

    return [
      'document_type_code' => $documentTypeCode,
      'fields' => [
        'document_number' => null,
        'document_date' => null,
        'supplier_name' => null,
        'supplier_address' => null,
        'buyer_name' => null,
        'buyer_address' => null,
        'currency_code' => null,
        'subtotal' => null,
        'tax_amount' => null,
        'total_amount' => null,
        'due_date' => null,
        'expected_delivery_date' => null,
        'payment_terms' => null,
        'additional_fields' => [],
      ],
      'items' => [],
      'evidence' => [],
    ];
  }

  private function matchedIndicators(
    string $content,
    array $indicators
  ): array {
    $matched = [];

    foreach ($indicators as $indicator) {
      if (str_contains($content, $indicator)) {
        $matched[] = $indicator;
      }
    }

    return $matched;
  }
}
