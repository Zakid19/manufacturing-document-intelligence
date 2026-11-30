<?php

namespace App\Modules\Workflow\Actions;

use App\Models\Document;
use App\Models\ExtractedDocumentData;
use App\Models\User;
use App\Modules\Intelligence\Actions\ValidateDocumentExtractionAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SaveExtractionCorrectionAction
{
  public function __construct(
    private readonly ValidateDocumentExtractionAction $validator
  ) {}

  public function execute(
    Document $document,
    ExtractedDocumentData $baseExtraction,
    User $user,
    array $data
  ): ExtractedDocumentData {
    return DB::transaction(function () use (
      $document,
      $baseExtraction,
      $user,
      $data
    ) {
      $lockedDocument = Document::query()
        ->lockForUpdate()
        ->findOrFail($document->id);

      if (in_array($lockedDocument->status, [
        Document::STATUS_PENDING_REVIEW,
        Document::STATUS_APPROVED,
      ], true)) {
        throw ValidationException::withMessages([
          'extraction' => 'Dokumen yang sedang dalam review atau sudah disetujui tidak dapat dikoreksi.',
        ]);
      }

      $lockedBase = ExtractedDocumentData::query()
        ->lockForUpdate()
        ->with('items')
        ->findOrFail($baseExtraction->id);

      if (
        (int) $lockedBase->document_id
        !== (int) $lockedDocument->id
      ) {
        throw new RuntimeException(
          'Extraction does not belong to the specified document.'
        );
      }

      $latestExtractionId = ExtractedDocumentData::query()
        ->where('document_id', $lockedDocument->id)
        ->orderByDesc('extraction_version')
        ->value('id');

      if ((int) $latestExtractionId !== (int) $lockedBase->id) {
        throw ValidationException::withMessages([
          'extraction' => 'Versi extraction sudah berubah. Muat ulang halaman sebelum melakukan koreksi.',
        ]);
      }

      $latestVersion = ExtractedDocumentData::query()
        ->where('document_id', $lockedDocument->id)
        ->max('extraction_version');

      $nextVersion = ((int) $latestVersion) + 1;

      $allowedFields = [
        'document_number',
        'document_date',
        'supplier_name',
        'supplier_address',
        'buyer_name',
        'buyer_address',
        'currency_code',
        'subtotal',
        'tax_amount',
        'total_amount',
        'due_date',
        'expected_delivery_date',
        'payment_terms',
      ];

      $headerData = [];

      foreach ($allowedFields as $field) {
        $headerData[$field] = $data[$field] ?? null;
      }

      // Preserve original extraction metadata and AI provenance.
      $extractionData = $lockedBase->extraction_data ?? [];

      $extractionData['manual_correction'] = [
        'based_on_extraction_id' => $lockedBase->id,
        'corrected_by' => $user->id,
        'corrected_at' => now()->toIso8601String(),
      ];

      $newExtraction = ExtractedDocumentData::query()->create(
        array_merge($headerData, [
          'document_id' => $lockedDocument->id,
          'processing_attempt_id' => null,
          'based_on_extraction_id' => $lockedBase->id,
          'created_by' => $user->id,
          'extraction_version' => $nextVersion,
          'extraction_source' => 'manual',
          'extraction_data' => $extractionData,
        ])
      );

      // Save corrected line items.
      foreach (array_values($data['items'] ?? []) as $index => $item) {
        $newExtraction->items()->create([
          'line_number' => $index + 1,
          'description' => $item['description'] ?? null,
          'quantity' => $item['quantity'] ?? null,
          'unit' => $item['unit'] ?? null,
          'unit_price' => $item['unit_price'] ?? null,
          'line_total' => $item['line_total'] ?? null,
        ]);
      }

      /*
             * Validate the complete manual extraction using
             * the same validation rules as AI-generated extraction.
             *
             * This creates or updates the validation record and
             * its issues for this specific extraction version.
             */
      $this->validator->execute($newExtraction);

      return $newExtraction->load([
        'creator',
        'items',
        'fieldEvidence',
        'basedOnExtraction',
        'validations.issues',
      ]);
    }, 3);
  }
}
