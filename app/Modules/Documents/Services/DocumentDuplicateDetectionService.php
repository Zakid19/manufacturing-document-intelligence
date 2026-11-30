<?php

namespace App\Modules\Documents\Services;

use App\Models\Document;
use App\Models\DocumentDuplicateCandidate;
use App\Models\DocumentFile;
use App\Models\ExtractedDocumentData;
use Illuminate\Support\Facades\DB;

class DocumentDuplicateDetectionService
{
  public const MATCH_EXACT_FILE_HASH = 'exact_file_hash';
  public const MATCH_BUSINESS_NUMBER = 'business_document_number';
  public const MATCH_MULTIPLE = 'multiple';

  /**
   * Detect documents with identical SHA-256 hashes.
   */
  public function detectExactFileDuplicates(
    Document $document
  ): array {
    $document->loadMissing('file');

    $currentFile = $document->file;

    if (! $currentFile) {
      return [];
    }

    $matches = DocumentFile::query()
      ->where('sha256_hash', $currentFile->sha256_hash)
      ->where('document_id', '!=', $document->id)
      ->whereHas('document')
      ->with('document')
      ->get();

    $candidates = [];

    foreach ($matches as $matchedFile) {
      $candidate = $this->recordCandidate(
        $document,
        $matchedFile->document,
        self::MATCH_EXACT_FILE_HASH,
        [
          'signals' => [
            'sha256_hash' => true,
          ],
          'sha256_hash' => $currentFile->sha256_hash,
          'uploaded_document_id' => $document->id,
          'matched_document_id' => $matchedFile->document_id,
        ]
      );

      if ($candidate) {
        $candidates[] = $candidate;
      }
    }

    return $candidates;
  }

  /**
   * Detect potential business duplicates after extraction.
   *
   * Only documents with the same document type and normalized
   * document number are considered.
   */
  public function detectBusinessDuplicates(
    ExtractedDocumentData $extraction
  ): array {
    $extraction->loadMissing('document');

    $document = $extraction->document;

    if (
      ! $document ||
      ! $document->document_type_id ||
      ! $extraction->document_number
    ) {
      return [];
    }

    $normalizedNumber = $this->normalizeIdentifier(
      $extraction->document_number
    );

    if ($normalizedNumber === '') {
      return [];
    }

    $otherDocuments = Document::query()
      ->where('document_type_id', $document->document_type_id)
      ->where('id', '!=', $document->id)
      ->with('latestExtraction')
      ->get();

    $candidates = [];

    foreach ($otherDocuments as $otherDocument) {
      $otherExtraction = $otherDocument->latestExtraction;

      if (
        ! $otherExtraction ||
        ! $otherExtraction->document_number
      ) {
        continue;
      }

      $otherNumber = $this->normalizeIdentifier(
        $otherExtraction->document_number
      );

      if ($normalizedNumber !== $otherNumber) {
        continue;
      }

      $candidate = $this->recordCandidate(
        $document,
        $otherDocument,
        self::MATCH_BUSINESS_NUMBER,
        [
          'signals' => [
            'document_number' => true,
          ],
          'document_type_id' => $document->document_type_id,
          'document_number' => $normalizedNumber,
          'current_supplier' => $extraction->supplier_name,
          'matched_supplier' => $otherExtraction->supplier_name,
          'current_buyer' => $extraction->buyer_name,
          'matched_buyer' => $otherExtraction->buyer_name,
        ]
      );

      if ($candidate) {
        $candidates[] = $candidate;
      }
    }

    return $candidates;
  }

  /**
   * Store a candidate using a normalized document pair.
   *
   * The database requires document_id < candidate_document_id.
   */
  private function recordCandidate(
    Document $firstDocument,
    Document $secondDocument,
    string $matchType,
    array $matchReason
  ): ?DocumentDuplicateCandidate {
    if ($firstDocument->id === $secondDocument->id) {
      return null;
    }

    $documentId = min(
      $firstDocument->id,
      $secondDocument->id
    );

    $candidateDocumentId = max(
      $firstDocument->id,
      $secondDocument->id
    );

    return DB::transaction(function () use (
      $documentId,
      $candidateDocumentId,
      $matchType,
      $matchReason
    ) {
      $candidate = DocumentDuplicateCandidate::query()
        ->where('document_id', $documentId)
        ->where('candidate_document_id', $candidateDocumentId)
        ->lockForUpdate()
        ->first();

      if (! $candidate) {
        return DocumentDuplicateCandidate::create([
          'document_id' => $documentId,
          'candidate_document_id' => $candidateDocumentId,
          'match_type' => $matchType,
          'match_reason' => $matchReason,
          'status' => DocumentDuplicateCandidate::STATUS_PENDING,
        ]);
      }

      $existingReason = $candidate->match_reason ?? [];

      $existingSignals = $existingReason['signals'] ?? [];
      $newSignals = $matchReason['signals'] ?? [];

      $mergedReason = array_merge(
        $existingReason,
        $matchReason,
        [
          'signals' => array_merge(
            $existingSignals,
            $newSignals
          ),
        ]
      );

      $mergedMatchType = $candidate->match_type === $matchType
        ? $matchType
        : self::MATCH_MULTIPLE;

      $candidate->update([
        'match_type' => $mergedMatchType,
        'match_reason' => $mergedReason,
      ]);

      return $candidate->fresh();
    });
  }

  /**
   * Normalize business identifiers without removing meaningful
   * punctuation.
   */
  private function normalizeIdentifier(string $value): string
  {
    $value = mb_strtoupper(trim($value));

    return preg_replace('/\s+/u', '', $value) ?? '';
  }
}
