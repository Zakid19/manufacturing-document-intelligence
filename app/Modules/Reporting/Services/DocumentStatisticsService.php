<?php

namespace App\Modules\Reporting\Services;

use App\Models\Document;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DocumentStatisticsService
{
  /**
   * Generate document-level statistics for the selected period.
   *
   * Metrics:
   * - Total documents
   * - Documents grouped by status
   * - Documents grouped by document type
   * - Document creation trend
   *
   * Soft-deleted documents are excluded automatically
   * through the Document model's SoftDeletes global scope.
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

    $documentsQuery = Document::query()
      ->whereBetween('documents.created_at', [
        $startDate,
        $endDate,
      ])
      ->when(
        $documentTypeId,
        fn(Builder $query) => $query->where(
          'documents.document_type_id',
          $documentTypeId
        )
      )
      ->when(
        $documentStatus,
        fn(Builder $query) => $query->where(
          'documents.status',
          $documentStatus
        )
      );

    // Total documents.
    $total = (clone $documentsQuery)->count();

    // Documents grouped by status.
    $byStatus = (clone $documentsQuery)
      ->select('documents.status')
      ->selectRaw('COUNT(*) as total')
      ->groupBy('documents.status')
      ->orderBy('documents.status')
      ->get()
      ->mapWithKeys(fn($row) => [
        $row->status => (int) $row->total,
      ])
      ->all();

    // Documents grouped by document type.
    // Documents without a type are grouped as "Unassigned".
    $byType = (clone $documentsQuery)
      ->leftJoin(
        'document_types',
        'documents.document_type_id',
        '=',
        'document_types.id'
      )
      ->selectRaw(
        "COALESCE(document_types.name, 'Unassigned') as label"
      )
      ->selectRaw('COUNT(documents.id) as total')
      ->groupBy(
        'document_types.id',
        'document_types.name'
      )
      ->orderByDesc('total')
      ->get()
      ->map(fn($row) => [
        'label' => $row->label,
        'total' => (int) $row->total,
      ])
      ->all();

    // Documents grouped by the selected trend granularity.
    $granularity = $filters['granularity'] ?? 'daily';

    if (! in_array($granularity, ['daily', 'weekly', 'monthly'], true)) {
      $granularity = 'daily';
    }

    $periodExpression = $this->getTrendPeriodExpression($granularity);

    $trend = (clone $documentsQuery)
      ->selectRaw("{$periodExpression} as period")
      ->selectRaw('COUNT(documents.id) as total')
      ->groupByRaw($periodExpression)
      ->orderByRaw("{$periodExpression} ASC")
      ->get()
      ->map(fn($row) => [
        'period' => (string) $row->period,
        'total' => (int) $row->total,
      ])
      ->all();

    return [
      'total' => $total,
      'by_status' => $byStatus,
      'by_type' => $byType,
      'trend' => $trend,
    ];
  }

  /**
   * Return a database-specific date grouping expression.
   * Weekly periods start on Monday.
   */
  private function getTrendPeriodExpression(string $granularity): string
  {
    $driver = DB::connection()->getDriverName();

    if ($driver === 'mysql') {
      return match ($granularity) {
        'daily' => 'DATE(documents.created_at)',
        'weekly' => 'DATE_SUB(
                    DATE(documents.created_at),
                    INTERVAL WEEKDAY(documents.created_at) DAY
                )',
        'monthly' => "DATE_FORMAT(documents.created_at, '%Y-%m-01')",
        default => 'DATE(documents.created_at)',
      };
    }

    if ($driver === 'sqlite') {
      return match ($granularity) {
        'daily' => 'DATE(documents.created_at)',
        'weekly' => "DATE(
                    documents.created_at,
                    '-' ||
                    ((CAST(STRFTIME('%w', documents.created_at) AS INTEGER) + 6) % 7) ||
                    ' days'
                )",
        'monthly' => "STRFTIME('%Y-%m-01', documents.created_at)",
        default => 'DATE(documents.created_at)',
      };
    }

    throw new \RuntimeException(
      "Unsupported database driver for document trends: {$driver}"
    );
  }
}
