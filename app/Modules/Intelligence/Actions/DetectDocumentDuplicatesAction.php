<?php

namespace App\Modules\Intelligence\Actions;

use App\Models\Document;
use App\Models\DocumentDuplicateCandidate;
use App\Models\DocumentFile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DetectDocumentDuplicatesAction
{
  /**
   * Detect exact and potential duplicate documents.
   *
   * Exact duplicate:
   * - Identical SHA-256 file hash.
   *
   * Potential duplicate:
   * - Same document type.
   * - Same normalized document number.
   * - Supplier names must not conflict when both are available.
   *
   * @return Collection<int, DocumentDuplicateCandidate>
   */
  public function execute(Document $document): Collection
  {
    $document->loadMissing([
      'file',
      'latestExtraction',
    ]);

    if (!$document->file) {
      throw new InvalidArgumentException(
        'Cannot detect duplicates because the document has no associated file.'
      );
    }

    $candidates = collect();

    $exactMatches = $this->findExactMatches($document);

    foreach ($exactMatches as $matchedDocument) {
      $candidate = $this->persistCandidate(
        $document,
        $matchedDocument,
        'exact_file_hash',
        [
          'match_method' => 'sha256',
          'matched_fields' => ['file.sha256_hash'],
          'description' => 'Both documents have identical SHA-256 file hashes.',
        ]
      );

      $candidates->push($candidate);
    }

    $potentialMatches = $this->findPotentialMatches($document);

    foreach ($potentialMatches as $matchedDocument) {
      // Exact matches have already been recorded.
      if ($exactMatches->contains('id', $matchedDocument->id)) {
        continue;
      }

      $candidate = $this->persistCandidate(
        $document,
        $matchedDocument,
        'document_number',
        [
          'match_method' => 'business_identifier',
          'matched_fields' => [
            'document_type',
            'document_number',
            'supplier_name',
          ],
          'current_document' => [
            'document_number' => $document->latestExtraction?->document_number,
            'supplier_name' => $document->latestExtraction?->supplier_name,
          ],
          'candidate_document' => [
            'document_number' => $matchedDocument->latestExtraction?->document_number,
            'supplier_name' => $matchedDocument->latestExtraction?->supplier_name,
          ],
          'description' => 'Documents share a document number and compatible supplier information. Manual verification is required.',
        ]
      );

      $candidates->push($candidate);
    }

    return $candidates;
  }

  /**
   * Find documents with identical file hashes.
   */
  private function findExactMatches(Document $document): Collection
  {
    return Document::query()
      ->whereKeyNot($document->id)
      ->whereHas('file', function ($query) use ($document) {
        $query->where(
          'sha256_hash',
          $document->file->sha256_hash
        );
      })
      ->with(['file', 'latestExtraction'])
      ->get();
  }

  /**
   * Find documents with matching business identifiers.
   */
  private function findPotentialMatches(Document $document): Collection
  {
    $currentExtraction = $document->latestExtraction;

    if (
      !$currentExtraction ||
      !$document->document_type_id ||
      !is_string($currentExtraction->document_number) ||
      trim($currentExtraction->document_number) === ''
    ) {
      return collect();
    }

    $documentNumber = $this->normalizeIdentifier(
      $currentExtraction->document_number
    );

    $supplierName = $this->normalizeIdentifier(
      $currentExtraction->supplier_name
    );

    if ($documentNumber === '') {
      return collect();
    }

    $possibleDocuments = Document::query()
      ->whereKeyNot($document->id)
      ->where('document_type_id', $document->document_type_id)
      ->whereHas('extractedData', function ($query) use ($documentNumber) {
        $query->whereNotNull('document_number');
      })
      ->with('latestExtraction')
      ->get();

    return $possibleDocuments
      ->filter(function (Document $candidate) use (
        $documentNumber,
        $supplierName
      ) {
        $candidateExtraction = $candidate->latestExtraction;

        if (!$candidateExtraction) {
          return false;
        }

        $candidateNumber = $this->normalizeIdentifier(
          $candidateExtraction->document_number
        );

        if ($candidateNumber !== $documentNumber) {
          return false;
        }

        $candidateSupplier = $this->normalizeIdentifier(
          $candidateExtraction->supplier_name
        );

        // If both supplier names exist, they must match.
        if (
          $supplierName !== '' &&
          $candidateSupplier !== '' &&
          $supplierName !== $candidateSupplier
        ) {
          return false;
        }

        return true;
      })
      ->values();
  }

  /**
   * Persist a candidate using a normalized document pair.
   *
   * Existing human review decisions are never overwritten.
   */
  private function persistCandidate(
    Document $document,
    Document $matchedDocument,
    string $matchType,
    array $matchReason
  ): DocumentDuplicateCandidate {
    $firstDocumentId = min(
      (int) $document->id,
      (int) $matchedDocument->id
    );

    $secondDocumentId = max(
      (int) $document->id,
      (int) $matchedDocument->id
    );

    return DB::transaction(function () use (
      $firstDocumentId,
      $secondDocumentId,
      $matchType,
      $matchReason
    ) {
      $candidate = DocumentDuplicateCandidate::query()
        ->where('document_id', $firstDocumentId)
        ->where('candidate_document_id', $secondDocumentId)
        ->lockForUpdate()
        ->first();

      if ($candidate) {
        if ($candidate->status === 'pending') {
          $candidate->update([
            'match_type' => $matchType,
            'match_reason' => $matchReason,
          ]);
        }

        return $candidate->refresh();
      }

      try {
        return DocumentDuplicateCandidate::query()->create([
          'document_id' => $firstDocumentId,
          'candidate_document_id' => $secondDocumentId,
          'match_type' => $matchType,
          'match_reason' => $matchReason,
          'status' => 'pending',
        ]);
      } catch (QueryException $exception) {
        // Handle a concurrent insert for the same document pair.
        $existingCandidate = DocumentDuplicateCandidate::query()
          ->where('document_id', $firstDocumentId)
          ->where('candidate_document_id', $secondDocumentId)
          ->first();

        if ($existingCandidate) {
          return $existingCandidate;
        }

        throw $exception;
      }
    }, 3);
  }

  /**
   * Normalize identifiers for comparison.
   */
  private function normalizeIdentifier(?string $value): string
  {
    if ($value === null) {
      return '';
    }

    $value = mb_strtolower(trim($value));

    // Normalize whitespace without removing meaningful identifier symbols.
    $value = preg_replace('/\s+/u', ' ', $value);

    return $value ?? '';
  }
}
