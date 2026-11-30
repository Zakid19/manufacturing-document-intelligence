<?php

namespace App\Modules\Workflow\Actions;

use App\Models\Document;
use App\Models\DocumentApproval;
use App\Models\DocumentReview;
use App\Models\ExtractedDocumentData;
use App\Models\VerifiedDocument;
use Illuminate\Validation\ValidationException;

class CreateVerifiedDocumentSnapshotAction
{
  public function execute(
    DocumentApproval $approval,
    Document $document,
    ExtractedDocumentData $extraction
  ): VerifiedDocument {
    if ($approval->decision !== DocumentApproval::DECISION_APPROVED) {
      throw ValidationException::withMessages([
        'approval' => 'Snapshot hanya dapat dibuat dari approval yang disetujui.',
      ]);
    }

    if ((int) $extraction->document_id !== (int) $document->id) {
      throw ValidationException::withMessages([
        'extraction' => 'Data extraction tidak sesuai dengan dokumen.',
      ]);
    }

    $review = DocumentReview::query()
      ->whereKey($approval->document_review_id)
      ->where('document_id', $document->id)
      ->where('extracted_document_data_id', $extraction->id)
      ->first();

    if (! $review || $review->status !== DocumentReview::STATUS_APPROVED) {
      throw ValidationException::withMessages([
        'approval' => 'Approval, review, dan extraction tidak memiliki relasi yang valid.',
      ]);
    }

    // Idempotency: one approval can only produce one snapshot.
    $existingSnapshot = VerifiedDocument::query()
      ->where('document_approval_id', $approval->id)
      ->with('items')
      ->first();

    if ($existingSnapshot) {
      return $existingSnapshot;
    }

    // The parent Document row is already locked by the approval action.
    $snapshotVersion = ((int) VerifiedDocument::query()
      ->where('document_id', $document->id)
      ->max('snapshot_version')) + 1;

    $snapshot = VerifiedDocument::query()->create([
      'document_id' => $document->id,
      'document_type_id' => $document->document_type_id,
      'document_approval_id' => $approval->id,
      'extracted_document_data_id' => $extraction->id,
      'snapshot_version' => $snapshotVersion,

      'document_number' => $extraction->document_number,
      'document_date' => $extraction->document_date,
      'supplier_name' => $extraction->supplier_name,
      'supplier_address' => $extraction->supplier_address,
      'buyer_name' => $extraction->buyer_name,
      'buyer_address' => $extraction->buyer_address,
      'currency_code' => $extraction->currency_code,
      'subtotal' => $extraction->subtotal,
      'tax_amount' => $extraction->tax_amount,
      'total_amount' => $extraction->total_amount,
      'due_date' => $extraction->due_date,
      'expected_delivery_date' => $extraction->expected_delivery_date,
      'payment_terms' => $extraction->payment_terms,
    ]);

    $items = $extraction->items()
      ->orderBy('line_number')
      ->get();

    if ($items->isNotEmpty()) {
      $snapshot->items()->createMany(
        $items->map(fn($item) => [
          'line_number' => $item->line_number,
          'description' => $item->description,
          'quantity' => $item->quantity,
          'unit' => $item->unit,
          'unit_price' => $item->unit_price,
          'line_total' => $item->line_total,
        ])->all()
      );
    }

    return $snapshot->load('items');
  }
}
