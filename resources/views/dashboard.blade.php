
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">
                Dashboard
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Welcome back, {{ auth()->user()->name }}.
                Here's your document management overview.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Welcome --}}
            <section class="rounded-xl bg-indigo-600 p-6 text-white shadow-sm">
                <p class="text-sm font-medium text-indigo-100">
                    Manufacturing Document Intelligence System
                </p>

                <h3 class="mt-2 text-2xl font-bold">
                    @if ($isAdministrator)
                        Administrator Overview
                    @elseif ($isManager)
                        Manager Workspace
                    @else
                        Staff Workspace
                    @endif
                </h3>

                <p class="mt-2 max-w-2xl text-sm text-indigo-100">
                    @if ($isAdministrator)
                        Monitor document operations, system activity, and user accounts.
                    @elseif ($isManager)
                        Manage document reviews and monitor approval activities.
                    @else
                        Manage your uploaded documents and monitor their processing progress.
                    @endif
                </p>
            </section>

            {{-- Statistics --}}
            <section>
                <div class="mb-4">
                    <h3 class="font-semibold text-gray-800">
                        Overview
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Summary of your current activities.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($cards as $card)
                        @php
                            $colorClasses = [
                                'indigo' => 'border-indigo-500 text-indigo-600 bg-indigo-50',
                                'blue' => 'border-blue-500 text-blue-600 bg-blue-50',
                                'amber' => 'border-amber-500 text-amber-600 bg-amber-50',
                                'green' => 'border-green-500 text-green-600 bg-green-50',
                                'red' => 'border-red-500 text-red-600 bg-red-50',
                                'purple' => 'border-purple-500 text-purple-600 bg-purple-50',
                                'orange' => 'border-orange-500 text-orange-600 bg-orange-50',
                            ];

                            $classes = $colorClasses[$card['color']]
                                ?? $colorClasses['indigo'];
                        @endphp

                        <article class="rounded-xl border border-gray-200 border-l-4 bg-white p-5 shadow-sm {{ explode(' ', $classes)[0] }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">
                                        {{ $card['title'] }}
                                    </p>

                                    <p class="mt-3 text-3xl font-bold text-gray-900">
                                        {{ number_format($card['value']) }}
                                    </p>

                                    <p class="mt-2 text-xs text-gray-500">
                                        {{ $card['description'] }}
                                    </p>
                                </div>

                                <span class="rounded-lg px-3 py-2 text-xs font-semibold {{ implode(' ', array_slice(explode(' ', $classes), 1)) }}">
                                    {{ $card['title'] === 'Processing Failed' ? 'Error' : 'Info' }}
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Quick Actions --}}
            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="mb-4">
                    <h3 class="font-semibold text-gray-800">
                        Quick Actions
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Frequently used system features.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    @can('viewAny', \App\Models\Document::class)
                        <a
                            href="{{ route('documents.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            View Documents
                        </a>
                    @endcan

                    @can('documents.upload')
                        <a
                            href="{{ route('documents.create') }}"
                            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            Upload Document
                        </a>
                    @endcan

                    @can('reviews.view_all')
                        <a
                            href="{{ route('reviews.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Review Queue
                        </a>
                    @endcan

                    @can('users.view')
                        <a
                            href="{{ route('users.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Manage Users
                        </a>
                    @endcan

                    @can('document_types.manage')
                        <a
                            href="{{ route('document-types.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Document Types
                        </a>
                    @endcan
                </div>
            </section>

            {{-- Manager Pending Reviews --}}
            @if ($isManager)
                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-2 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-800">
                                Pending Reviews
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Reviews assigned to you or waiting for assignment.
                            </p>
                        </div>

                        @can('reviews.view_all')
                            <a
                                href="{{ route('reviews.index') }}"
                                class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                            >
                                View All Reviews
                            </a>
                        @endcan
                    </div>

                    <div class="divide-y divide-gray-100">
                        @forelse ($pendingReviews as $review)
                            <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <a
                                        href="{{ route('reviews.show', $review) }}"
                                        class="font-semibold text-indigo-600 hover:text-indigo-800"
                                    >
                                        {{ $review->document->document_code }}
                                    </a>

                                    <p class="mt-1 text-sm text-gray-600">
                                        {{ $review->document->documentType?->name ?? 'Unknown document type' }}
                                        · Round #{{ $review->review_round }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        Submitted by {{ $review->submitter?->name ?? 'Unknown' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-3">
                                    @if ($review->assigned_to)
                                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                                            Assigned to you
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                                            Unassigned
                                        </span>
                                    @endif

                                    <a
                                        href="{{ route('reviews.show', $review) }}"
                                        class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                                    >
                                        Open
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-10 text-center">
                                <p class="font-medium text-gray-700">
                                    No pending reviews.
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    New review requests will appear here.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </section>
            @endif

            {{-- Recent Documents --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex flex-col gap-2 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-800">
                            Recent Documents
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Latest documents available in your workspace.
                        </p>
                    </div>

                    @can('viewAny', \App\Models\Document::class)
                        <a
                            href="{{ route('documents.index') }}"
                            class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                        >
                            View All Documents
                        </a>
                    @endcan
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Document
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Type
                                </th>

                                @if (! $isStaff)
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Uploaded By
                                    </th>
                                @endif

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Upload Date
                                </th>

                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">
                            @forelse ($recentDocuments as $document)
                                @php
                                    $statusClasses = match ($document->status) {
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected', 'processing_failed' => 'bg-red-100 text-red-800',
                                        'processing', 'pending_review' => 'bg-yellow-100 text-yellow-800',
                                        'extracted', 'ready_for_review' => 'bg-blue-100 text-blue-800',
                                        'needs_correction' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };

                                    $statusLabels = [
                                        'uploaded' => 'Uploaded',
                                        'processing' => 'Processing',
                                        'extracted' => 'Extracted',
                                        'needs_correction' => 'Needs Correction',
                                        'ready_for_review' => 'Ready for Review',
                                        'pending_review' => 'Pending Review',
                                        'approved' => 'Approved',
                                        'rejected' => 'Rejected',
                                        'processing_failed' => 'Processing Failed',
                                    ];
                                @endphp

                                <tr class="hover:bg-gray-50">
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <p class="font-medium text-gray-900">
                                            {{ $document->document_code }}
                                        </p>

                                        <p class="mt-1 max-w-xs truncate text-xs text-gray-500">
                                            {{ $document->file?->original_filename ?? 'File unavailable' }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                        {{ $document->documentType?->name ?? 'Unclassified' }}
                                    </td>

                                    @if (! $isStaff)
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {{ $document->uploader?->name ?? 'Unknown' }}
                                        </td>
                                    @endif

                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                                            {{ $statusLabels[$document->status] ?? ucfirst(str_replace('_', ' ', $document->status)) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                        {{ $document->created_at?->format('d M Y H:i') ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <a
                                            href="{{ route('documents.show', $document) }}"
                                            class="font-semibold text-indigo-600 hover:text-indigo-800"
                                        >
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        colspan="{{ $isStaff ? 5 : 6 }}"
                                        class="px-6 py-10 text-center text-sm text-gray-500"
                                    >
                                        No documents available yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
