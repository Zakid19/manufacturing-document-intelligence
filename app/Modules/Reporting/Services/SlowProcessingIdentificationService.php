<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentProcessingAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SlowProcessingIdentificationService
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

    $thresholdSeconds = max(
      1,
      min(
        86400,
        (int) ($filters['slow_threshold_seconds'] ?? 60)
      )
    );

    $limit = max(
      1,
      min(100, (int) ($filters['limit'] ?? 20))
    );

    $now = CarbonImmutable::now();

    /*
         * Only started attempts are eligible.
         *
         * Completed attempts:
         * - succeeded or failed
         * - completed_at must exist
         *
         * Running attempts:
         * - status must be running
         * - completed_at must be null
         */
    $attemptsQuery = DocumentProcessingAttempt::query()
      ->whereBetween(
        'document_processing_attempts.created_at',
        [$startDate, $endDate]
      )
      ->whereNotNull(
        'document_processing_attempts.started_at'
      )
      ->where(function (Builder $statusQuery) {
        $statusQuery
          ->where(function (Builder $completedQuery) {
            $completedQuery
              ->whereIn(
                'document_processing_attempts.status',
                [
                  DocumentProcessingAttempt::STATUS_SUCCEEDED,
                  DocumentProcessingAttempt::STATUS_FAILED,
                ]
              )
              ->whereNotNull(
                'document_processing_attempts.completed_at'
              );
          })
          ->orWhere(function (Builder $runningQuery) {
            $runningQuery
              ->where(
                'document_processing_attempts.status',
                DocumentProcessingAttempt::STATUS_RUNNING
              )
              ->whereNull(
                'document_processing_attempts.completed_at'
              );
          });
      })
      ->whereHas('document', function (Builder $documentQuery) use (
        $documentTypeId,
        $documentStatus
      ) {
        $documentQuery
          ->when(
            $documentTypeId,
            fn(Builder $query) => $query->where(
              'document_type_id',
              $documentTypeId
            )
          )
          ->when(
            $documentStatus,
            fn(Builder $query) => $query->where(
              'status',
              $documentStatus
            )
          );
      })
      ->when($processingStatus, function (Builder $query) use ($processingStatus) {
        $query->where(
          'document_processing_attempts.status',
          $processingStatus
        );
      });

    /*
         * Use database-specific expressions to calculate duration.
         * The current time is bound once per query for consistency.
         */
    $durationExpression = $this->getDurationExpression();

    $attemptsQuery->whereRaw(
      "{$durationExpression} > ?",
      [$now, $thresholdSeconds]
    );

    $totalSlowAttempts = (clone $attemptsQuery)->count();

    /*
         * Retrieve the slowest attempts first.
         * Eager loading avoids N+1 queries.
         */
    $slowAttempts = (clone $attemptsQuery)
      ->with([
        'document:id,document_code,document_type_id',
        'document.documentType:id,name',
        'document.file:id,document_id,original_filename',
      ])
      ->select([
        'document_processing_attempts.id',
        'document_processing_attempts.document_id',
        'document_processing_attempts.attempt_number',
        'document_processing_attempts.status',
        'document_processing_attempts.provider',
        'document_processing_attempts.model_name',
        'document_processing_attempts.started_at',
        'document_processing_attempts.completed_at',
        'document_processing_attempts.created_at',
      ])
      ->selectRaw(
        "{$durationExpression} as duration_seconds",
        [$now]
      )
      ->orderByDesc('duration_seconds')
      ->limit($limit)
      ->get();

    $completedSlowAttempts = $slowAttempts
      ->whereIn('status', [
        DocumentProcessingAttempt::STATUS_SUCCEEDED,
        DocumentProcessingAttempt::STATUS_FAILED,
      ])
      ->count();

    $runningSlowAttempts = $slowAttempts
      ->where(
        'status',
        DocumentProcessingAttempt::STATUS_RUNNING
      )
      ->count();

    $results = $slowAttempts
      ->map(function (DocumentProcessingAttempt $attempt) {
        $document = $attempt->document;

        return [
          'attempt_id' => $attempt->id,

          'document_id' => $attempt->document_id,

          'document_code' => $document?->document_code,

          'original_filename' => $document?->file?->original_filename,

          'document_type' => $document?->documentType?->name
            ?? 'Unassigned',

          'attempt_number' => $attempt->attempt_number,

          'status' => $attempt->status,

          'provider' => $attempt->provider,

          'model_name' => $attempt->model_name,

          'duration_seconds' => (int) $attempt->duration_seconds,

          'is_currently_running' => $attempt->status
            === DocumentProcessingAttempt::STATUS_RUNNING,

          'started_at' => $attempt->started_at?->toIso8601String(),

          'completed_at' => $attempt->completed_at?->toIso8601String(),

          'created_at' => $attempt->created_at?->toIso8601String(),
        ];
      })
      ->values()
      ->all();

    return [
      'threshold_seconds' => $thresholdSeconds,

      'total_slow_attempts' => $totalSlowAttempts,

      'completed_slow_attempts' => $completedSlowAttempts,

      'running_slow_attempts' => $runningSlowAttempts,

      'returned_attempts' => count($results),

      'result_limit' => $limit,

      'has_more_results' => $totalSlowAttempts > count($results),

      'slow_attempts' => $results,
    ];
  }

  /**
   * Return a database-specific duration expression.
   *
   * The expression uses one bound timestamp for running attempts.
   */
  private function getDurationExpression(): string
  {
    $driver = DB::connection()->getDriverName();

    if ($driver === 'mysql') {
      return 'TIMESTAMPDIFF(
                SECOND,
                document_processing_attempts.started_at,
                COALESCE(
                    document_processing_attempts.completed_at,
                    ?
                )
            )';
    }

    if ($driver === 'sqlite') {
      return 'CAST(
                (
                    julianday(
                        COALESCE(
                            document_processing_attempts.completed_at,
                            ?
                        )
                    )
                    -
                    julianday(
                        document_processing_attempts.started_at
                    )
                ) * 86400
                AS INTEGER
            )';
    }

    throw new RuntimeException(
      "Unsupported database driver for slow processing identification: {$driver}"
    );
  }
}
