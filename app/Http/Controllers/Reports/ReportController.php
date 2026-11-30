<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentType;
use App\Modules\Reporting\Services\ApprovalStatisticsService;
use App\Modules\Reporting\Services\ClassificationStatisticsService;
use App\Modules\Reporting\Services\CsvExportService;
use App\Modules\Reporting\Services\ProcessingPerformanceService;
use App\Modules\Reporting\Services\ProcessingStatisticsService;
use App\Modules\Reporting\Services\ReportingStatisticsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportingStatisticsService $reportingStatistics,
        private readonly ProcessingStatisticsService $processingStatistics,
        private readonly ClassificationStatisticsService $classificationStatistics,
        private readonly ApprovalStatisticsService $approvalStatistics,
        private readonly ProcessingPerformanceService $processingPerformance,
        private readonly CsvExportService $csvExport,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request, true);

        return view('reports.index', [
            'filters' => $filters,

            'documentTypes' => DocumentType::query()
                ->orderBy('name')
                ->get(['id', 'name']),

            'documentStatuses' => $this->documentStatuses(),

            'processingStatuses' => $this->processingStatuses(),

            'statistics' => $this->reportingStatistics->generate($filters),

            'performance' => $this->processingPerformance->generate($filters),
        ]);
    }

    public function approvals(Request $request): View
    {
        $filters = $this->validatedFilters($request, true);

        return view('reports.approvals', [
            'filters' => $filters,

            'documentTypes' => DocumentType::query()
                ->orderBy('name')
                ->get(['id', 'name']),

            'documentStatuses' => $this->documentStatuses(),

            'processingStatuses' => $this->processingStatuses(),

            'statistics' => $this->approvalStatistics->generate($filters),
        ]);
    }

    /**
     * Export report statistics to a streamed CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        abort_unless(
            $request->user()?->can('reports.export'),
            403
        );

        $validated = $request->validate([
            'report' => [
                'required',
                Rule::in([
                    'processing',
                    'classification',
                    'performance',
                    'approvals',
                ]),
            ],
        ]);

        $filters = $this->validatedFilters($request, true);

        return match ($validated['report']) {
            'processing' => $this->exportProcessingStatistics($filters),

            'classification' => $this->exportClassificationStatistics($filters),

            'performance' => $this->exportProcessingPerformance($filters),

            'approvals' => $this->exportApprovalStatistics($filters),
        };
    }

    /**
     * Export processing statistics to CSV.
     */
    private function exportProcessingStatistics(
        array $filters
    ): StreamedResponse {
        $statistics = $this->processingStatistics->generate($filters);

        $rows = [
            ['Summary', '', 'Total Processing Attempts', $statistics['total_attempts']],
            ['Summary', '', 'Successful Attempts', $statistics['successful_attempts']],
            ['Summary', '', 'Failed Attempts', $statistics['failed_attempts']],
            ['Summary', '', 'Completed Attempts', $statistics['completed_attempts']],
            ['Summary', '', 'Success Rate (%)', $statistics['success_rate']],
            ['Summary', '', 'Failure Rate (%)', $statistics['failure_rate']],
            ['Summary', '', 'Retry Attempts', $statistics['retry_attempts']],
            [
                'Summary',
                '',
                'Average Duration (Seconds)',
                $statistics['average_duration_seconds'],
            ],
            [
                'Summary',
                '',
                'Attempts With Duration',
                $statistics['attempts_with_duration'],
            ],
            [
                'Summary',
                '',
                'Trend Granularity',
                $statistics['trend_granularity'],
            ],
        ];

        foreach ($statistics['by_status'] as $status => $total) {
            $rows[] = [
                'Status Distribution',
                '',
                $status,
                $total,
            ];
        }

        foreach ($statistics['processing_trends'] as $trend) {
            $rows[] = [
                'Processing Trend',
                $trend['period'],
                'Status: ' . $trend['status'],
                $trend['total'],
            ];
        }

        array_splice($rows, 0, 0, $this->exportFilterRows($filters));

        $filename = sprintf(
            'processing-statistics-%s-to-%s.csv',
            $filters['start_date'],
            $filters['end_date']
        );

        return $this->csvExport->stream(
            $filename,
            ['Section', 'Group', 'Metric', 'Value'],
            $rows
        );
    }

    /**
     * Export classification statistics to CSV.
     */
    private function exportClassificationStatistics(
        array $filters
    ): StreamedResponse {
        $statistics = $this->classificationStatistics->generate($filters);

        $rows = [
            [
                'Summary',
                '',
                'Total Documents',
                $statistics['total_documents'],
            ],
            [
                'Summary',
                '',
                'Documents Classified',
                $statistics['documents_classified'],
            ],
            [
                'Summary',
                '',
                'Average Confidence (%)',
                $statistics['average_confidence'],
            ],
            [
                'Summary',
                '',
                'Documents With Confidence',
                $statistics['documents_with_confidence'],
            ],
        ];

        foreach ($statistics['outcomes'] as $outcome => $total) {
            $rows[] = [
                'Classification Outcomes',
                $outcome,
                'Documents',
                $total,
            ];
        }

        foreach ($statistics['by_type'] as $type) {
            $rows[] = [
                'Classification By Type',
                $type['label'],
                'Classified Documents',
                $type['total'],
            ];
        }

        array_splice($rows, 0, 0, $this->exportFilterRows($filters));

        $filename = sprintf(
            'classification-statistics-%s-to-%s.csv',
            $filters['start_date'],
            $filters['end_date']
        );

        return $this->csvExport->stream(
            $filename,
            ['Section', 'Group', 'Metric', 'Value'],
            $rows
        );
    }

    /**
     * Export processing performance statistics to CSV.
     */
    private function exportProcessingPerformance(
        array $filters
    ): StreamedResponse {
        $performance = $this->processingPerformance->generate($filters);

        $rows = [];

        /*
         * Overall duration analysis.
         */
        $duration = $performance['duration'];

        $durationMetrics = [
            'Total Attempts' => $duration['total_attempts'],
            'Completed Attempts With Valid Duration' => $duration['completed_attempts'],
            'Attempts Without Valid Duration' => $duration['attempts_without_valid_duration'],
            'Average Duration (Seconds)' => $duration['average_duration_seconds'],
            'Minimum Duration (Seconds)' => $duration['minimum_duration_seconds'],
            'Maximum Duration (Seconds)' => $duration['maximum_duration_seconds'],
            'Median Duration (Seconds)' => $duration['median_duration_seconds'],
            'P90 Duration (Seconds)' => $duration['p90_duration_seconds'],
            'Total Duration (Seconds)' => $duration['total_duration_seconds'],
        ];

        foreach ($durationMetrics as $metric => $value) {
            $rows[] = [
                'Duration Analysis',
                '',
                $metric,
                $value,
            ];
        }

        /*
         * Performance grouped by original document type.
         */
        $byDocumentType = $performance['by_document_type'];

        $rows[] = [
            'Performance By Document Type',
            '',
            'Total Attempts',
            $byDocumentType['total_attempts'],
        ];

        $rows[] = [
            'Performance By Document Type',
            '',
            'Document Types Count',
            $byDocumentType['document_types_count'],
        ];

        foreach ($byDocumentType['by_document_type'] as $type) {
            $typeName = $type['document_type'];

            $typeMetrics = [
                'Total Attempts' => $type['total_attempts'],
                'Finished Attempts' => $type['finished_attempts'],
                'Succeeded Attempts' => $type['succeeded'],
                'Failed Attempts' => $type['failed'],
                'Success Rate (%)' => $type['success_rate'],
                'Failure Rate (%)' => $type['failure_rate'],
                'Attempts With Valid Duration' => $type['attempts_with_valid_duration'],
                'Attempts Without Valid Duration' => $type['attempts_without_valid_duration'],
                'Average Duration (Seconds)' => $type['average_duration_seconds'],
                'Minimum Duration (Seconds)' => $type['minimum_duration_seconds'],
                'Maximum Duration (Seconds)' => $type['maximum_duration_seconds'],
                'Median Duration (Seconds)' => $type['median_duration_seconds'],
                'P90 Duration (Seconds)' => $type['p90_duration_seconds'],
                'Total Duration (Seconds)' => $type['total_duration_seconds'],
            ];

            foreach ($typeMetrics as $metric => $value) {
                $rows[] = [
                    'Performance By Document Type',
                    $typeName,
                    $metric,
                    $value,
                ];
            }

            foreach ($type['by_status'] as $status => $total) {
                $rows[] = [
                    'Performance Status Distribution',
                    $typeName,
                    $status,
                    $total,
                ];
            }
        }

        /*
         * Processing performance trends.
         */
        $trends = $performance['trends'];

        $rows[] = [
            'Performance Trends',
            '',
            'Granularity',
            $trends['granularity'],
        ];

        $rows[] = [
            'Performance Trends',
            '',
            'Total Periods',
            $trends['total_periods'],
        ];

        $rows[] = [
            'Performance Trends',
            '',
            'Total Attempts',
            $trends['total_attempts'],
        ];

        foreach ($trends['trends'] as $trend) {
            $period = $trend['period'];

            $trendMetrics = [
                'Total Attempts' => $trend['total_attempts'],
                'Succeeded Attempts' => $trend['succeeded'],
                'Failed Attempts' => $trend['failed'],
                'Queued Attempts' => $trend['queued'],
                'Running Attempts' => $trend['running'],
                'Completed Attempts' => $trend['completed_attempts'],
                'Attempts With Valid Duration' => $trend['attempts_with_valid_duration'],
                'Attempts Without Valid Duration' => $trend['attempts_without_valid_duration'],
                'Average Duration (Seconds)' => $trend['average_duration_seconds'],
                'Minimum Duration (Seconds)' => $trend['minimum_duration_seconds'],
                'Maximum Duration (Seconds)' => $trend['maximum_duration_seconds'],
                'Median Duration (Seconds)' => $trend['median_duration_seconds'],
                'P90 Duration (Seconds)' => $trend['p90_duration_seconds'],
                'Total Duration (Seconds)' => $trend['total_duration_seconds'],
            ];

            foreach ($trendMetrics as $metric => $value) {
                $rows[] = [
                    'Performance Trend',
                    $period,
                    $metric,
                    $value,
                ];
            }
        }

        /*
         * Slow processing summary and individual attempts.
         */
        $slowProcessing = $performance['slow_processing'];

        $slowMetrics = [
            'Threshold (Seconds)' => $slowProcessing['threshold_seconds'],
            'Total Slow Attempts' => $slowProcessing['total_slow_attempts'],
            'Completed Slow Attempts' => $slowProcessing['completed_slow_attempts'],
            'Running Slow Attempts' => $slowProcessing['running_slow_attempts'],
            'Returned Attempts' => $slowProcessing['returned_attempts'],
            'Result Limit' => $slowProcessing['result_limit'],
            'Has More Results' => $slowProcessing['has_more_results'],
        ];

        foreach ($slowMetrics as $metric => $value) {
            $rows[] = [
                'Slow Processing Summary',
                '',
                $metric,
                $value,
            ];
        }

        foreach ($slowProcessing['slow_attempts'] as $attempt) {
            $group = $attempt['document_code']
                ?: 'Attempt #' . $attempt['attempt_id'];

            $attemptMetrics = [
                'Attempt ID' => $attempt['attempt_id'],
                'Document ID' => $attempt['document_id'],
                'Original Filename' => $attempt['original_filename'],
                'Document Type' => $attempt['document_type'],
                'Attempt Number' => $attempt['attempt_number'],
                'Status' => $attempt['status'],
                'Provider' => $attempt['provider'],
                'Model Name' => $attempt['model_name'],
                'Duration (Seconds)' => $attempt['duration_seconds'],
                'Currently Running' => $attempt['is_currently_running'],
                'Started At' => $attempt['started_at'],
                'Completed At' => $attempt['completed_at'],
                'Created At' => $attempt['created_at'],
            ];

            foreach ($attemptMetrics as $metric => $value) {
                $rows[] = [
                    'Slow Processing Attempt',
                    $group,
                    $metric,
                    $value,
                ];
            }
        }

        array_splice($rows, 0, 0, $this->exportFilterRows($filters));

        $filename = sprintf(
            'processing-performance-%s-to-%s.csv',
            $filters['start_date'],
            $filters['end_date']
        );

        return $this->csvExport->stream(
            $filename,
            ['Section', 'Group', 'Metric', 'Value'],
            $rows
        );
    }

    /**
     * Export approval statistics to CSV.
     */
    private function exportApprovalStatistics(
        array $filters
    ): StreamedResponse {
        $statistics = $this->approvalStatistics->generate($filters);

        $decisions = $statistics['decisions'];
        $reviews = $statistics['reviews'];

        $rows = [
            [
                'Report Filters',
                '',
                'Start Date',
                $filters['start_date'],
            ],
            [
                'Report Filters',
                '',
                'End Date',
                $filters['end_date'],
            ],
            [
                'Report Filters',
                '',
                'Document Type ID',
                $filters['document_type_id'],
            ],
            [
                'Report Filters',
                '',
                'Document Status',
                $filters['document_status'],
            ],
            [
                'Report Filters',
                '',
                'Processing Status',
                $filters['processing_status'],
            ],
            [
                'Approval Decision Summary',
                '',
                'Total Decisions',
                $decisions['total'],
            ],
            [
                'Approval Decision Summary',
                '',
                'Approved Decisions',
                $decisions['approved'],
            ],
            [
                'Approval Decision Summary',
                '',
                'Rejected Decisions',
                $decisions['rejected'],
            ],
            [
                'Approval Decision Summary',
                '',
                'Approval Rate (%)',
                $decisions['approval_rate'],
            ],
            [
                'Approval Decision Summary',
                '',
                'Rejection Rate (%)',
                $decisions['rejection_rate'],
            ],
        ];

        /*
         * Decisions grouped by reviewer.
         */
        foreach ($decisions['by_reviewer'] as $reviewer => $reviewerStatistics) {
            $approved = $reviewerStatistics['approved'];
            $rejected = $reviewerStatistics['rejected'];

            $rows[] = [
                'Decisions By Reviewer',
                $reviewer,
                'Approved Decisions',
                $approved,
            ];

            $rows[] = [
                'Decisions By Reviewer',
                $reviewer,
                'Rejected Decisions',
                $rejected,
            ];

            $rows[] = [
                'Decisions By Reviewer',
                $reviewer,
                'Total Decisions',
                $approved + $rejected,
            ];
        }

        /*
         * Approval decision trend.
         */
        foreach ($decisions['trend'] as $trend) {
            $rows[] = [
                'Approval Decision Trend',
                $trend['period'],
                'Total Decisions',
                $trend['total'],
            ];
        }

        /*
         * Rejection reasons.
         */
        foreach ($decisions['rejection_reasons'] as $reason) {
            $rows[] = [
                'Rejection Reasons',
                $reason['label'],
                'Rejected Decisions',
                $reason['total'],
            ];
        }

        /*
         * Review submission summary.
         */
        $reviewMetrics = [
            'Total Submitted Reviews' => $reviews['total_submitted'],
            'Pending Reviews' => $reviews['pending'],
            'Average Turnaround (Hours)' => $reviews['average_turnaround_hours'],
            'Completed Reviews With Duration' => $reviews['completed_reviews_with_duration'],
        ];

        foreach ($reviewMetrics as $metric => $value) {
            $rows[] = [
                'Review Submission Summary',
                '',
                $metric,
                $value,
            ];
        }

        /*
         * Review submissions grouped by review status.
         */
        foreach ($reviews['by_status'] as $status => $total) {
            $rows[] = [
                'Review Status Distribution',
                $status,
                'Submitted Reviews',
                $total,
            ];
        }

        $filename = sprintf(
            'approvals-report-%s-to-%s.csv',
            $filters['start_date'],
            $filters['end_date']
        );

        return $this->csvExport->stream(
            $filename,
            ['Section', 'Group', 'Metric', 'Value'],
            $rows
        );
    }

    /**
     * Include the effective filters in exported report files.
     *
     * This makes downloaded CSV files self-describing and records the
     * exact filter context used to generate the statistics.
     */
    private function exportFilterRows(array $filters): array
    {
        return [
            ['Report Filters', '', 'Start Date', $filters['start_date']],
            ['Report Filters', '', 'End Date', $filters['end_date']],
            ['Report Filters', '', 'Document Type ID', $filters['document_type_id']],
            ['Report Filters', '', 'Document Status', $filters['document_status']],
            ['Report Filters', '', 'Processing Status', $filters['processing_status']],
            ['Report Filters', '', 'Trend Granularity', $filters['granularity']],
            [
                'Report Filters',
                '',
                'Slow Threshold (Seconds)',
                $filters['slow_threshold_seconds'],
            ],
            ['Report Filters', '', 'Slow Result Limit', $filters['limit']],
        ];
    }

    private function documentStatuses(): array
    {
        return [
            Document::STATUS_UPLOADED,
            Document::STATUS_PROCESSING,
            Document::STATUS_EXTRACTED,
            Document::STATUS_NEEDS_CORRECTION,
            Document::STATUS_READY_FOR_REVIEW,
            Document::STATUS_PENDING_REVIEW,
            Document::STATUS_APPROVED,
            Document::STATUS_REJECTED,
            Document::STATUS_PROCESSING_FAILED,
        ];
    }

    private function processingStatuses(): array
    {
        return [
            DocumentProcessingAttempt::STATUS_QUEUED,
            DocumentProcessingAttempt::STATUS_RUNNING,
            DocumentProcessingAttempt::STATUS_SUCCEEDED,
            DocumentProcessingAttempt::STATUS_FAILED,
        ];
    }

    private function validatedFilters(
        Request $request,
        bool $includeStatusFilters = false
    ): array {
        $rules = [
            'start_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'document_type_id' => [
                'nullable',
                'integer',
                'exists:document_types,id',
            ],

            'granularity' => [
                'nullable',
                'in:daily,weekly,monthly',
            ],

            'slow_threshold_seconds' => [
                'nullable',
                'integer',
                'min:1',
                'max:86400',
            ],

            'limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];

        if ($includeStatusFilters) {
            $rules['document_status'] = [
                'nullable',
                Rule::in($this->documentStatuses()),
            ];

            $rules['processing_status'] = [
                'nullable',
                Rule::in($this->processingStatuses()),
            ];
        }

        $validated = $request->validate($rules);

        if (
            isset($validated['start_date'], $validated['end_date'])
            && $validated['end_date'] < $validated['start_date']
        ) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        $end = isset($validated['end_date'])
            ? CarbonImmutable::parse($validated['end_date'])
            : CarbonImmutable::today();

        $start = isset($validated['start_date'])
            ? CarbonImmutable::parse($validated['start_date'])
            : $end->subDays(29);

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        return [
            'start_date' => $start->toDateString(),

            'end_date' => $end->toDateString(),

            'document_type_id' => isset($validated['document_type_id'])
                ? (int) $validated['document_type_id']
                : null,

            'document_status' => $includeStatusFilters
                ? ($validated['document_status'] ?? null)
                : null,

            'processing_status' => $includeStatusFilters
                ? ($validated['processing_status'] ?? null)
                : null,

            'granularity' => $validated['granularity'] ?? 'daily',

            'slow_threshold_seconds' => isset($validated['slow_threshold_seconds'])
                ? (int) $validated['slow_threshold_seconds']
                : 60,

            'limit' => isset($validated['limit'])
                ? (int) $validated['limit']
                : 20,
        ];
    }
}
