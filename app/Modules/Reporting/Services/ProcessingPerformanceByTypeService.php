<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentProcessingAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProcessingPerformanceByTypeService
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
         * Grouping uses the original document type,
         * not the AI classified document type.
         */
    $attemptsQuery = DocumentProcessingAttempt::query()
      ->whereBetween(
        'document_processing_attempts.created_at',
        [$startDate, $endDate]
      )
      ->whereHas('document')
      ->when(
        $documentTypeId,
        fn(Builder $query) => $query->whereHas(
          'document',
          fn(Builder $documentQuery) => $documentQuery->where(
            'document_type_id',
            $documentTypeId
          )
        )
      )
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
      })
      ->with([
        'document:id,document_type_id',
        'document.documentType:id,name',
      ]);

    $attempts = $attemptsQuery
      ->get([
        'id',
        'document_id',
        'status',
        'started_at',
        'completed_at',
      ]);

    $totalAttempts = $attempts->count();

    /*
         * Group attempts by the original document type.
         * Documents without a type are grouped as Unassigned.
         */
    $groupedAttempts = $attempts->groupBy(
      function (DocumentProcessingAttempt $attempt) {
        $typeId = $attempt->document?->document_type_id;

        return $typeId !== null
          ? 'type_' . $typeId
          : 'unassigned';
      }
    );

    $performanceByType = $groupedAttempts
      ->map(function (Collection $group) {
        $documentType = $group->first()->document?->documentType;

        $byStatus = $group
          ->countBy('status')
          ->sortKeys()
          ->map(fn($total) => (int) $total)
          ->all();

        $succeeded = (int) (
          $byStatus[DocumentProcessingAttempt::STATUS_SUCCEEDED] ?? 0
        );

        $failed = (int) (
          $byStatus[DocumentProcessingAttempt::STATUS_FAILED] ?? 0
        );

        $finishedAttempts = $succeeded + $failed;

        /*
                 * Calculate durations only for finished attempts
                 * with valid start and completion timestamps.
                 */
        $durations = $group
          ->filter(function (DocumentProcessingAttempt $attempt) {
            return in_array(
              $attempt->status,
              [
                DocumentProcessingAttempt::STATUS_SUCCEEDED,
                DocumentProcessingAttempt::STATUS_FAILED,
              ],
              true
            )
              && $attempt->started_at !== null
              && $attempt->completed_at !== null;
          })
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
          ->sort()
          ->values();

        $durationCount = $durations->count();

        $averageDuration = $durationCount > 0
          ? round($durations->avg(), 2)
          : null;

        $minimumDuration = $durationCount > 0
          ? $durations->first()
          : null;

        $maximumDuration = $durationCount > 0
          ? $durations->last()
          : null;

        $medianDuration = $this->calculateMedian(
          $durations
        );

        $p90Duration = $this->calculatePercentile(
          $durations,
          90
        );

        $totalDuration = $durationCount > 0
          ? $durations->sum()
          : 0;

        return [
          'document_type_id' => $documentType?->id,
          'document_type' => $documentType?->name ?? 'Unassigned',

          'total_attempts' => $group->count(),

          'by_status' => $byStatus,

          'finished_attempts' => $finishedAttempts,

          'succeeded' => $succeeded,

          'failed' => $failed,

          'success_rate' => $finishedAttempts > 0
            ? round(($succeeded / $finishedAttempts) * 100, 2)
            : 0.0,

          'failure_rate' => $finishedAttempts > 0
            ? round(($failed / $finishedAttempts) * 100, 2)
            : 0.0,

          'attempts_with_valid_duration' => $durationCount,

          'attempts_without_valid_duration' => max(
            0,
            $group->count() - $durationCount
          ),

          'average_duration_seconds' => $averageDuration,

          'minimum_duration_seconds' => $minimumDuration,

          'maximum_duration_seconds' => $maximumDuration,

          'median_duration_seconds' => $medianDuration,

          'p90_duration_seconds' => $p90Duration,

          'total_duration_seconds' => $totalDuration,
        ];
      })
      ->sortBy('document_type')
      ->values()
      ->all();

    return [
      'total_attempts' => $totalAttempts,

      'document_types_count' => count($performanceByType),

      'by_document_type' => $performanceByType,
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

    return (float) $durations->get(
      max(0, $rank - 1)
    );
  }
}
