<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentProcessingAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProcessingStatisticsService
{
  /**
   * Generate processing statistics for the selected period.
   *
   * Processing statistics are attempt-level metrics.
   * A document with multiple attempts is counted multiple times.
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

    $attemptsQuery = DocumentProcessingAttempt::query()
      ->whereBetween('document_processing_attempts.created_at', [
        $startDate,
        $endDate,
      ])
      ->whereHas('document')
      ->when(
        $documentTypeId,
        function (Builder $query) use ($documentTypeId) {
          $query->where(function (Builder $typeQuery) use ($documentTypeId) {
            $typeQuery
              ->where(
                'document_processing_attempts.classified_document_type_id',
                $documentTypeId
              )
              ->orWhereHas(
                'document',
                fn(Builder $documentQuery) => $documentQuery
                  ->where('document_type_id', $documentTypeId)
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
      );

    // Total processing attempts.
    $totalAttempts = (clone $attemptsQuery)->count();

    // Processing attempts grouped by status.
    $byStatus = (clone $attemptsQuery)
      ->select('document_processing_attempts.status')
      ->selectRaw('COUNT(*) as total')
      ->groupBy('document_processing_attempts.status')
      ->orderBy('document_processing_attempts.status')
      ->get()
      ->mapWithKeys(fn($row) => [
        $row->status => (int) $row->total,
      ])
      ->all();

    $successfulAttempts = (int) ($byStatus['succeeded'] ?? 0);
    $failedAttempts = (int) ($byStatus['failed'] ?? 0);

    // Only completed attempts are included in the rate denominator.
    $completedAttemptsCount = $successfulAttempts + $failedAttempts;

    $successRate = $completedAttemptsCount > 0
      ? round(($successfulAttempts / $completedAttemptsCount) * 100, 2)
      : 0;

    $failureRate = $completedAttemptsCount > 0
      ? round(($failedAttempts / $completedAttemptsCount) * 100, 2)
      : 0;

    // Retry attempts are attempts after the first attempt.
    $retryAttemptsQuery = (clone $attemptsQuery)
      ->where('document_processing_attempts.attempt_number', '>', 1);

    $retryAttempts = (clone $retryAttemptsQuery)->count();

    // Retry success rate uses completed retry attempts only.
    $completedRetryAttempts = (clone $retryAttemptsQuery)
      ->whereIn('document_processing_attempts.status', ['succeeded', 'failed']);

    $successfulRetryAttempts = (clone $completedRetryAttempts)
      ->where('document_processing_attempts.status', 'succeeded')
      ->count();

    $completedRetryAttemptsCount = (clone $completedRetryAttempts)->count();

    $retrySuccessRate = $completedRetryAttemptsCount > 0
      ? round(
        ($successfulRetryAttempts / $completedRetryAttemptsCount) * 100,
        2
      )
      : 0;

    // Count unique documents where a retry succeeded after an earlier
    // failed attempt in the selected reporting period.
    $retryRecoveredDocuments = (clone $attemptsQuery)
      ->where('document_processing_attempts.attempt_number', '>', 1)
      ->where('document_processing_attempts.status', 'succeeded')
      ->whereExists(function ($query) use ($startDate, $endDate) {
        $query->selectRaw('1')
          ->from('document_processing_attempts as previous_attempts')
          ->whereColumn(
            'previous_attempts.document_id',
            'document_processing_attempts.document_id'
          )
          ->whereColumn(
            'previous_attempts.attempt_number',
            '<',
            'document_processing_attempts.attempt_number'
          )
          ->where('previous_attempts.status', 'failed')
          ->whereBetween('previous_attempts.created_at', [
            $startDate,
            $endDate,
          ]);
      })
      ->distinct('document_processing_attempts.document_id')
      ->count('document_processing_attempts.document_id');

    // Retrieve attempts with valid start and completion timestamps.
    $completedAttempts = (clone $attemptsQuery)
      ->whereNotNull('document_processing_attempts.started_at')
      ->whereNotNull('document_processing_attempts.completed_at')
      ->get([
        'document_processing_attempts.id',
        'document_processing_attempts.started_at',
        'document_processing_attempts.completed_at',
      ]);

    // Calculate processing duration in seconds.
    $durations = $completedAttempts
      ->map(function (DocumentProcessingAttempt $attempt) {
        $startedAt = CarbonImmutable::parse($attempt->started_at);
        $completedAt = CarbonImmutable::parse($attempt->completed_at);

        $duration = $startedAt->diffInSeconds($completedAt, false);

        // Ignore invalid negative durations.
        return $duration >= 0 ? $duration : null;
      })
      ->filter(fn($duration) => $duration !== null);

    $averageDuration = $durations->isNotEmpty()
      ? round($durations->avg(), 2)
      : null;

    // Determine trend granularity.
    $granularity = $filters['granularity'] ?? 'daily';

    if (! in_array($granularity, ['daily', 'weekly', 'monthly'], true)) {
      $granularity = 'daily';
    }

    $periodExpression = $this->getTrendPeriodExpression($granularity);

    // Retrieve processing attempts grouped by period and status.
    $processingTrends = (clone $attemptsQuery)
      ->selectRaw("{$periodExpression} as period")
      ->select('document_processing_attempts.status')
      ->selectRaw('COUNT(*) as total')
      ->groupByRaw($periodExpression)
      ->groupBy('document_processing_attempts.status')
      ->orderByRaw("{$periodExpression} ASC")
      ->orderBy('document_processing_attempts.status')
      ->get()
      ->map(fn($row) => [
        'period' => (string) $row->period,
        'status' => $row->status,
        'total' => (int) $row->total,
      ])
      ->all();

    // Aggregate all statuses into a single total per period for the
    // processing attempts trend chart.
    $processingTrend = collect($processingTrends)
      ->groupBy('period')
      ->map(fn($rows, $period) => [
        'period' => $period,
        'total' => (int) $rows->sum('total'),
      ])
      ->values()
      ->all();

    return [
      'total_attempts' => $totalAttempts,

      // Existing keys retained for CSV export and other consumers.
      'by_status' => $byStatus,
      'successful_attempts' => $successfulAttempts,
      'failed_attempts' => $failedAttempts,
      'completed_attempts' => $completedAttemptsCount,
      'processing_trends' => $processingTrends,

      // Keys consumed by the Reports overview Blade view.
      'succeeded' => $successfulAttempts,
      'failed' => $failedAttempts,
      'trend' => $processingTrend,
      'trend_by_status' => $processingTrends,

      'success_rate' => $successRate,
      'failure_rate' => $failureRate,
      'retry_attempts' => $retryAttempts,
      'retry_success_rate' => $retrySuccessRate,
      'retry_recovered_documents' => $retryRecoveredDocuments,
      'average_duration_seconds' => $averageDuration,
      'attempts_with_duration' => $durations->count(),
      'trend_granularity' => $granularity,
    ];
  }

  /**
   * Get database-specific SQL expression for trend grouping.
   *
   * Weekly periods start on Monday.
   */
  private function getTrendPeriodExpression(string $granularity): string
  {
    $driver = DB::connection()->getDriverName();

    if ($driver === 'mysql') {
      return match ($granularity) {
        'daily' => 'DATE(document_processing_attempts.created_at)',
        'weekly' => 'DATE_SUB(
                    DATE(document_processing_attempts.created_at),
                    INTERVAL WEEKDAY(document_processing_attempts.created_at) DAY
                )',
        'monthly' => "DATE_FORMAT(document_processing_attempts.created_at, '%Y-%m-01')",
        default => 'DATE(document_processing_attempts.created_at)',
      };
    }

    if ($driver === 'sqlite') {
      return match ($granularity) {
        'daily' => 'DATE(document_processing_attempts.created_at)',
        'weekly' => "DATE(
                    document_processing_attempts.created_at,
                    '-' ||
                    ((CAST(STRFTIME('%w', document_processing_attempts.created_at) AS INTEGER) + 6) % 7) ||
                    ' days'
                )",
        'monthly' => "STRFTIME('%Y-%m-01', document_processing_attempts.created_at)",
        default => 'DATE(document_processing_attempts.created_at)',
      };
    }

    throw new \RuntimeException(
      "Unsupported database driver for processing trends: {$driver}"
    );
  }
}
