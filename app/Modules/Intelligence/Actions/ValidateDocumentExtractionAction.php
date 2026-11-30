<?php

namespace App\Modules\Intelligence\Actions;

use App\Models\DocumentValidation;
use App\Models\DocumentValidationIssue;
use App\Models\ExtractedDocumentData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ValidateDocumentExtractionAction
{
  private const SUPPORTED_DOCUMENT_TYPES = [
    'COMMERCIAL_INVOICE',
    'PURCHASE_ORDER',
  ];

  private const MONEY_TOLERANCE = 0.02;

  /**
   * Validate an extraction and persist its validation result.
   *
   * Revalidating the same extraction updates its latest validation
   * record instead of creating unnecessary duplicate records.
   */
  public function execute(
    ExtractedDocumentData $extraction
  ): DocumentValidation {
    return DB::transaction(function () use ($extraction) {
      $extraction = ExtractedDocumentData::query()
        ->whereKey($extraction->getKey())
        ->lockForUpdate()
        ->firstOrFail();

      $extraction->load([
        'items',
        'document.documentType',
        'processingAttempt.classifiedDocumentType',
      ]);

      $issues = [];

      $documentTypeCode = $this->resolveDocumentTypeCode(
        $extraction
      );

      $this->validateDocumentType(
        $documentTypeCode,
        $issues
      );

      $this->validateRequiredFields(
        $extraction,
        $issues
      );

      $this->validateCurrency(
        $extraction,
        $issues
      );

      $this->validateHeaderAmounts(
        $extraction,
        $issues
      );

      $this->validateDates(
        $extraction,
        $issues
      );

      $this->validateItems(
        $extraction,
        $issues
      );

      $this->validateAmountConsistency(
        $extraction,
        $issues
      );

      $errorCount = collect($issues)
        ->where('severity', DocumentValidationIssue::SEVERITY_ERROR)
        ->count();

      $warningCount = collect($issues)
        ->where('severity', DocumentValidationIssue::SEVERITY_WARNING)
        ->count();

      $infoCount = collect($issues)
        ->where('severity', DocumentValidationIssue::SEVERITY_INFO)
        ->count();

      $status = match (true) {
        $errorCount > 0 => DocumentValidation::STATUS_FAILED,
        $warningCount > 0 => DocumentValidation::STATUS_WARNING,
        default => DocumentValidation::STATUS_PASSED,
      };

      $summary = [
        'document_type' => $documentTypeCode,
        'extraction_version' => $extraction->extraction_version,
        'total_issues' => count($issues),
        'error_count' => $errorCount,
        'warning_count' => $warningCount,
        'info_count' => $infoCount,
        'checks' => [
          'document_type' => true,
          'required_fields' => true,
          'currency' => true,
          'header_amounts' => true,
          'dates' => true,
          'line_items' => true,
          'amount_consistency' => true,
        ],
      ];

      $validation = DocumentValidation::query()
        ->where('extracted_document_data_id', $extraction->id)
        ->orderByDesc('id')
        ->lockForUpdate()
        ->first();

      if ($validation) {
        $validation->update([
          'status' => $status,
          'summary' => $summary,
          'validated_at' => now(),
        ]);

        $validation->issues()->delete();
      } else {
        $validation = DocumentValidation::create([
          'extracted_document_data_id' => $extraction->id,
          'status' => $status,
          'summary' => $summary,
          'validated_at' => now(),
        ]);
      }

      foreach ($issues as $issue) {
        $validation->issues()->create($issue);
      }

      return $validation->load('issues');
    }, 3);
  }

  private function resolveDocumentTypeCode(
    ExtractedDocumentData $extraction
  ): ?string {
    $attemptType = $extraction->processingAttempt
      ?->classifiedDocumentType
      ?->code;

    if ($attemptType) {
      return Str::upper(trim($attemptType));
    }

    $metadataType = data_get(
      $extraction->extraction_data,
      'ai_metadata.document_type_code'
    );

    if ($metadataType) {
      return Str::upper(trim($metadataType));
    }

    $documentType = $extraction->document
      ?->documentType
      ?->code;

    return $documentType
      ? Str::upper(trim($documentType))
      : null;
  }

  private function validateDocumentType(
    ?string $documentTypeCode,
    array &$issues
  ): void {
    if (!$documentTypeCode) {
      $this->addIssue(
        $issues,
        'document_type',
        'error',
        'DOCUMENT_TYPE_MISSING',
        'Document type could not be determined.'
      );

      return;
    }

    if (!in_array(
      $documentTypeCode,
      self::SUPPORTED_DOCUMENT_TYPES,
      true
    )) {
      $this->addIssue(
        $issues,
        'document_type',
        'error',
        'UNSUPPORTED_DOCUMENT_TYPE',
        "Document type {$documentTypeCode} is not supported."
      );
    }
  }

  private function validateRequiredFields(
    ExtractedDocumentData $extraction,
    array &$issues
  ): void {
    $requiredFields = [
      'document_number' => 'Document number',
      'document_date' => 'Document date',
      'supplier_name' => 'Supplier name',
      'buyer_name' => 'Buyer name',
      'currency_code' => 'Currency code',
      'total_amount' => 'Total amount',
    ];

    foreach ($requiredFields as $field => $label) {
      $value = $extraction->{$field};

      if ($value === null || trim((string) $value) === '') {
        $this->addIssue(
          $issues,
          $field,
          'error',
          'REQUIRED_FIELD_MISSING',
          "{$label} is missing from the extracted document."
        );
      }
    }
  }

  private function validateCurrency(
    ExtractedDocumentData $extraction,
    array &$issues
  ): void {
    $currency = $extraction->currency_code;

    if ($currency === null || trim($currency) === '') {
      return;
    }

    if (!preg_match('/^[A-Z]{3}$/', strtoupper(trim($currency)))) {
      $this->addIssue(
        $issues,
        'currency_code',
        'error',
        'INVALID_CURRENCY_FORMAT',
        'Currency code must contain exactly three alphabetic characters.'
      );
    }
  }

  private function validateHeaderAmounts(
    ExtractedDocumentData $extraction,
    array &$issues
  ): void {
    $amountFields = [
      'subtotal' => 'Subtotal',
      'tax_amount' => 'Tax amount',
      'total_amount' => 'Total amount',
    ];

    foreach ($amountFields as $field => $label) {
      $value = $extraction->{$field};

      if ($value === null) {
        continue;
      }

      if (!is_numeric($value)) {
        $this->addIssue(
          $issues,
          $field,
          'error',
          'INVALID_AMOUNT_FORMAT',
          "{$label} must be a numeric value."
        );

        continue;
      }

      if ((float) $value < 0) {
        $this->addIssue(
          $issues,
          $field,
          'error',
          'NEGATIVE_AMOUNT',
          "{$label} cannot be negative."
        );
      }
    }
  }

  private function validateDates(
    ExtractedDocumentData $extraction,
    array &$issues
  ): void {
    $documentDate = $extraction->document_date;
    $dueDate = $extraction->due_date;
    $deliveryDate = $extraction->expected_delivery_date;

    if ($documentDate && $dueDate && $dueDate->lt($documentDate)) {
      $this->addIssue(
        $issues,
        'due_date',
        'warning',
        'DUE_DATE_BEFORE_DOCUMENT_DATE',
        'Due date is earlier than the document date. Please verify the extracted dates.'
      );
    }

    if (
      $documentDate
      && $deliveryDate
      && $deliveryDate->lt($documentDate)
    ) {
      $this->addIssue(
        $issues,
        'expected_delivery_date',
        'warning',
        'DELIVERY_DATE_BEFORE_DOCUMENT_DATE',
        'Expected delivery date is earlier than the document date. Please verify the extracted dates.'
      );
    }
  }

  private function validateItems(
    ExtractedDocumentData $extraction,
    array &$issues
  ): void {
    $items = $extraction->items;

    if ($items->isEmpty()) {
      $this->addIssue(
        $issues,
        'items',
        'warning',
        'LINE_ITEMS_MISSING',
        'No line items were extracted. Manual verification is recommended.'
      );

      return;
    }

    foreach ($items as $item) {
      $prefix = "items.{$item->line_number}";

      if (
        $item->description === null
        || trim($item->description) === ''
      ) {
        $this->addIssue(
          $issues,
          "{$prefix}.description",
          'warning',
          'ITEM_DESCRIPTION_MISSING',
          "Description is missing for line item {$item->line_number}."
        );
      }

      $numericFields = [
        'quantity' => 'Quantity',
        'unit_price' => 'Unit price',
        'line_total' => 'Line total',
      ];

      foreach ($numericFields as $field => $label) {
        $value = $item->{$field};

        if ($value === null) {
          $this->addIssue(
            $issues,
            "{$prefix}.{$field}",
            'warning',
            'ITEM_VALUE_MISSING',
            "{$label} is missing for line item {$item->line_number}."
          );

          continue;
        }

        if (!is_numeric($value)) {
          $this->addIssue(
            $issues,
            "{$prefix}.{$field}",
            'error',
            'INVALID_ITEM_NUMBER',
            "{$label} must be numeric for line item {$item->line_number}."
          );

          continue;
        }

        if ((float) $value < 0) {
          $this->addIssue(
            $issues,
            "{$prefix}.{$field}",
            'error',
            'NEGATIVE_ITEM_VALUE',
            "{$label} cannot be negative for line item {$item->line_number}."
          );
        }
      }

      if (
        $item->quantity !== null
        && (float) $item->quantity <= 0
      ) {
        $this->addIssue(
          $issues,
          "{$prefix}.quantity",
          'error',
          'INVALID_ITEM_QUANTITY',
          "Quantity must be greater than zero for line item {$item->line_number}."
        );
      }

      if (
        $item->quantity !== null
        && $item->unit_price !== null
        && $item->line_total !== null
        && is_numeric($item->quantity)
        && is_numeric($item->unit_price)
        && is_numeric($item->line_total)
      ) {
        $expectedTotal = round(
          (float) $item->quantity * (float) $item->unit_price,
          4
        );

        $actualTotal = (float) $item->line_total;

        if (
          abs($expectedTotal - $actualTotal)
          > self::MONEY_TOLERANCE
        ) {
          $this->addIssue(
            $issues,
            "{$prefix}.line_total",
            'warning',
            'LINE_TOTAL_MISMATCH',
            "Line total does not match quantity multiplied by unit price for line item {$item->line_number}."
          );
        }
      }
    }
  }

  private function validateAmountConsistency(
    ExtractedDocumentData $extraction,
    array &$issues
  ): void {
    $items = $extraction->items;

    $lineTotals = $items
      ->filter(fn($item) => $item->line_total !== null)
      ->map(fn($item) => (float) $item->line_total);

    if (
      $extraction->subtotal !== null
      && $lineTotals->isNotEmpty()
    ) {
      $itemsTotal = round($lineTotals->sum(), 4);

      if (
        abs($itemsTotal - (float) $extraction->subtotal)
        > self::MONEY_TOLERANCE
      ) {
        $this->addIssue(
          $issues,
          'subtotal',
          'warning',
          'SUBTOTAL_ITEMS_MISMATCH',
          'Subtotal does not match the sum of extracted line item totals.'
        );
      }
    }

    if (
      $extraction->subtotal !== null
      && $extraction->tax_amount !== null
      && $extraction->total_amount !== null
    ) {
      $expectedTotal = round(
        (float) $extraction->subtotal
          + (float) $extraction->tax_amount,
        4
      );

      if (
        abs($expectedTotal - (float) $extraction->total_amount)
        > self::MONEY_TOLERANCE
      ) {
        $this->addIssue(
          $issues,
          'total_amount',
          'warning',
          'HEADER_TOTAL_MISMATCH',
          'Total amount does not match subtotal plus tax amount. Additional charges or discounts may need verification.'
        );
      }
    }
  }

  private function addIssue(
    array &$issues,
    ?string $fieldPath,
    string $severity,
    string $issueCode,
    string $message
  ): void {
    $issues[] = [
      'field_path' => $fieldPath,
      'severity' => $severity,
      'issue_code' => $issueCode,
      'message' => $message,
    ];
  }
}
