<?php

namespace App\Modules\Reporting\Services;

use App\Models\DocumentApproval;
use App\Models\DocumentReview;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ApprovalStatisticsService
{
  /**
   * Generate approval, rejection, and review statistics.
   *
   * Decision metrics use decided_at.
   * Review metrics use submitted_at.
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

    /*
        |--------------------------------------------------------------------------
        | Approval & Rejection Decisions
        |--------------------------------------------------------------------------
        */

    $approvals = DocumentApproval::query()
      ->join(
        'document_reviews',
        'document_approvals.document_review_id',
        '=',
        'document_reviews.id'
      )
      ->join(
        'documents',
        'document_reviews.document_id',
        '=',
        'documents.id'
      )
      ->whereBetween(
        'document_approvals.decided_at',
        [$startDate, $endDate]
      )
      ->whereNull('documents.deleted_at')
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
      )
      ->when(
        $processingStatus,
        function (Builder $query) use (
          $processingStatus,
          $startDate,
          $endDate
        ) {
          $query->whereExists(function ($subQuery) use (
            $processingStatus,
            $startDate,
            $endDate
          ) {
            $subQuery
              ->selectRaw('1')
              ->from('document_processing_attempts as processing_attempts')
              ->whereColumn(
                'processing_attempts.document_id',
                'documents.id'
              )
              ->where(
                'processing_attempts.status',
                $processingStatus
              )
              ->whereBetween(
                'processing_attempts.created_at',
                [$startDate, $endDate]
              );
          });
        }
      );

    // Total recorded decisions.
    $totalDecisions = (clone $approvals)->count();

    // Decisions grouped by decision type.
    $decisionCounts = (clone $approvals)
      ->select('document_approvals.decision')
      ->selectRaw('COUNT(*) as total')
      ->groupBy('document_approvals.decision')
      ->pluck('total', 'decision')
      ->map(fn($value) => (int) $value)
      ->all();

    $approved = (int) (
      $decisionCounts[DocumentApproval::DECISION_APPROVED] ?? 0
    );

    $rejected = (int) (
      $decisionCounts[DocumentApproval::DECISION_REJECTED] ?? 0
    );

    // Only approved and rejected decisions form the denominator.
    $completedDecisions = $approved + $rejected;

    $approvalRate = $completedDecisions > 0
      ? round(
        ($approved / $completedDecisions) * 100,
        2
      )
      : 0.0;

    $rejectionRate = $completedDecisions > 0
      ? round(
        ($rejected / $completedDecisions) * 100,
        2
      )
      : 0.0;

    /*
        |--------------------------------------------------------------------------
        | Rejection Reasons
        |--------------------------------------------------------------------------
        */

    $rejectionReasons = (clone $approvals)
      ->where(
        'document_approvals.decision',
        DocumentApproval::DECISION_REJECTED
      )
      ->selectRaw("
                COALESCE(
                    NULLIF(TRIM(document_approvals.reason), ''),
                    'No reason recorded'
                ) as reason
            ")
      ->selectRaw('COUNT(*) as total')
      ->groupBy('reason')
      ->orderByDesc('total')
      ->get()
      ->map(fn($row) => [
        'label' => $row->reason,
        'total' => (int) $row->total,
      ])
      ->all();

    /*
        |--------------------------------------------------------------------------
        | Decisions by Reviewer
        |--------------------------------------------------------------------------
        */

    $reviewerRows = (clone $approvals)
      ->leftJoin(
        'users as reviewers',
        'document_approvals.reviewer_id',
        '=',
        'reviewers.id'
      )
      ->selectRaw("
                document_approvals.reviewer_id,
                COALESCE(
                    reviewers.name,
                    'Unknown reviewer'
                ) as reviewer,
                document_approvals.decision,
                COUNT(*) as total
            ")
      ->groupBy(
        'document_approvals.reviewer_id',
        'reviewers.name',
        'document_approvals.decision'
      )
      ->orderBy('reviewer')
      ->get();

    $reviewers = $reviewerRows->groupBy('reviewer');

    $duplicateReviewerNames = $reviewers
      ->filter(
        fn(Collection $rows) =>
        $rows->pluck('reviewer_id')->unique()->count() > 1
      )
      ->keys()
      ->all();

    $decisionsByReviewer = $reviewers
      ->mapWithKeys(function (
        Collection $rows,
        string $reviewer
      ) use ($duplicateReviewerNames) {
        $reviewerId = $rows->first()->reviewer_id;

        $label = in_array(
          $reviewer,
          $duplicateReviewerNames,
          true
        )
          ? "{$reviewer} (#{$reviewerId})"
          : $reviewer;

        return [
          $label => [
            'approved' => (int) $rows
              ->where(
                'decision',
                DocumentApproval::DECISION_APPROVED
              )
              ->sum('total'),

            'rejected' => (int) $rows
              ->where(
                'decision',
                DocumentApproval::DECISION_REJECTED
              )
              ->sum('total'),
          ],
        ];
      })
      ->all();

    /*
        |--------------------------------------------------------------------------
        | Review Submission Statistics
        |--------------------------------------------------------------------------
        */

    $reviews = DocumentReview::query()
      ->whereBetween(
        'document_reviews.submitted_at',
        [$startDate, $endDate]
      )
      ->whereHas('document', function (Builder $documentQuery) use (
        $documentTypeId,
        $documentStatus,
        $processingStatus,
        $startDate,
        $endDate
      ) {
        $documentQuery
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
          )
          ->when(
            $processingStatus,
            function (Builder $query) use (
              $processingStatus,
              $startDate,
              $endDate
            ) {
              $query->whereExists(function ($subQuery) use (
                $processingStatus,
                $startDate,
                $endDate
              ) {
                $subQuery
                  ->selectRaw('1')
                  ->from('document_processing_attempts as processing_attempts')
                  ->whereColumn(
                    'processing_attempts.document_id',
                    'documents.id'
                  )
                  ->where(
                    'processing_attempts.status',
                    $processingStatus
                  )
                  ->whereBetween(
                    'processing_attempts.created_at',
                    [$startDate, $endDate]
                  );
              });
            }
          );
      });

    $totalSubmitted = (clone $reviews)->count();

    // Review rounds grouped by status.
    $reviewsByStatus = (clone $reviews)
      ->select('document_reviews.status')
      ->selectRaw('COUNT(*) as total')
      ->groupBy('document_reviews.status')
      ->orderBy('document_reviews.status')
      ->pluck('total', 'status')
      ->map(fn($value) => (int) $value)
      ->all();

    /*
        |--------------------------------------------------------------------------
        | Review Turnaround Time
        |--------------------------------------------------------------------------
        */

    $turnaroundRows = (clone $reviews)
      ->whereNotNull('document_reviews.submitted_at')
      ->whereNotNull('document_reviews.completed_at')
      ->get([
        'document_reviews.submitted_at',
        'document_reviews.completed_at',
      ]);

    $turnaroundHours = $turnaroundRows
      ->map(function (DocumentReview $review) {
        $submittedAt = CarbonImmutable::parse(
          $review->submitted_at
        );

        $completedAt = CarbonImmutable::parse(
          $review->completed_at
        );

        $durationSeconds = $completedAt->getTimestamp()
          - $submittedAt->getTimestamp();

        // Ignore invalid negative durations.
        return $durationSeconds >= 0
          ? $durationSeconds / 3600
          : null;
      })
      ->filter(fn($duration) => $duration !== null);

    $averageTurnaround = $turnaroundHours->isNotEmpty()
      ? round($turnaroundHours->avg(), 2)
      : null;

    /*
        |--------------------------------------------------------------------------
        | Approval Decision Trend
        |--------------------------------------------------------------------------
        */

    $approvalTrend = (clone $approvals)
      ->selectRaw(
        'DATE(document_approvals.decided_at) as period'
      )
      ->selectRaw('COUNT(*) as total')
      ->groupByRaw(
        'DATE(document_approvals.decided_at)'
      )
      ->orderBy('period')
      ->get()
      ->map(fn($row) => [
        'period' => $row->period,
        'total' => (int) $row->total,
      ])
      ->all();

    /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

    return [
      'decisions' => [
        'total' => $totalDecisions,

        'approved' => $approved,

        'rejected' => $rejected,

        'approval_rate' => $approvalRate,

        'rejection_rate' => $rejectionRate,

        'by_reviewer' => $decisionsByReviewer,

        'trend' => $approvalTrend,

        'rejection_reasons' => $rejectionReasons,
      ],

      'reviews' => [
        'total_submitted' => $totalSubmitted,

        'by_status' => $reviewsByStatus,

        'pending' => (int) (
          $reviewsByStatus[DocumentReview::STATUS_PENDING] ?? 0
        ),

        'average_turnaround_hours' => $averageTurnaround,

        'completed_reviews_with_duration' => $turnaroundHours->count(),
      ],
    ];
  }
}
