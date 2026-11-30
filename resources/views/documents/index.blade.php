
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Document Management
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Manage documents and monitor AI processing progress.
                </p>
            </div>

            @can('documents.upload')
                <a
                    href="{{ route('documents.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Upload Document
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Filters --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <form
                    method="GET"
                    action="{{ route('documents.index') }}"
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5"
                >
                    <div class="lg:col-span-2">
                        <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                            Search
                        </label>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Document code or filename"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>

                    <div>
                        <label for="document_type_id" class="mb-1 block text-sm font-medium text-gray-700">
                            Document Type
                        </label>
                        <select
                            id="document_type_id"
                            name="document_type_id"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All types</option>
                            @foreach ($documentTypes as $type)
                                <option
                                    value="{{ $type->id }}"
                                    @selected((string) request('document_type_id') === (string) $type->id)
                                >
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                            Document Status
                        </label>
                        <select
                            id="status"
                            name="status"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All statuses</option>
                            @foreach ($statuses as $value => $label)
                                <option
                                    value="{{ $value }}"
                                    @selected(request('status') === $value)
                                >
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="submit"
                            class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            Filter
                        </button>
                        <a
                            href="{{ route('documents.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            {{-- Document Table --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-semibold text-gray-800">
                            Documents
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $documents->total() }} document(s) found
                        </p>
                    </div>

                    <form method="GET" action="{{ route('documents.index') }}" class="flex flex-wrap items-center gap-2">
                        @foreach (request()->except(['sort', 'direction', 'page']) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach

                        <label for="sort" class="text-sm text-gray-600">
                            Sort
                        </label>

                        <select
                            id="sort"
                            name="sort"
                            onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 text-sm shadow-sm"
                        >
                            <option value="created_at" @selected(request('sort', 'created_at') === 'created_at')>
                                Upload date
                            </option>
                            <option value="document_code" @selected(request('sort') === 'document_code')>
                                Document code
                            </option>
                            <option value="status" @selected(request('sort') === 'status')>
                                Document status
                            </option>
                        </select>

                        <select
                            name="direction"
                            onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 text-sm shadow-sm"
                        >
                            <option value="desc" @selected(request('direction', 'desc') === 'desc')>
                                Descending
                            </option>
                            <option value="asc" @selected(request('direction') === 'asc')>
                                Ascending
                            </option>
                        </select>
                    </form>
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
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Uploaded By
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Document Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    AI Processing
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Upload Date
                                </th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($documents as $document)
                                @php
                                    $documentStatusClasses = match ($document->status) {
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected', 'processing_failed' => 'bg-red-100 text-red-800',
                                        'processing', 'pending_review' => 'bg-yellow-100 text-yellow-800',
                                        'extracted', 'ready_for_review' => 'bg-blue-100 text-blue-800',
                                        'needs_correction' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-gray-100 text-gray-800',
                                    };

                                    $documentStatusLabels = [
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

                                    $attempt = $document->latestProcessingAttempt;

                                    $attemptStatusClasses = [
                                        'queued' => 'bg-gray-100 text-gray-700',
                                        'running' => 'bg-yellow-100 text-yellow-800',
                                        'succeeded' => 'bg-green-100 text-green-800',
                                        'failed' => 'bg-red-100 text-red-800',
                                    ];

                                    $attemptStatusLabels = [
                                        'queued' => 'Queued',
                                        'running' => 'Running',
                                        'succeeded' => 'Succeeded',
                                        'failed' => 'Failed',
                                    ];

                                    $canProcessStatus = in_array($document->status, [
                                        'uploaded',
                                        'processing_failed',
                                        'extracted',
                                        'needs_correction',
                                    ], true);
                                @endphp

                                <tr class="align-top hover:bg-gray-50">
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <p class="font-semibold text-gray-900">
                                            {{ $document->document_code }}
                                        </p>
                                        <p class="mt-1 max-w-xs truncate text-xs text-gray-500">
                                            {{ $document->file?->original_filename ?? 'File unavailable' }}
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                        {{ $document->documentType?->name ?? 'Unclassified' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                        {{ $document->uploader?->name ?? 'Unknown' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $documentStatusClasses }}">
                                            {{ $documentStatusLabels[$document->status] ?? ucfirst(str_replace('_', ' ', $document->status)) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($attempt)
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $attemptStatusClasses[$attempt->status] ?? 'bg-gray-100 text-gray-700' }}">
                                                {{ $attemptStatusLabels[$attempt->status] ?? ucfirst(str_replace('_', ' ', $attempt->status)) }}
                                            </span>

                                            <p class="mt-1 text-xs text-gray-500">
                                                Attempt #{{ $attempt->attempt_number }}
                                            </p>

                                            @if ($attempt->status === 'queued')
                                                <p class="mt-1 text-xs text-gray-500">
                                                    Waiting for a queue worker
                                                </p>
                                            @elseif ($attempt->status === 'running')
                                                <p class="mt-1 text-xs text-gray-500">
                                                    AI processing is in progress
                                                </p>
                                            @elseif ($attempt->status === 'failed')
                                                <p class="mt-1 text-xs text-red-600">
                                                    Processing failed
                                                </p>
                                            @elseif ($attempt->status === 'succeeded')
                                                <p class="mt-1 text-xs text-green-700">
                                                    Processing completed
                                                </p>
                                            @endif
                                        @else
                                            <span class="text-sm text-gray-400">
                                                Not started
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                        {{ $document->created_at?->format('d M Y H:i') ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <div class="flex flex-col items-end gap-2">
                                            <a
                                                href="{{ route('documents.show', $document) }}"
                                                class="text-sm font-semibold text-indigo-600 hover:text-indigo-900"
                                            >
                                                View Detail
                                            </a>

                                            @can('process', $document)
                                                @if ($canProcessStatus)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('documents.process', $document) }}"
                                                        onsubmit="return confirm('Queue this document for AI processing?');"
                                                    >
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="text-sm font-medium text-green-700 hover:text-green-900"
                                                        >
                                                            {{ $attempt && $attempt->status === 'failed' ? 'Retry Processing' : 'Process' }}
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <p class="font-medium text-gray-700">
                                            No documents found.
                                        </p>
                                        <p class="mt-1 text-sm text-gray-500">
                                            Try changing your search or filter criteria.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($documents->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">
                        {{ $documents->links() }}
                    </div>
                @endif
            </section>

            <p class="text-xs text-gray-500">
                AI processing status is based on the latest processing attempt.
                Refresh this page to view the latest queue state.
            </p>
        </div>
    </div>
</x-app-layout>
