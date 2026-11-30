<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Processing & Classification Statistics
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Operational document, classification, and processing performance metrics.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('reports.approvals', request()->query()) }}"
                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                >
                    View approval statistics →
                </a>

                @can('reports.export')
                    <a
                        href="{{ route('reports.export', array_merge(request()->query(), ['report' => 'processing'])) }}"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                    >
                        Export processing CSV
                    </a>

                    <a
                        href="{{ route('reports.export', array_merge(request()->query(), ['report' => 'classification'])) }}"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                    >
                        Export classification CSV
                    </a>

                    <a
                        href="{{ route('reports.export', array_merge(request()->query(), ['report' => 'performance'])) }}"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                    >
                        Export performance CSV
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">

            {{-- REPORT FILTERS --}}
            <form
                method="GET"
                action="{{ route('reports.index') }}"
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
            >
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <label class="block text-sm font-medium text-gray-700">
                        Start date
                        <input
                            type="date"
                            name="start_date"
                            value="{{ $filters['start_date'] }}"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        End date
                        <input
                            type="date"
                            name="end_date"
                            value="{{ $filters['end_date'] }}"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        Document type
                        <select
                            name="document_type_id"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All document types</option>

                            @foreach ($documentTypes as $type)
                                <option
                                    value="{{ $type->id }}"
                                    @selected($filters['document_type_id'] === $type->id)
                                >
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        Document status
                        <select
                            name="document_status"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All document statuses</option>

                            @foreach ($documentStatuses as $status)
                                <option
                                    value="{{ $status }}"
                                    @selected(($filters['document_status'] ?? '') === $status)
                                >
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        Processing status
                        <select
                            name="processing_status"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All processing statuses</option>

                            @foreach ($processingStatuses as $status)
                                <option
                                    value="{{ $status }}"
                                    @selected(($filters['processing_status'] ?? '') === $status)
                                >
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        Trend grouping
                        <select
                            name="granularity"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="daily" @selected($filters['granularity'] === 'daily')>
                                Daily
                            </option>
                            <option value="weekly" @selected($filters['granularity'] === 'weekly')>
                                Weekly
                            </option>
                            <option value="monthly" @selected($filters['granularity'] === 'monthly')>
                                Monthly
                            </option>
                        </select>
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        Slow threshold (seconds)
                        <input
                            type="number"
                            name="slow_threshold_seconds"
                            min="1"
                            max="86400"
                            value="{{ $filters['slow_threshold_seconds'] }}"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </label>

                    <label class="block text-sm font-medium text-gray-700">
                        Slow result limit
                        <input
                            type="number"
                            name="limit"
                            min="1"
                            max="100"
                            value="{{ $filters['limit'] }}"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </label>

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="inline-flex flex-1 justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            Apply
                        </button>

                        <a
                            href="{{ route('reports.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    </div>
                </div>

                @if ($errors->any())
                    <p class="mt-3 text-sm text-red-600">
                        {{ $errors->first() }}
                    </p>
                @endif
            </form>

            {{-- DOCUMENT, CLASSIFICATION, AND PROCESSING OVERVIEW --}}
            <section class="space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">
                        Processing & Classification Overview
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Summary of document-level and processing-attempt activity.
                    </p>
                </div>

                @php
                    $cards = [
                        [
                            'Documents',
                            $statistics['documents']['total'],
                            'Unique documents created in period',
                        ],
                        [
                            'Processing attempts',
                            $statistics['processing']['total_attempts'],
                            'Each recorded processing attempt',
                        ],
                        [
                            'Successful attempts',
                            $statistics['processing']['succeeded'],
                            'Completed successfully',
                        ],
                        [
                            'Failed attempts',
                            $statistics['processing']['failed'],
                            'Ended in failure',
                        ],
                        [
                            'Classified documents',
                            $statistics['classification']['documents_classified'],
                            'Latest attempt per document',
                        ],
                        [
                            'Retry attempts',
                            $statistics['processing']['retry_attempts'],
                            'Attempt number greater than one',
                        ],
                        [
                            'Retry success rate',
                            number_format($statistics['processing']['retry_success_rate'], 2).'%',
                            'Successful completed retry attempts',
                        ],
                        [
                            'Average processing duration',
                            $statistics['processing']['average_duration_seconds'] !== null
                                ? number_format($statistics['processing']['average_duration_seconds'], 2).' s'
                                : '—',
                            'Attempts with complete timestamps',
                        ],
                        [
                            'Average confidence',
                            $statistics['classification']['average_confidence'] !== null
                                ? number_format($statistics['classification']['average_confidence'], 2).'%'
                                : '—',
                            'Latest classification confidence',
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($cards as [$label, $value, $description])
                        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <p class="text-sm font-medium text-gray-500">
                                {{ $label }}
                            </p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">
                                {{ is_numeric($value) ? number_format($value) : $value }}
                            </p>
                            <p class="mt-2 text-xs text-gray-500">
                                {{ $description }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- EXISTING STATISTICS CHARTS --}}
            <section class="space-y-4">
                <h3 class="text-lg font-semibold text-gray-800">
                    Document & Processing Statistics
                </h3>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Document volume trend
                        </h4>
                        <p class="mt-1 text-sm text-gray-500">
                            Unique documents by creation date.
                        </p>

                        <div class="mt-4 h-72">
                            @if (count($statistics['documents']['trend']))
                                <canvas id="documentsTrendChart" aria-label="Document volume trend chart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No document trend data for this period.
                                </p>
                            @endif
                        </div>
                    </article>

                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Processing attempts trend
                        </h4>
                        <p class="mt-1 text-sm text-gray-500">
                            Recorded attempts by creation date, including retries.
                        </p>

                        <div class="mt-4 h-72">
                            @if (count($statistics['processing']['trend']))
                                <canvas id="attemptsTrendChart" aria-label="Processing attempts trend chart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No processing trend data for this period.
                                </p>
                            @endif
                        </div>
                    </article>

                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Processing status trend
                        </h4>
                        <p class="mt-1 text-sm text-gray-500">
                            Attempt status counts grouped {{ $filters['granularity'] }}.
                        </p>

                        <div class="mt-4 h-72">
                            @if (count($statistics['processing']['trend_by_status']))
                                <canvas id="attemptsStatusTrendChart" aria-label="Processing status trend chart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No processing status trend data for this period.
                                </p>
                            @endif
                        </div>
                    </article>

                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Classification outcomes
                        </h4>
                        <p class="mt-1 text-sm text-gray-500">
                            Latest recorded classification outcome per document.
                        </p>

                        <div class="mt-4 h-72">
                            @if (count($statistics['classification']['outcomes']))
                                <canvas id="classificationChart" aria-label="Classification outcomes chart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No classification data for this period.
                                </p>
                            @endif
                        </div>
                    </article>

                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-2">
                        <h4 class="font-semibold text-gray-800">
                            Processing success and failure
                        </h4>
                        <p class="mt-1 text-sm text-gray-500">
                            Rates use completed attempts only. Queued and running attempts are excluded.
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-4">
                            <div class="rounded-lg bg-emerald-50 p-4">
                                <p class="text-xs font-medium text-emerald-700">
                                    Success rate
                                </p>
                                <p class="mt-1 text-2xl font-bold text-emerald-800">
                                    {{ number_format($statistics['processing']['success_rate'], 2) }}%
                                </p>
                            </div>

                            <div class="rounded-lg bg-rose-50 p-4">
                                <p class="text-xs font-medium text-rose-700">
                                    Failure rate
                                </p>
                                <p class="mt-1 text-2xl font-bold text-rose-800">
                                    {{ number_format($statistics['processing']['failure_rate'], 2) }}%
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 h-52">
                            @if (count($statistics['processing']['by_status']))
                                <canvas id="processingStatusChart" aria-label="Processing status chart"></canvas>
                            @else
                                <p class="py-12 text-center text-sm text-gray-500">
                                    No processing status data for this period.
                                </p>
                            @endif
                        </div>

                        <p class="mt-2 text-xs text-gray-500">
                            Retry attempts that eventually succeeded:
                            {{ number_format($statistics['processing']['retry_recovered_documents']) }}.
                        </p>
                    </article>
                </div>
            </section>

            {{-- PROCESSING PERFORMANCE OVERVIEW --}}
            <section class="space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">
                        Processing Performance
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Duration analysis for completed processing attempts with valid timestamps.
                    </p>
                </div>

                @php
                    $duration = $performance['duration'];

                    $durationCards = [
                        [
                            'Average duration',
                            $duration['average_duration_seconds'],
                        ],
                        [
                            'Minimum duration',
                            $duration['minimum_duration_seconds'],
                        ],
                        [
                            'Maximum duration',
                            $duration['maximum_duration_seconds'],
                        ],
                        [
                            'Median duration',
                            $duration['median_duration_seconds'],
                        ],
                        [
                            'P90 duration',
                            $duration['p90_duration_seconds'],
                        ],
                        [
                            'Total duration',
                            $duration['total_duration_seconds'],
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Total attempts
                        </p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ number_format($duration['total_attempts']) }}
                        </p>
                        <p class="mt-2 text-xs text-gray-500">
                            All attempts in the selected period.
                        </p>
                    </article>

                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Attempts with valid duration
                        </p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ number_format($duration['completed_attempts']) }}
                        </p>
                        <p class="mt-2 text-xs text-gray-500">
                            Completed attempts with valid timestamps.
                        </p>
                    </article>

                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Attempts without valid duration
                        </p>
                        <p class="mt-2 text-3xl font-bold text-gray-900">
                            {{ number_format($duration['attempts_without_valid_duration']) }}
                        </p>
                        <p class="mt-2 text-xs text-gray-500">
                            Attempts excluded from duration analysis.
                        </p>
                    </article>

                    @foreach ($durationCards as [$label, $value])
                        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <p class="text-sm font-medium text-gray-500">
                                {{ $label }}
                            </p>
                            <p class="mt-2 text-3xl font-bold text-gray-900">
                                {{ $value !== null ? number_format($value, 2).' s' : '—' }}
                            </p>
                            <p class="mt-2 text-xs text-gray-500">
                                {{ $label === 'Total duration' ? 'Combined duration of valid attempts.' : 'Measured in seconds.' }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- PERFORMANCE TRENDS --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div>
                    <h3 class="font-semibold text-gray-800">
                        Processing Performance Trends
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Average and P90 processing duration by {{ $performance['trends']['granularity'] }} period.
                    </p>
                </div>

                <div class="mt-5 h-80">
                    @if (count($performance['trends']['trends']))
                        <canvas id="performanceTrendChart" aria-label="Processing performance trend chart"></canvas>
                    @else
                        <p class="py-24 text-center text-sm text-gray-500">
                            No processing performance trend data for this period.
                        </p>
                    @endif
                </div>

                <p class="mt-3 text-xs text-gray-500">
                    Periods without processing activity are not included in the trend results.
                    Duration is measured from processing start to completion.
                </p>
            </section>

            {{-- PERFORMANCE BY DOCUMENT TYPE --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div>
                    <h3 class="font-semibold text-gray-800">
                        Processing Performance by Document Type
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Comparison uses the original document type assigned to each document.
                    </p>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                <th class="py-3 pr-4">Document type</th>
                                <th class="px-3 py-3 text-right">Attempts</th>
                                <th class="px-3 py-3 text-right">Valid durations</th>
                                <th class="px-3 py-3 text-right">Success rate</th>
                                <th class="px-3 py-3 text-right">Failure rate</th>
                                <th class="px-3 py-3 text-right">Average</th>
                                <th class="px-3 py-3 text-right">Median</th>
                                <th class="px-3 py-3 text-right">P90</th>
                                <th class="px-3 py-3 text-right">Min</th>
                                <th class="px-3 py-3 text-right">Max</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            @forelse ($performance['by_document_type']['by_document_type'] as $row)
                                <tr>
                                    <td class="py-3 pr-4 font-medium text-gray-800">
                                        {{ $row['document_type'] }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ number_format($row['total_attempts']) }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ number_format($row['attempts_with_valid_duration']) }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-emerald-700">
                                        {{ number_format($row['success_rate'], 2) }}%
                                    </td>

                                    <td class="px-3 py-3 text-right text-rose-700">
                                        {{ number_format($row['failure_rate'], 2) }}%
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ $row['average_duration_seconds'] !== null
                                            ? number_format($row['average_duration_seconds'], 2).' s'
                                            : '—' }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ $row['median_duration_seconds'] !== null
                                            ? number_format($row['median_duration_seconds'], 2).' s'
                                            : '—' }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ $row['p90_duration_seconds'] !== null
                                            ? number_format($row['p90_duration_seconds'], 2).' s'
                                            : '—' }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ $row['minimum_duration_seconds'] !== null
                                            ? number_format($row['minimum_duration_seconds'], 2).' s'
                                            : '—' }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        {{ $row['maximum_duration_seconds'] !== null
                                            ? number_format($row['maximum_duration_seconds'], 2).' s'
                                            : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="py-8 text-center text-gray-500">
                                        No document type performance data for this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- SLOW PROCESSING IDENTIFICATION --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-800">
                            Slow Processing Identification
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Attempts exceeding the configured duration threshold.
                        </p>
                    </div>

                    <div class="rounded-lg bg-amber-50 px-4 py-3">
                        <p class="text-xs font-medium text-amber-700">
                            Slow threshold
                        </p>
                        <p class="mt-1 text-xl font-bold text-amber-800">
                            {{ number_format($performance['slow_processing']['threshold_seconds']) }} seconds
                        </p>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Total slow attempts</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">
                            {{ number_format($performance['slow_processing']['total_slow_attempts']) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Completed slow attempts</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">
                            {{ number_format($performance['slow_processing']['completed_slow_attempts']) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-gray-50 p-4">
                        <p class="text-sm text-gray-500">Running slow attempts</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">
                            {{ number_format($performance['slow_processing']['running_slow_attempts']) }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                <th class="py-3 pr-4">Document</th>
                                <th class="px-3 py-3">Document type</th>
                                <th class="px-3 py-3 text-right">Attempt</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Duration</th>
                                <th class="px-3 py-3">Provider / Model</th>
                                <th class="px-3 py-3">Started at</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            @forelse ($performance['slow_processing']['slow_attempts'] as $attempt)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-gray-800">
                                            {{ $attempt['document_code'] ?? 'Unknown document' }}
                                        </p>
                                        <p class="mt-1 max-w-xs truncate text-xs text-gray-500">
                                            {{ $attempt['original_filename'] ?? 'No filename available' }}
                                        </p>
                                    </td>

                                    <td class="px-3 py-3 text-gray-700">
                                        {{ $attempt['document_type'] }}
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700">
                                        #{{ $attempt['attempt_number'] }}
                                    </td>

                                    <td class="px-3 py-3">
                                        @if ($attempt['is_currently_running'])
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">
                                                Running
                                            </span>
                                        @elseif ($attempt['status'] === 'failed')
                                            <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-medium text-rose-800">
                                                Failed
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                                {{ ucfirst($attempt['status']) }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3 text-right font-semibold text-gray-800">
                                        {{ number_format($attempt['duration_seconds']) }} s
                                    </td>

                                    <td class="px-3 py-3 text-gray-700">
                                        <p>{{ $attempt['provider'] ?? 'Unknown' }}</p>
                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $attempt['model_name'] ?? 'Unknown model' }}
                                        </p>
                                    </td>

                                    <td class="px-3 py-3 whitespace-nowrap text-gray-700">
                                        {{ $attempt['started_at'] ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-gray-500">
                                        No slow processing attempts found for this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($performance['slow_processing']['has_more_results'])
                    <p class="mt-4 text-sm text-amber-700">
                        Showing {{ number_format($performance['slow_processing']['returned_attempts']) }}
                        of {{ number_format($performance['slow_processing']['total_slow_attempts']) }}
                        slow attempts. Increase the result limit to display more.
                    </p>
                @endif

                <p class="mt-3 text-xs text-gray-500">
                    Running attempts use the current time as their effective completion time.
                    Queued attempts are excluded because processing has not started.
                </p>
            </section>

            {{-- EXISTING DETAIL TABLES --}}
            <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-800">
                        Documents by type
                    </h3>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                    <th class="py-2">Document type</th>
                                    <th class="py-2 text-right">Documents</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse ($statistics['documents']['by_type'] as $row)
                                    <tr>
                                        <td class="py-3 text-gray-700">
                                            {{ $row['label'] }}
                                        </td>
                                        <td class="py-3 text-right font-semibold text-gray-900">
                                            {{ number_format($row['total']) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="py-6 text-center text-gray-500">
                                            No document data for this period.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-gray-800">
                        Processing attempts by status
                    </h3>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                    <th class="py-2">Status</th>
                                    <th class="py-2 text-right">Attempts</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse ($statistics['processing']['by_status'] as $status => $total)
                                    <tr>
                                        <td class="py-3 capitalize text-gray-700">
                                            {{ str_replace('_', ' ', $status) }}
                                        </td>
                                        <td class="py-3 text-right font-semibold text-gray-900">
                                            {{ number_format($total) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="py-6 text-center text-gray-500">
                                            No processing attempts for this period.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-2">
                    <h3 class="font-semibold text-gray-800">
                        Classification by document type
                    </h3>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                    <th class="py-2">Classified type</th>
                                    <th class="py-2 text-right">Documents</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse ($statistics['classification']['by_type'] as $row)
                                    <tr>
                                        <td class="py-3 text-gray-700">
                                            {{ $row['label'] }}
                                        </td>
                                        <td class="py-3 text-right font-semibold text-gray-900">
                                            {{ number_format($row['total']) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="py-6 text-center text-gray-500">
                                            No classified documents for this period.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>

            {{-- REPORT NOTES --}}
            <div class="space-y-1 text-xs text-gray-500">
                <p>
                    Reporting period: {{ $filters['start_date'] }} to {{ $filters['end_date'] }}.
                    Trend grouping: {{ $filters['granularity'] }}.
                </p>
                <p>
                    Document totals count unique documents. Processing totals count individual attempts.
                    Classification distribution uses the latest attempt per document.
                </p>
                <p>
                    Processing duration measures elapsed time between started_at and completed_at.
                    P90 uses the nearest-rank percentile method.
                </p>
                <p>
                    Classification confidence is a model-reported score, not a calibrated probability of correctness.
                </p>
                <p>
                    Document status filtering uses the document's current status.
                    Processing status filtering uses each processing attempt's status.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>

<script>
    window.addEventListener('load', () => {
        if (typeof Chart === 'undefined') {
            return;
        }

        const documentsTrend = @json($statistics['documents']['trend']);
        const attemptsTrend = @json($statistics['processing']['trend']);
        const classification = @json($statistics['classification']['outcomes']);
        const status = @json($statistics['processing']['by_status']);
        const statusTrend = @json($statistics['processing']['trend_by_status']);

        const performanceTrends = @json($performance['trends']['trends']);

        const lineOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false,
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                    },
                },
            },
        };

        const makeLine = (id, rows, label) => {
            const element = document.getElementById(id);

            if (!element) {
                return;
            }

            new Chart(element, {
                type: 'line',
                data: {
                    labels: rows.map(row => row.period),
                    datasets: [{
                        label,
                        data: rows.map(row => row.total),
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79,70,229,.12)',
                        fill: true,
                        tension: 0.25,
                    }],
                },
                options: lineOptions,
            });
        };

        makeLine('documentsTrendChart', documentsTrend, 'Documents');
        makeLine('attemptsTrendChart', attemptsTrend, 'Attempts');

        const trendLabels = [
            ...new Set(statusTrend.map(row => row.period)),
        ];

        const statuses = [
            ...new Set(statusTrend.map(row => row.status)),
        ];

        const palette = [
            '#4f46e5',
            '#0d9488',
            '#d97706',
            '#dc2626',
        ];

        const statusTrendElement = document.getElementById(
            'attemptsStatusTrendChart'
        );

        if (statusTrendElement) {
            new Chart(statusTrendElement, {
                type: 'line',
                data: {
                    labels: trendLabels,
                    datasets: statuses.map((name, index) => ({
                        label: name.replaceAll('_', ' '),
                        data: trendLabels.map(period =>
                            statusTrend.find(row =>
                                row.period === period && row.status === name
                            )?.total ?? 0
                        ),
                        borderColor: palette[index % palette.length],
                        tension: 0.25,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0,
                            },
                        },
                    },
                },
            });
        }

        const classificationElement = document.getElementById(
            'classificationChart'
        );

        if (classificationElement) {
            new Chart(classificationElement, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(classification),
                    datasets: [{
                        data: Object.values(classification),
                        backgroundColor: [
                            '#4f46e5',
                            '#0d9488',
                            '#d97706',
                            '#dc2626',
                            '#64748b',
                            '#7c3aed',
                        ],
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                },
            });
        }

        const processingStatusElement = document.getElementById(
            'processingStatusChart'
        );

        if (processingStatusElement) {
            new Chart(processingStatusElement, {
                type: 'bar',
                data: {
                    labels: Object.keys(status),
                    datasets: [{
                        label: 'Attempts',
                        data: Object.values(status),
                        backgroundColor: '#6366f1',
                    }],
                },
                options: lineOptions,
            });
        }

        /*
         * Processing performance trend:
         * - Average duration
         * - P90 duration
         *
         * Null values are preserved as gaps in the chart.
         */
        const performanceTrendElement = document.getElementById(
            'performanceTrendChart'
        );

        if (performanceTrendElement) {
            new Chart(performanceTrendElement, {
                type: 'line',
                data: {
                    labels: performanceTrends.map(row => row.period),
                    datasets: [
                        {
                            label: 'Average duration (seconds)',
                            data: performanceTrends.map(
                                row => row.average_duration_seconds
                            ),
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79,70,229,.10)',
                            tension: 0.25,
                            spanGaps: false,
                        },
                        {
                            label: 'P90 duration (seconds)',
                            data: performanceTrends.map(
                                row => row.p90_duration_seconds
                            ),
                            borderColor: '#d97706',
                            backgroundColor: 'rgba(217,119,6,.08)',
                            tension: 0.25,
                            spanGaps: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'bottom',
                        },
                        tooltip: {
                            callbacks: {
                                label: context => {
                                    const value = context.parsed.y;

                                    return `${context.dataset.label}: ${
                                        value === null
                                            ? 'No data'
                                            : `${Number(value).toFixed(2)} s`
                                    }`;
                                },
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Duration (seconds)',
                            },
                        },
                    },
                },
            });
        }
    });
</script>
@endpush
