<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentProcessingAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProcessingPerformanceTrendService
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

    $granularity = $filters['granularity'] ?? 'daily';

    if (! in_array($granularity, ['daily', 'weekly', 'monthly'], true)) {
      $granularity = 'daily';
    }

    /*
         * Base query follows the same filtering rules
         * as the other processing statistics services.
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

    $periodExpression = $this->getPeriodExpression(
      'document_processing_attempts.created_at',
      $granularity
    );

    /*
         * Aggregate attempt counts by period and status.
         */
    $statusRows = (clone $attemptsQuery)
      ->selectRaw("{$periodExpression} as period")
      ->select('document_processing_attempts.status')
      ->selectRaw('COUNT(*) as total')
      ->groupByRaw($periodExpression)
      ->groupBy('document_processing_attempts.status')
      ->orderByRaw("{$periodExpression} ASC")
      ->orderBy('document_processing_attempts.status')
      ->get();

    $trends = [];

    foreach ($statusRows as $row) {
      $period = (string) $row->period;

      if (! isset($trends[$period])) {
        $trends[$period] = [
          'period' => $period,
          'total_attempts' => 0,
          'by_status' => [],
        ];
      }

      $total = (int) $row->total;

      $trends[$period]['total_attempts'] += $total;

      $trends[$period]['by_status'][$row->status] = $total;
    }

    /*
         * Fetch completed attempts with complete timestamps.
         * Duration calculation is performed in PHP for
         * consistent behavior across supported database drivers.
         */
    $durationRows = (clone $attemptsQuery)
      ->whereIn('document_processing_attempts.status', [
        DocumentProcessingAttempt::STATUS_SUCCEEDED,
        DocumentProcessingAttempt::STATUS_FAILED,
      ])
      ->whereNotNull('document_processing_attempts.started_at')
      ->whereNotNull('document_processing_attempts.completed_at')
      ->get([
        'document_processing_attempts.created_at',
        'document_processing_attempts.started_at',
        'document_processing_attempts.completed_at',
      ]);

    $durationsByPeriod = [];

    foreach ($durationRows as $attempt) {
      $startedAt = CarbonImmutable::parse($attempt->started_at);
      $completedAt = CarbonImmutable::parse($attempt->completed_at);

      $duration = $completedAt->getTimestamp()
        - $startedAt->getTimestamp();

      if ($duration < 0) {
        continue;
      }

      $period = $this->getPeriodKey(
        CarbonImmutable::parse($attempt->created_at),
        $granularity
      );

      $durationsByPeriod[$period][] = $duration;

      /*
             * Ensure the period exists even if it was not
             * returned by the status aggregation.
             */
      if (! isset($trends[$period])) {
        $trends[$period] = [
          'period' => $period,
          'total_attempts' => 0,
          'by_status' => [],
        ];
      }
    }

    /*
         * Combine status and duration metrics.
         */
    foreach ($trends as $period => &$trend) {
      $statusCounts = $trend['by_status'];

      $succeeded = (int) (
        $statusCounts[DocumentProcessingAttempt::STATUS_SUCCEEDED] ?? 0
      );

      $failed = (int) (
        $statusCounts[DocumentProcessingAttempt::STATUS_FAILED] ?? 0
      );

      $queued = (int) (
        $statusCounts[DocumentProcessingAttempt::STATUS_QUEUED] ?? 0
      );

      $running = (int) (
        $statusCounts[DocumentProcessingAttempt::STATUS_RUNNING] ?? 0
      );

      $durations = collect(
        $durationsByPeriod[$period] ?? []
      )->sort()->values();

      $durationCount = $durations->count();

      $trend['succeeded'] = $succeeded;
      $trend['failed'] = $failed;
      $trend['queued'] = $queued;
      $trend['running'] = $running;

      $trend['completed_attempts'] = $succeeded + $failed;

      $trend['attempts_with_valid_duration'] = $durationCount;

      $trend['attempts_without_valid_duration'] = max(
        0,
        $trend['completed_attempts'] - $durationCount
      );

      $trend['average_duration_seconds'] = $durationCount > 0
        ? round($durations->avg(), 2)
        : null;

      $trend['minimum_duration_seconds'] = $durationCount > 0
        ? $durations->first()
        : null;

      $trend['maximum_duration_seconds'] = $durationCount > 0
        ? $durations->last()
        : null;

      $trend['median_duration_seconds'] = $this->calculateMedian(
        $durations
      );

      $trend['p90_duration_seconds'] = $this->calculatePercentile(
        $durations,
        90
      );

      $trend['total_duration_seconds'] = $durations->sum();

      unset($trend['by_status']);
    }

    unset($trend);

    ksort($trends);

    $trendResults = array_values($trends);

    return [
      'granularity' => $granularity,

      'total_periods' => count($trendResults),

      'total_attempts' => array_sum(
        array_column($trendResults, 'total_attempts')
      ),

      'trends' => $trendResults,
    ];
  }

  /**
   * Return a safe, database-driver-aware period expression.
   */
  private function getPeriodExpression(
    string $column,
    string $granularity
  ): string {
    $driver = DB::connection()->getDriverName();

    if ($driver === 'mysql') {
      return match ($granularity) {
        'daily' => "DATE({$column})",

        'weekly' => "DATE_SUB(
                    DATE({$column}),
                    INTERVAL WEEKDAY({$column}) DAY
                )",

        'monthly' => "DATE_FORMAT({$column}, '%Y-%m-01')",

        default => "DATE({$column})",
      };
    }

    if ($driver === 'sqlite') {
      return match ($granularity) {
        'daily' => "DATE({$column})",

        'weekly' => "DATE(
                    {$column},
                    '-' ||
                    ((CAST(STRFTIME('%w', {$column}) AS INTEGER) + 6) % 7) ||
                    ' days'
                )",

        'monthly' => "STRFTIME('%Y-%m-01', {$column})",

        default => "DATE({$column})",
      };
    }

    throw new \RuntimeException(
      "Unsupported database driver for processing performance trends: {$driver}"
    );
  }

  /**
   * Convert a timestamp into its corresponding period key.
   */
  private function getPeriodKey(
    CarbonImmutable $date,
    string $granularity
  ): string {
    return match ($granularity) {
      'weekly' => $date
        ->startOfWeek(CarbonImmutable::MONDAY)
        ->toDateString(),

      'monthly' => $date
        ->startOfMonth()
        ->toDateString(),

      default => $date->toDateString(),
    };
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

    return round(
      (
        $durations->get($middleIndex - 1)
        + $durations->get($middleIndex)
      ) / 2,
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
