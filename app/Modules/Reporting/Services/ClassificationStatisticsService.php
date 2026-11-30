<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentProcessingAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClassificationStatisticsService
{
  /**
   * Generate classification statistics for the selected period.
   *
   * Classification statistics are document-level.
   * Only the latest attempt per document within the selected
   * period is included to prevent retry duplication.
   */
  public function generate(array $filters): array
  {
    $startDate = CarbonImmutable::parse(
      $filters['start_date']
    )->startOfDay();

    $endDate = CarbonImmutable::parse(
      $filters['end_date']
    )->endOfDay();

    $documentTypeId = $filters['document_type_id'] ?? null;
    $documentStatus = $filters['document_status'] ?? null;
    $processingStatus = $filters['processing_status'] ?? null;

    // Find the latest attempt number for each document
    // within the selected period.
    $latestAttemptNumbers = DB::table('document_processing_attempts')
      ->selectRaw(
        'document_id, MAX(attempt_number) as latest_attempt_number'
      )
      ->whereBetween('created_at', [
        $startDate,
        $endDate,
      ])
      ->groupBy('document_id');

    // Retrieve only the latest attempt for each document.
    $latestAttempts = DocumentProcessingAttempt::query()
      ->joinSub(
        $latestAttemptNumbers,
        'latest_attempts',
        function ($join) {
          $join->on(
            'document_processing_attempts.document_id',
            '=',
            'latest_attempts.document_id'
          )->on(
            'document_processing_attempts.attempt_number',
            '=',
            'latest_attempts.latest_attempt_number'
          );
        }
      )
      ->whereHas('document')
      ->when(
        $documentTypeId,
        function (Builder $query) use ($documentTypeId) {
          $query->where(function (Builder $typeQuery) use ($documentTypeId) {
            $typeQuery->where(
              'document_processing_attempts.classified_document_type_id',
              $documentTypeId
            )->orWhereHas(
              'document',
              fn(Builder $documentQuery) => $documentQuery->where(
                'document_type_id',
                $documentTypeId
              )
            );
          });
        }
      )
      ->when(
        $documentStatus,
        fn(Builder $query) => $query->whereHas(
          'document',
          fn(Builder $documentQuery) => $documentQuery->where(
            'status',
            $documentStatus
          )
        )
      )
      ->when(
        $processingStatus,
        fn(Builder $query) => $query->where(
          'document_processing_attempts.status',
          $processingStatus
        )
      )
      ->with('classifiedDocumentType:id,name,code')
      ->select([
        'document_processing_attempts.id',
        'document_processing_attempts.document_id',
        'document_processing_attempts.classified_document_type_id',
        'document_processing_attempts.classification_confidence',
        'document_processing_attempts.classification_result',
      ])
      ->get();

    // Classification outcome distribution.
    $outcomes = $latestAttempts
      ->groupBy(
        fn(DocumentProcessingAttempt $attempt) =>
        data_get(
          $attempt->classification_result,
          'status',
          'unclassified'
        )
      )
      ->map(fn(Collection $group) => $group->count())
      ->sortKeys()
      ->all();

    // Successfully classified documents grouped by type.
    $byType = $latestAttempts
      ->filter(
        fn(DocumentProcessingAttempt $attempt) =>
        data_get(
          $attempt->classification_result,
          'status'
        ) === 'classified'
          && $attempt->classified_document_type_id !== null
      )
      ->groupBy(
        fn(DocumentProcessingAttempt $attempt) =>
        $attempt->classifiedDocumentType?->name ?? 'Unknown type'
      )
      ->map(fn(Collection $group) => $group->count())
      ->sortDesc()
      ->map(fn($total, $label) => [
        'label' => $label,
        'total' => $total,
      ])
      ->values()
      ->all();

    // Calculate average confidence using available values.
    $confidenceValues = $latestAttempts
      ->pluck('classification_confidence')
      ->filter(fn($value) => $value !== null)
      ->map(fn($value) => (float) $value);

    $classifiedDocuments = (int) (
      $outcomes['classified'] ?? 0
    );

    return [
      'total_documents' => $latestAttempts->count(),

      'documents_classified' => $classifiedDocuments,

      'outcomes' => $outcomes,

      'by_type' => $byType,

      'average_confidence' => $confidenceValues->isNotEmpty()
        ? round($confidenceValues->avg() * 100, 2)
        : null,

      'documents_with_confidence' => $confidenceValues->count(),
    ];
  }
}
