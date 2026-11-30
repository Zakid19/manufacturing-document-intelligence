
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Approval & Rejection Statistics
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Overview of human review decisions and approval performance.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('reports.index', request()->query()) }}"
                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                >
                    ← Processing statistics
                </a>

                @can('reports.export')
                    <a
                        href="{{ route('reports.export', array_merge(request()->query(), ['report' => 'approvals'])) }}"
                        class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50"
                    >
                        Export approvals CSV
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Filters --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <form method="GET" action="{{ route('reports.approvals') }}">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">

                        <label class="block text-sm font-medium text-gray-700">
                            Start date
                            <input
                                type="date"
                                name="start_date"
                                value="{{ $filters['start_date'] }}"
                                required
                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </label>

                        <label class="block text-sm font-medium text-gray-700">
                            End date
                            <input
                                type="date"
                                name="end_date"
                                value="{{ $filters['end_date'] }}"
                                required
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
                                        @selected((string) $filters['document_type_id'] === (string) $type->id)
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
                                        @selected(($filters['document_status'] ?? null) === $status)
                                    >
                                        {{ str_replace('_', ' ', ucfirst($status)) }}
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
                                        @selected(($filters['processing_status'] ?? null) === $status)
                                    >
                                        {{ str_replace('_', ' ', ucfirst($status)) }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <div class="flex items-end gap-2">
                            <button
                                type="submit"
                                class="inline-flex flex-1 justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                            >
                                Apply filters
                            </button>

                            <a
                                href="{{ route('reports.approvals') }}"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                            >
                                Reset
                            </a>
                        </div>
                    </div>
                </form>

                @if ($errors->any())
                    <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif
            </section>

            {{-- KPI Cards --}}
            @php
                $decisions = $statistics['decisions'];
                $reviews = $statistics['reviews'];

                $cards = [
                    [
                        'label' => 'Total decisions',
                        'value' => number_format($decisions['total']),
                        'description' => 'Recorded approval and rejection decisions',
                    ],
                    [
                        'label' => 'Approved',
                        'value' => number_format($decisions['approved']),
                        'description' => 'Documents approved by reviewers',
                    ],
                    [
                        'label' => 'Rejected',
                        'value' => number_format($decisions['rejected']),
                        'description' => 'Documents rejected by reviewers',
                    ],
                    [
                        'label' => 'Pending reviews',
                        'value' => number_format($reviews['pending']),
                        'description' => 'Reviews currently pending',
                    ],
                    [
                        'label' => 'Submitted reviews',
                        'value' => number_format($reviews['total_submitted']),
                        'description' => 'Reviews submitted within the period',
                    ],
                    [
                        'label' => 'Average turnaround',
                        'value' => $reviews['average_turnaround_hours'] !== null
                            ? number_format($reviews['average_turnaround_hours'], 2) . ' hrs'
                            : '—',
                        'description' => 'Average time from submission to completion',
                    ],
                ];
            @endphp

            <section>
                <div class="mb-3">
                    <h3 class="text-base font-semibold text-gray-800">
                        Approval Performance Overview
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Summary of human review decisions within the selected period.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($cards as $card)
                        <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <p class="text-sm font-medium text-gray-500">
                                {{ $card['label'] }}
                            </p>

                            <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">
                                {{ $card['value'] }}
                            </p>

                            <p class="mt-2 text-xs text-gray-500">
                                {{ $card['description'] }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Approval and Rejection Rates --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div>
                    <h3 class="font-semibold text-gray-800">
                        Approval & Rejection Rates
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Calculated from completed approval and rejection decisions only.
                    </p>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div class="rounded-lg bg-emerald-50 p-5">
                        <p class="text-sm font-medium text-emerald-700">
                            Approval rate
                        </p>

                        <p class="mt-2 text-3xl font-bold text-emerald-800">
                            {{ number_format($decisions['approval_rate'], 2) }}%
                        </p>

                        <p class="mt-1 text-xs text-emerald-700">
                            {{ number_format($decisions['approved']) }} approved decisions
                        </p>
                    </div>

                    <div class="rounded-lg bg-rose-50 p-5">
                        <p class="text-sm font-medium text-rose-700">
                            Rejection rate
                        </p>

                        <p class="mt-2 text-3xl font-bold text-rose-800">
                            {{ number_format($decisions['rejection_rate'], 2) }}%
                        </p>

                        <p class="mt-1 text-xs text-rose-700">
                            {{ number_format($decisions['rejected']) }} rejected decisions
                        </p>
                    </div>
                </div>

                <p class="mt-4 text-xs text-gray-500">
                    Pending reviews and other non-decision states are excluded from the rate denominator.
                </p>
            </section>

            {{-- Charts --}}
            <section>
                <div class="mb-3">
                    <h3 class="text-base font-semibold text-gray-800">
                        Approval Analytics
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Visualization of decisions, reviewers, and review activity.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

                    {{-- Decision Trend --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Approval Decision Trend
                        </h4>

                        <p class="mt-1 text-sm text-gray-500">
                            Number of decisions recorded per day.
                        </p>

                        <div class="relative mt-5 h-72">
                            @if (count($decisions['trend']) > 0)
                                <canvas id="approvalTrendChart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No decision trend data available.
                                </p>
                            @endif
                        </div>
                    </article>

                    {{-- Decision Distribution --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Decision Distribution
                        </h4>

                        <p class="mt-1 text-sm text-gray-500">
                            Comparison between approved and rejected decisions.
                        </p>

                        <div class="relative mt-5 h-72">
                            @if ($decisions['total'] > 0)
                                <canvas id="decisionDistributionChart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No approval decisions available.
                                </p>
                            @endif
                        </div>
                    </article>

                    {{-- Review Status --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Review Status Distribution
                        </h4>

                        <p class="mt-1 text-sm text-gray-500">
                            Submitted reviews grouped by their recorded status.
                        </p>

                        <div class="relative mt-5 h-72">
                            @if (count($reviews['by_status']) > 0)
                                <canvas id="reviewStatusChart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No review status data available.
                                </p>
                            @endif
                        </div>
                    </article>

                    {{-- Reviewer Performance --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Decisions by Reviewer
                        </h4>

                        <p class="mt-1 text-sm text-gray-500">
                            Number of approval and rejection decisions per reviewer.
                        </p>

                        <div class="relative mt-5 h-72">
                            @if (count($decisions['by_reviewer']) > 0)
                                <canvas id="reviewerChart"></canvas>
                            @else
                                <p class="py-20 text-center text-sm text-gray-500">
                                    No reviewer activity available.
                                </p>
                            @endif
                        </div>
                    </article>
                </div>
            </section>

            {{-- Detailed Statistics --}}
            <section>
                <div class="mb-3">
                    <h3 class="text-base font-semibold text-gray-800">
                        Detailed Statistics
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Breakdown of rejection reasons, reviewer decisions, and review statuses.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

                    {{-- Rejection Reasons --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Rejection Reasons
                        </h4>

                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                        <th class="py-3">Reason</th>
                                        <th class="py-3 text-right">Count</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($decisions['rejection_reasons'] as $reason)
                                        <tr>
                                            <td class="py-3 text-gray-700">
                                                {{ $reason['label'] }}
                                            </td>

                                            <td class="py-3 text-right font-semibold text-gray-900">
                                                {{ number_format($reason['total']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="py-6 text-center text-gray-500">
                                                No rejection reasons recorded.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>

                    {{-- Decisions by Reviewer --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h4 class="font-semibold text-gray-800">
                            Reviewer Decision Summary
                        </h4>

                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                        <th class="py-3">Reviewer</th>
                                        <th class="py-3 text-right">Approved</th>
                                        <th class="py-3 text-right">Rejected</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($decisions['by_reviewer'] as $reviewer => $counts)
                                        <tr>
                                            <td class="py-3 text-gray-700">
                                                {{ $reviewer }}
                                            </td>

                                            <td class="py-3 text-right font-semibold text-emerald-700">
                                                {{ number_format($counts['approved']) }}
                                            </td>

                                            <td class="py-3 text-right font-semibold text-rose-700">
                                                {{ number_format($counts['rejected']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="py-6 text-center text-gray-500">
                                                No reviewer decisions available.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>

                    {{-- Review Status --}}
                    <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-2">
                        <h4 class="font-semibold text-gray-800">
                            Review Status Summary
                        </h4>

                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                        <th class="py-3">Review status</th>
                                        <th class="py-3 text-right">Reviews</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($reviews['by_status'] as $status => $total)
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
                                                No review status data available.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>
            </section>

            {{-- Reporting Notes --}}
            <section class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                <h4 class="text-sm font-semibold text-gray-800">
                    Reporting Notes
                </h4>

                <ul class="mt-3 list-disc space-y-2 pl-5 text-xs leading-5 text-gray-600">
                    <li>
                        Approval and rejection statistics are based on recorded decisions.
                    </li>
                    <li>
                        Approval and rejection rates use approved and rejected decisions only.
                    </li>
                    <li>
                        Pending reviews are not included in decision rate calculations.
                    </li>
                    <li>
                        Review submission statistics use the review submitted date.
                    </li>
                    <li>
                        Decision statistics use the approval decision date.
                    </li>
                    <li>
                        Average turnaround measures the time between review submission and completion.
                    </li>
                    <li>
                        Reviews belonging to soft-deleted documents are excluded.
                    </li>
                </ul>

                <p class="mt-4 border-t border-gray-200 pt-3 text-xs text-gray-500">
                    Reporting period:
                    <strong>{{ $filters['start_date'] }}</strong>
                    to
                    <strong>{{ $filters['end_date'] }}</strong>.
                </p>
            </section>

        </div>
    </div>
</x-app-layout>

@push('scripts')
    <script
        src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"
        defer
    ></script>

    <script>
        window.addEventListener('load', function () {
            if (typeof Chart === 'undefined') {
                return;
            }

            const decisionTrend = @json($decisions['trend']);
            const decisionCounts = {
                approved: {{ $decisions['approved'] }},
                rejected: {{ $decisions['rejected'] }},
            };

            const reviewerData = @json($decisions['by_reviewer']);
            const reviewStatuses = @json($reviews['by_status']);

            const palette = [
                '#4f46e5',
                '#0d9488',
                '#d97706',
                '#dc2626',
                '#64748b',
                '#7c3aed',
                '#0891b2',
                '#65a30d',
            ];

            const chartOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                },
            };

            // Approval decision trend.
            const trendCanvas = document.getElementById(
                'approvalTrendChart'
            );

            if (trendCanvas) {
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels: decisionTrend.map(row => row.period),
                        datasets: [{
                            label: 'Recorded decisions',
                            data: decisionTrend.map(row => Number(row.total)),
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.12)',
                            fill: true,
                            tension: 0.25,
                        }],
                    },
                    options: {
                        ...chartOptions,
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

            // Decision distribution.
            const distributionCanvas = document.getElementById(
                'decisionDistributionChart'
            );

            if (distributionCanvas) {
                new Chart(distributionCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Approved', 'Rejected'],
                        datasets: [{
                            data: [
                                decisionCounts.approved,
                                decisionCounts.rejected,
                            ],
                            backgroundColor: ['#059669', '#e11d48'],
                        }],
                    },
                    options: chartOptions,
                });
            }

            // Review status distribution.
            const statusCanvas = document.getElementById(
                'reviewStatusChart'
            );

            if (statusCanvas) {
                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(reviewStatuses).map(
                            status => status.replaceAll('_', ' ')
                        ),
                        datasets: [{
                            data: Object.values(reviewStatuses),
                            backgroundColor: palette,
                        }],
                    },
                    options: chartOptions,
                });
            }

            // Reviewer performance.
            const reviewerCanvas = document.getElementById(
                'reviewerChart'
            );

            if (reviewerCanvas) {
                const reviewers = Object.keys(reviewerData);

                new Chart(reviewerCanvas, {
                    type: 'bar',
                    data: {
                        labels: reviewers,
                        datasets: [
                            {
                                label: 'Approved',
                                data: reviewers.map(
                                    reviewer => reviewerData[reviewer].approved
                                ),
                                backgroundColor: '#059669',
                            },
                            {
                                label: 'Rejected',
                                data: reviewers.map(
                                    reviewer => reviewerData[reviewer].rejected
                                ),
                                backgroundColor: '#e11d48',
                            },
                        ],
                    },
                    options: {
                        ...chartOptions,
                        scales: {
                            x: {
                                stacked: true,
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                },
                            },
                        },
                    },
                });
            }
        });
    </script>
@endpush
