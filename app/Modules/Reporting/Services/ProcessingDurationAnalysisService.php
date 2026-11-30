<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentProcessingAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProcessingDurationAnalysisService
{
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

    /*
         * Base query:
         * - Attempts created within the selected period.
         * - Exclude attempts belonging to deleted documents.
         * - Apply optional document type filter.
         * - Apply optional document and processing status filters.
         */
    $attemptsQuery = DocumentProcessingAttempt::query()
      ->whereBetween(
        'document_processing_attempts.created_at',
        [$startDate, $endDate]
      )
      ->whereHas('document')
      ->when($documentTypeId, function (Builder $query) use ($documentTypeId) {
        $query->where(function (Builder $typeQuery) use ($documentTypeId) {
          $typeQuery
            ->where(
              'document_processing_attempts.classified_document_type_id',
              $documentTypeId
            )
            ->orWhereHas('document', function (Builder $documentQuery) use ($documentTypeId) {
              $documentQuery->where(
                'document_type_id',
                $documentTypeId
              );
            });
        });
      })
      ->when($documentStatus, function (Builder $query) use ($documentStatus) {
        $query->whereHas('document', function (Builder $documentQuery) use ($documentStatus) {
          $documentQuery->where('status', $documentStatus);
        });
      })
      ->when($processingStatus, function (Builder $query) use ($processingStatus) {
        $query->where(
          'document_processing_attempts.status',
          $processingStatus
        );
      });

    $totalAttempts = (clone $attemptsQuery)->count();

    /*
         * Only completed attempts with valid timestamps
         * are included in duration calculations.
         */
    $completedAttempts = (clone $attemptsQuery)
      ->whereIn('document_processing_attempts.status', [
        DocumentProcessingAttempt::STATUS_SUCCEEDED,
        DocumentProcessingAttempt::STATUS_FAILED,
      ])
      ->whereNotNull('document_processing_attempts.started_at')
      ->whereNotNull('document_processing_attempts.completed_at')
      ->get([
        'document_processing_attempts.id',
        'document_processing_attempts.started_at',
        'document_processing_attempts.completed_at',
      ]);

    /*
         * Calculate elapsed duration in seconds.
         * Negative durations are excluded.
         */
    $durations = $completedAttempts
      ->map(function (DocumentProcessingAttempt $attempt) {
        $startedAt = CarbonImmutable::parse(
          $attempt->started_at
        );

        $completedAt = CarbonImmutable::parse(
          $attempt->completed_at
        );

        $duration = $completedAt->getTimestamp()
          - $startedAt->getTimestamp();

        return $duration >= 0 ? $duration : null;
      })
      ->filter(fn($duration) => $duration !== null)
      ->values();

    $sortedDurations = $durations
      ->sort()
      ->values();

    $durationCount = $sortedDurations->count();

    $averageDuration = $durationCount > 0
      ? round($sortedDurations->avg(), 2)
      : null;

    $minimumDuration = $durationCount > 0
      ? $sortedDurations->first()
      : null;

    $maximumDuration = $durationCount > 0
      ? $sortedDurations->last()
      : null;

    $medianDuration = $this->calculateMedian(
      $sortedDurations
    );

    $p90Duration = $this->calculatePercentile(
      $sortedDurations,
      90
    );

    $totalDuration = $durationCount > 0
      ? $sortedDurations->sum()
      : 0;

    return [
      'total_attempts' => $totalAttempts,

      'completed_attempts' => $durationCount,

      'attempts_without_valid_duration' => max(
        0,
        $totalAttempts - $durationCount
      ),

      'average_duration_seconds' => $averageDuration,

      'minimum_duration_seconds' => $minimumDuration,

      'maximum_duration_seconds' => $maximumDuration,

      'median_duration_seconds' => $medianDuration,

      'p90_duration_seconds' => $p90Duration,

      'total_duration_seconds' => $totalDuration,
    ];
  }

  /**
   * Calculate median from an already sorted collection.
   */
  private function calculateMedian(Collection $durations): ?float
  {
    $count = $durations->count();

    if ($count === 0) {
      return null;
    }

    $middleIndex = intdiv($count, 2);

    if ($count % 2 !== 0) {
      return (float) $durations->get($middleIndex);
    }

    $lowerValue = $durations->get($middleIndex - 1);
    $upperValue = $durations->get($middleIndex);

    return round(
      ($lowerValue + $upperValue) / 2,
      2
    );
  }

  /**
   * Calculate percentile using the nearest-rank method.
   */
  private function calculatePercentile(
    Collection $durations,
    int $percentile
  ): ?float {
    $count = $durations->count();

    if ($count === 0) {
      return null;
    }

    $percentile = max(1, min(100, $percentile));

    $rank = (int) ceil(
      ($percentile / 100) * $count
    );

    $index = max(0, $rank - 1);

    return (float) $durations->get($index);
  }
}
