<?php

namespace App\Modules\Intelligence\Actions;

use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\ExtractedDocumentData;
use App\Modules\Intelligence\DTOs\DocumentInformationExtractionResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PersistDocumentExtractionAction
{
  public function __construct(
    private readonly ValidateDocumentExtractionAction $validator
  ) {}

  public function execute(
    DocumentProcessingAttempt $attempt,
    DocumentInformationExtractionResult $result
  ): ExtractedDocumentData {
    $this->validateLineNumbers($result->items);

    return DB::transaction(function () use ($attempt, $result) {
      /*
       * Lock the parent document first.
       * This serializes extraction version generation for one document.
       */
      $document = Document::query()
        ->lockForUpdate()
        ->findOrFail($attempt->document_id);

      $lockedAttempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->findOrFail($attempt->id);

      if ((int) $lockedAttempt->document_id !== (int) $document->id) {
        throw new RuntimeException(
          'Processing attempt does not belong to the expected document.'
        );
      }

      /*
       * Verify classification before persisting extraction.
       */
      $lockedAttempt->loadMissing('classifiedDocumentType');

      $classification = $lockedAttempt->classification_result ?? [];

      if (($classification['status'] ?? null) !== 'classified') {
        throw new RuntimeException(
          'Only successfully classified documents can be persisted.'
        );
      }

      if (! $lockedAttempt->classifiedDocumentType) {
        throw new RuntimeException(
          'The classified document type could not be found.'
        );
      }

      if (
        $lockedAttempt->classifiedDocumentType->code
        !== $result->documentTypeCode
      ) {
        throw new RuntimeException(
          'Extraction document type does not match the classified document type.'
        );
      }

      /*
       * Idempotency:
       * Reuse an existing extraction and ensure it has a current validation.
       */
      $existingExtraction = ExtractedDocumentData::query()
        ->where('processing_attempt_id', $lockedAttempt->id)
        ->first();

      if ($existingExtraction) {
        $this->validator->execute($existingExtraction);

        return $existingExtraction->load([
          'items',
          'fieldEvidence',
          'validations.issues',
        ]);
      }

      /*
       * Generate the next extraction version.
       * The document row lock prevents concurrent version conflicts.
       */
      $latestVersion = ExtractedDocumentData::query()
        ->where('document_id', $document->id)
        ->max('extraction_version');

      $nextVersion = ((int) $latestVersion) + 1;

      $fields = $result->fields;

      /*
       * Persist extraction header.
       */
      $extraction = ExtractedDocumentData::query()->create([
        'document_id' => $document->id,
        'processing_attempt_id' => $lockedAttempt->id,
        'based_on_extraction_id' => null,
        'created_by' => null,
        'extraction_version' => $nextVersion,
        'extraction_source' => 'ai',

        'document_number' => $fields['document_number'] ?? null,
        'document_date' => $fields['document_date'] ?? null,

        'supplier_name' => $fields['supplier_name'] ?? null,
        'supplier_address' => $fields['supplier_address'] ?? null,

        'buyer_name' => $fields['buyer_name'] ?? null,
        'buyer_address' => $fields['buyer_address'] ?? null,

        'currency_code' => $fields['currency_code'] ?? null,

        'subtotal' => $fields['subtotal'] ?? null,
        'tax_amount' => $fields['tax_amount'] ?? null,
        'total_amount' => $fields['total_amount'] ?? null,

        'due_date' => $fields['due_date'] ?? null,
        'expected_delivery_date' => $fields['expected_delivery_date'] ?? null,

        'payment_terms' => $fields['payment_terms'] ?? null,

        'extraction_data' => [
          'additional_fields' => $fields['additional_fields'] ?? [],
          'ai_metadata' => [
            'provider' => $result->provider,
            'model' => $result->model,
            'prompt_version' => $result->promptVersion,
            'document_type_code' => $result->documentTypeCode,
          ],
        ],
      ]);

      /*
       * Persist line items.
       */
      foreach ($result->items as $item) {
        $extraction->items()->create([
          'line_number' => $item['line_number'],
          'description' => $item['description'],
          'quantity' => $item['quantity'],
          'unit' => $item['unit'],
          'unit_price' => $item['unit_price'],
          'line_total' => $item['line_total'],
        ]);
      }

      /*
       * Persist field evidence.
       */
      foreach ($result->evidence as $evidence) {
        $extraction->fieldEvidence()->create([
          'field_path' => $evidence['field_path'],
          'page_number' => $evidence['page_number'],
          'quoted_text' => $evidence['quoted_text'],
          'bounding_box' => $evidence['bounding_box'],
        ]);
      }

      /*
       * Validate the persisted AI extraction before returning it.
       */
      $this->validator->execute($extraction);

      return $extraction->load([
        'items',
        'fieldEvidence',
        'validations.issues',
      ]);
    }, 3);
  }

  private function validateLineNumbers(array $items): void
  {
    $lineNumbers = [];

    foreach ($items as $item) {
      $lineNumber = $item['line_number'] ?? null;

      if (
        ! is_int($lineNumber)
        || $lineNumber < 1
      ) {
        throw ValidationException::withMessages([
          'items' => 'Every extraction item must have a positive integer line number.',
        ]);
      }

      if (in_array($lineNumber, $lineNumbers, true)) {
        throw ValidationException::withMessages([
          'items' => "Duplicate extraction line number: {$lineNumber}.",
        ]);
      }

      $lineNumbers[] = $lineNumber;
    }
  }
}
