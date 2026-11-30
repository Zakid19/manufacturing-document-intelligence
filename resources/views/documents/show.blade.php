<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500">
                    <a href="{{ route('documents.index') }}" class="hover:text-indigo-600">
                        Documents
                    </a>
                    <span>/</span>
                    <span>Detail</span>
                </div>

                <h2 class="mt-1 text-xl font-semibold text-gray-800">
                    {{ $document->document_code }}
                </h2>
            </div>

            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('documents.index') }}"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Back to Documents
                </a>

                @if ($document->file)
                    <a
                        href="{{ route('documents.preview', $document) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="rounded-lg border border-indigo-600 px-4 py-2 text-sm font-semibold text-indigo-600 hover:bg-indigo-50"
                    >
                        Preview PDF
                    </a>

                    <a
                        href="{{ route('documents.download', $document) }}"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Download PDF
                    </a>
                @endif

                @can('process', $document)
                    @if (in_array($document->status, [
                        'uploaded',
                        'processing_failed',
                        'extracted',
                        'needs_correction',
                    ], true))
                        <form method="POST" action="{{ route('documents.process', $document) }}">
                            @csrf

                            <button
                                type="submit"
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700"
                            >
                                Process Document
                            </button>
                        </form>
                    @endif
                @endcan

                @php
                    $reviewableStatuses = [
                        'extracted',
                        'needs_correction',
                        'ready_for_review',
                        'rejected',
                    ];

                    $latestReview = $document->latestReview;
                    $hasPendingReview = $latestReview
                        && $latestReview->status === 'pending';

                    $canSubmitForReview = auth()->check()
                        && auth()->user()->can('reviews.submit')
                        && (int) auth()->id() === (int) $document->uploaded_by
                        && $document->latestExtraction
                        && in_array($document->status, $reviewableStatuses, true)
                        && ! $hasPendingReview;
                @endphp

                @if ($canSubmitForReview)
                    <form
                        method="POST"
                        action="{{ route('documents.submit-review', $document) }}"
                        onsubmit="return confirm('Submit the latest extraction for manager review? You will not be able to edit it while the review is pending.');"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            Submit for Review
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">The action could not be completed.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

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

                $attemptStatusClasses = [
                    'queued' => 'bg-gray-100 text-gray-800',
                    'running' => 'bg-yellow-100 text-yellow-800',
                    'succeeded' => 'bg-green-100 text-green-800',
                    'failed' => 'bg-red-100 text-red-800',
                ];

                $logStatusClasses = [
                    'queued' => 'bg-gray-100 text-gray-700',
                    'started' => 'bg-blue-100 text-blue-700',
                    'running' => 'bg-yellow-100 text-yellow-800',
                    'retrying' => 'bg-orange-100 text-orange-800',
                    'succeeded' => 'bg-green-100 text-green-800',
                    'failed' => 'bg-red-100 text-red-800',
                ];
            @endphp

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">

                    {{-- Document Information --}}
                    <section class="rounded-xl bg-white p-6 shadow-sm">
                        <div class="mb-5 flex items-center justify-between">
                            <h3 class="font-semibold text-gray-800">
                                Document Information
                            </h3>

                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                                {{ $statusLabels[$document->status] ?? ucfirst(str_replace('_', ' ', $document->status)) }}
                            </span>
                        </div>

                        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm text-gray-500">Document Code</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $document->document_code }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm text-gray-500">Document Type</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $document->documentType?->name ?? 'Unclassified' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm text-gray-500">Uploaded By</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $document->uploader?->name ?? 'Unknown' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm text-gray-500">Upload Date</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $document->created_at?->format('d M Y H:i') ?? '-' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm text-gray-500">Last Updated</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $document->updated_at?->format('d M Y H:i') ?? '-' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm text-gray-500">Internal Document ID</dt>
                                <dd class="mt-1 font-medium text-gray-900">
                                    {{ $document->id }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    {{-- File Information --}}
                    <section class="rounded-xl bg-white p-6 shadow-sm">
                        <h3 class="mb-5 font-semibold text-gray-800">
                            File Information
                        </h3>

                        @if ($document->file)
                            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <dt class="text-sm text-gray-500">Original Filename</dt>
                                    <dd class="mt-1 break-all font-medium text-gray-900">
                                        {{ $document->file->original_filename }}
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-sm text-gray-500">File Size</dt>
                                    <dd class="mt-1 font-medium text-gray-900">
                                        {{ number_format($document->file->size_bytes / 1024, 2) }} KB
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-sm text-gray-500">MIME Type</dt>
                                    <dd class="mt-1 font-medium text-gray-900">
                                        {{ $document->file->mime_type }}
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-sm text-gray-500">Extension</dt>
                                    <dd class="mt-1 font-medium text-gray-900">
                                        {{ strtoupper($document->file->extension ?? '-') }}
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-sm text-gray-500">Uploaded At</dt>
                                    <dd class="mt-1 font-medium text-gray-900">
                                        {{ $document->file->uploaded_at?->format('d M Y H:i') ?? '-' }}
                                    </dd>
                                </div>

                                <div class="sm:col-span-2">
                                    <dt class="text-sm text-gray-500">SHA-256</dt>
                                    <dd class="mt-1 break-all font-mono text-xs text-gray-700">
                                        {{ $document->file->sha256_hash }}
                                    </dd>
                                </div>
                            </dl>
                        @else
                            <p class="text-sm text-red-600">
                                Document file metadata is unavailable.
                            </p>
                        @endif
                    </section>

                    {{-- PDF Preview --}}
                    <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                        <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="font-semibold text-gray-800">
                                    PDF Preview
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    Preview the original document without downloading it.
                                </p>
                            </div>

                            @if ($document->file)
                                <a
                                    href="{{ route('documents.preview', $document) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex w-fit items-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                                >
                                    Open in New Tab
                                </a>
                            @endif
                        </div>

                        @if ($document->file)
                            <div class="bg-gray-100 p-2 sm:p-4">
                                <iframe
                                    src="{{ route('documents.preview', $document) }}"
                                    title="PDF Preview - {{ $document->document_code }}"
                                    class="h-[650px] w-full rounded-lg border border-gray-200 bg-white sm:h-[850px]"
                                    loading="lazy"
                                    referrerpolicy="no-referrer"
                                ></iframe>
                            </div>
                        @else
                            <div class="px-6 py-10 text-center">
                                <p class="text-sm font-medium text-gray-700">
                                    PDF preview is unavailable.
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    No document file is attached to this record.
                                </p>
                            </div>
                        @endif
                    </section>

                    {{-- Extraction Result Viewer --}}
                    @can('viewExtraction', $document)
                        @if ($document->latestExtraction)
                            @include(
                                'documents.partials.extraction-viewer',
                                ['extraction' => $document->latestExtraction]
                            )
                        @else
                            <section class="rounded-xl bg-white p-6 shadow-sm">
                                <h3 class="font-semibold text-gray-800">
                                    Extraction Result Viewer
                                </h3>

                                <p class="mt-3 text-sm text-gray-500">
                                    No extraction data is available yet.
                                </p>
                            </section>
                        @endif
                    @endcan

                    {{-- Live Processing Feedback --}}
                    @php
                        $initialProcessingAttempt = $document->latestProcessingAttempt;
                        $isProcessingActive = $initialProcessingAttempt
                            && in_array($initialProcessingAttempt->status, ['queued', 'running'], true);
                        $shouldPollProcessing = $isProcessingActive || $document->status === 'processing';
                    @endphp

                    <section
                        id="processing-live-feedback"
                        data-status-url="{{ route('documents.processing-status', $document) }}"
                        data-polling="{{ $shouldPollProcessing ? 'true' : 'false' }}"
                        class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                        aria-live="polite"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 class="font-semibold text-gray-800">Live Processing Status</h3>
                                <p id="processing-live-message" class="mt-1 text-sm text-gray-500">
                                    @if ($isProcessingActive)
                                        {{ $initialProcessingAttempt->status === 'queued'
                                            ? 'Your document is waiting for a processing worker.'
                                            : 'Your document is currently being processed.' }}
                                    @elseif ($document->status === 'processing')
                                        Waiting for the processing attempt status...
                                    @elseif ($initialProcessingAttempt?->status === 'succeeded')
                                        Processing completed. The latest results are shown below.
                                    @elseif ($initialProcessingAttempt?->status === 'failed')
                                        Processing failed. Review the error details in Processing History.
                                    @else
                                        No active processing task.
                                    @endif
                                </p>
                            </div>

                            <span
                                id="processing-live-badge"
                                class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $isProcessingActive
                                        ? ($initialProcessingAttempt->status === 'queued'
                                            ? 'bg-gray-100 text-gray-800'
                                            : 'bg-yellow-100 text-yellow-800')
                                        : ($initialProcessingAttempt?->status === 'succeeded'
                                            ? 'bg-green-100 text-green-800'
                                            : ($initialProcessingAttempt?->status === 'failed'
                                                ? 'bg-red-100 text-red-800'
                                                : 'bg-gray-100 text-gray-700')) }}"
                            >
                                {{ $initialProcessingAttempt
                                    ? ucfirst($initialProcessingAttempt->status)
                                    : ucfirst(str_replace('_', ' ', $document->status)) }}
                            </span>
                        </div>

                        <div id="processing-live-progress" class="{{ $isProcessingActive ? 'mt-5' : 'hidden mt-5' }}">
                            <div class="mb-2 flex items-center justify-between text-xs text-gray-500">
                                <span id="processing-live-stage">
                                    {{ $initialProcessingAttempt?->status === 'queued' ? 'Queued' : 'Processing' }}
                                </span>
                                <span>Automatic refresh every 4 seconds</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full w-1/3 animate-pulse rounded-full bg-indigo-600"></div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                            <p id="processing-live-updated" class="text-xs text-gray-400">
                                @if ($initialProcessingAttempt?->updated_at)
                                    Last checked: {{ $initialProcessingAttempt->updated_at->format('d M Y H:i:s') }}
                                @else
                                    Status will be checked automatically while processing is active.
                                @endif
                            </p>

                            <button
                                type="button"
                                id="processing-live-refresh"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Refresh status
                            </button>
                        </div>
                    </section>

                    {{-- Processing History --}}
                    <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                        <div class="border-b border-gray-200 px-6 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-semibold text-gray-800">
                                    Processing History
                                </h3>

                                <span class="text-xs text-gray-500">
                                    {{ $document->processingAttempts->count() }} attempt(s)
                                </span>
                            </div>

                            <p class="mt-1 text-sm text-gray-500">
                                Processing attempts and execution logs for this document.
                            </p>
                        </div>

                        @forelse ($document->processingAttempts as $attempt)
                            @php
                                $attemptClass = $attemptStatusClasses[$attempt->status]
                                    ?? 'bg-gray-100 text-gray-800';
                            @endphp

                            <div class="border-b border-gray-100 px-6 py-5 last:border-b-0">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        <h4 class="font-semibold text-gray-900">
                                            Attempt #{{ $attempt->attempt_number }}
                                        </h4>

                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $attempt->provider }}

                                            @if ($attempt->model_name)
                                                · {{ $attempt->model_name }}
                                            @endif
                                        </p>
                                    </div>

                                    <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold {{ $attemptClass }}">
                                        {{ ucfirst($attempt->status) }}
                                    </span>
                                </div>

                                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs text-gray-500">Created</dt>
                                        <dd class="mt-1 text-sm text-gray-800">
                                            {{ $attempt->created_at?->format('d M Y H:i:s') ?? '-' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-xs text-gray-500">Started</dt>
                                        <dd class="mt-1 text-sm text-gray-800">
                                            {{ $attempt->started_at?->format('d M Y H:i:s') ?? '-' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-xs text-gray-500">Completed</dt>
                                        <dd class="mt-1 text-sm text-gray-800">
                                            {{ $attempt->completed_at?->format('d M Y H:i:s') ?? '-' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-xs text-gray-500">Classification Confidence</dt>
                                        <dd class="mt-1 text-sm text-gray-800">
                                            @if ($attempt->classification_confidence !== null)
                                                {{ number_format((float) $attempt->classification_confidence * 100, 2) }}%
                                            @else
                                                -
                                            @endif
                                        </dd>
                                    </div>
                                </dl>

                                @if ($attempt->error_code || $attempt->error_message)
                                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4">
                                        <p class="text-sm font-semibold text-red-800">
                                            Processing Error
                                        </p>

                                        @if ($attempt->error_code)
                                            <p class="mt-1 font-mono text-xs text-red-700">
                                                {{ $attempt->error_code }}
                                            </p>
                                        @endif

                                        @if ($attempt->error_message)
                                            <p class="mt-1 text-sm text-red-700">
                                                {{ $attempt->error_message }}
                                            </p>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-5 border-t border-gray-100 pt-4">
                                    <h5 class="mb-3 text-sm font-semibold text-gray-800">
                                        Execution Logs
                                    </h5>

                                    @forelse ($attempt->logs->sortBy('created_at') as $log)
                                        @php
                                            $logClass = $logStatusClasses[$log->status]
                                                ?? 'bg-gray-100 text-gray-700';
                                        @endphp

                                        <div class="relative border-l-2 border-gray-200 pb-4 pl-4 last:pb-0">
                                            <div class="absolute -left-[5px] top-1 h-2 w-2 rounded-full bg-gray-400"></div>

                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-medium text-gray-900">
                                                    {{ ucfirst(str_replace('_', ' ', $log->stage)) }}
                                                </span>

                                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $logClass }}">
                                                    {{ ucfirst(str_replace('_', ' ', $log->status)) }}
                                                </span>
                                            </div>

                                            @if ($log->message)
                                                <p class="mt-1 text-sm text-gray-600">
                                                    {{ $log->message }}
                                                </p>
                                            @endif

                                            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-400">
                                                <span>
                                                    {{ $log->created_at?->format('d M Y H:i:s') ?? '-' }}
                                                </span>

                                                @if ($log->duration_ms !== null)
                                                    <span>
                                                        {{ number_format($log->duration_ms) }} ms
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-gray-500">
                                            No execution logs recorded for this attempt.
                                        </p>
                                    @endforelse
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center">
                                <p class="text-sm font-medium text-gray-700">
                                    No processing history yet.
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    Processing attempts will appear here after a document is queued.
                                </p>
                            </div>
                        @endforelse
                    </section>

                    {{-- Duplicate Detection --}}
                    <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                        <div class="border-b border-gray-200 px-6 py-4">
                            <h3 class="font-semibold text-gray-800">
                                Duplicate Detection
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Documents identified as potential duplicates.
                            </p>
                        </div>

                        @forelse ($duplicateCandidates as $candidate)
                            @php
                                $otherDocument = (int) $candidate->document_id === (int) $document->id
                                    ? $candidate->candidateDocument
                                    : $candidate->document;

                                $reviewStatusClasses = match ($candidate->status) {
                                    'confirmed' => 'bg-red-100 text-red-800',
                                    'not_duplicate' => 'bg-green-100 text-green-800',
                                    default => 'bg-yellow-100 text-yellow-800',
                                };
                            @endphp

                            <div class="border-b border-gray-100 px-6 py-4 last:border-b-0">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div>
                                        @if ($otherDocument)
                                            <a
                                                href="{{ route('documents.show', $otherDocument) }}"
                                                class="font-medium text-indigo-600 hover:text-indigo-900"
                                            >
                                                {{ $otherDocument->document_code }}
                                            </a>
                                        @else
                                            <span class="font-medium text-gray-500">
                                                Document unavailable
                                            </span>
                                        @endif

                                        <p class="mt-1 text-sm text-gray-500">
                                            Match type:
                                            {{ ucfirst(str_replace('_', ' ', $candidate->match_type)) }}
                                        </p>

                                        <p class="mt-1 text-xs text-gray-500">
                                            Detected {{ $candidate->created_at?->format('d M Y H:i') ?? '-' }}
                                        </p>
                                    </div>

                                    <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-medium {{ $reviewStatusClasses }}">
                                        {{ ucfirst(str_replace('_', ' ', $candidate->status)) }}
                                    </span>
                                </div>

                                @if ($candidate->reviewed_at)
                                    <p class="mt-3 text-xs text-gray-500">
                                        Reviewed by {{ $candidate->reviewer?->name ?? 'Unknown' }}
                                        on {{ $candidate->reviewed_at->format('d M Y H:i') }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center">
                                <p class="text-sm font-medium text-gray-700">
                                    No duplicate candidates found.
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    No potential duplicate has been recorded for this document.
                                </p>
                            </div>
                        @endforelse
                    </section>
                </div>

                {{-- Sidebar --}}
                <div class="space-y-6">
                    {{-- Review Submission Summary --}}
                    <section class="rounded-xl bg-white p-6 shadow-sm">
                        <h3 class="mb-4 font-semibold text-gray-800">
                            Review Submission
                        </h3>

                        @if ($latestReview)
                            @php
                                $latestReviewStatusClasses = match ($latestReview->status) {
                                    'approved' => 'bg-green-100 text-green-800',
                                    'rejected' => 'bg-red-100 text-red-800',
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    default => 'bg-gray-100 text-gray-800',
                                };
                            @endphp

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-sm text-gray-500">
                                    Latest review · Round #{{ $latestReview->review_round }}
                                </span>

                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $latestReviewStatusClasses }}">
                                    {{ ucfirst(str_replace('_', ' ', $latestReview->status)) }}
                                </span>
                            </div>

                            <dl class="mt-4 space-y-3">
                                <div>
                                    <dt class="text-xs text-gray-500">Submitted At</dt>
                                    <dd class="mt-1 text-sm font-medium text-gray-900">
                                        {{ $latestReview->submitted_at?->format('d M Y H:i') ?? '-' }}
                                    </dd>
                                </div>
                            </dl>

                            @if ($latestReview->status === 'pending')
                                <p class="mt-4 rounded-lg bg-yellow-50 px-3 py-2 text-sm text-yellow-800">
                                    This document is waiting for manager review. Extraction correction is unavailable while the review is pending.
                                </p>
                            @elseif ($latestReview->status === 'rejected')
                                <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">
                                    The latest review was rejected. Correct the extraction before submitting it again.
                                </p>
                            @elseif ($latestReview->status === 'approved')
                                <p class="mt-4 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800">
                                    This document has been approved.
                                </p>
                            @endif
                        @else
                            <p class="text-sm text-gray-500">
                                This document has not been submitted for review.
                            </p>
                        @endif
                    </section>

                    <section class="rounded-xl bg-white p-6 shadow-sm">
                        <h3 class="mb-5 font-semibold text-gray-800">
                            Processing Summary
                        </h3>

                        <div>
                            <p class="text-sm text-gray-500">
                                Latest Processing Attempt
                            </p>

                            <p class="mt-1 font-semibold text-gray-900">
                                {{ $document->latestProcessingAttempt
                                    ? ucfirst($document->latestProcessingAttempt->status)
                                    : 'No processing attempt recorded.' }}
                            </p>
                        </div>

                        <div class="mt-5 border-t border-gray-100 pt-5">
                            <p class="text-sm text-gray-500">Total Attempts</p>
                            <p class="mt-1 font-semibold text-gray-900">
                                {{ $document->processingAttempts->count() }}
                            </p>
                        </div>

                        <div class="mt-5 border-t border-gray-100 pt-5">
                            <p class="text-sm text-gray-500">
                                Latest Extraction
                            </p>

                            <p class="mt-1 font-semibold text-gray-900">
                                {{ $document->latestExtraction ? 'Available' : 'Not available' }}
                            </p>
                        </div>

                        <div class="mt-5 border-t border-gray-100 pt-5">
                            <p class="text-sm text-gray-500">
                                Verified Snapshot
                            </p>

                            @if ($document->latestVerifiedDocument)
                                <p class="mt-1 font-semibold text-green-700">
                                    Available · Version {{ $document->latestVerifiedDocument->snapshot_version }}
                                </p>
                            @else
                                <p class="mt-1 font-semibold text-gray-900">
                                    Not available
                                </p>
                            @endif
                        </div>
                    </section>

                    {{-- Verified Document Snapshot --}}
                    @if ($document->latestVerifiedDocument)
                        @php
                            $verifiedSnapshot = $document->latestVerifiedDocument;
                            $snapshotApproval = $verifiedSnapshot->approval;
                            $snapshotExtraction = $verifiedSnapshot->extractedDocumentData;
                            $snapshotItems = $verifiedSnapshot->items->sortBy('line_number');
                        @endphp

                        <section class="overflow-hidden rounded-xl border border-green-200 bg-white shadow-sm">
                            <div class="border-b border-green-100 bg-green-50 px-6 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h3 class="font-semibold text-gray-900">Verified Document Snapshot</h3>
                                        <p class="mt-1 text-sm text-gray-600">
                                            Immutable data captured when this document was approved.
                                        </p>
                                    </div>
                                    <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                                        Verified · Version {{ $verifiedSnapshot->snapshot_version }}
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-6 p-6">
                                {{-- Snapshot provenance --}}
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="rounded-lg bg-gray-50 p-4">
                                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Snapshot Version</p>
                                        <p class="mt-1 text-lg font-semibold text-gray-900">{{ $verifiedSnapshot->snapshot_version }}</p>
                                    </div>
                                    <div class="rounded-lg bg-gray-50 p-4">
                                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Source Extraction Version</p>
                                        <p class="mt-1 text-lg font-semibold text-gray-900">
                                            {{ $snapshotExtraction?->extraction_version !== null ? $snapshotExtraction->extraction_version : '-' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Verified header information --}}
                                <div>
                                    <h4 class="mb-3 text-sm font-semibold text-gray-900">Verified Header Information</h4>
                                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                                        <div>
                                            <dt class="text-xs text-gray-500">Document Number</dt>
                                            <dd class="mt-1 break-words text-sm font-medium text-gray-900">{{ $verifiedSnapshot->document_number ?: '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Document Date</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $verifiedSnapshot->document_date?->format('d M Y') ?? '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Supplier</dt>
                                            <dd class="mt-1 break-words text-sm font-medium text-gray-900">{{ $verifiedSnapshot->supplier_name ?: '-' }}</dd>
                                            @if ($verifiedSnapshot->supplier_address)
                                                <dd class="mt-1 whitespace-pre-line text-xs text-gray-500">{{ $verifiedSnapshot->supplier_address }}</dd>
                                            @endif
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Buyer</dt>
                                            <dd class="mt-1 break-words text-sm font-medium text-gray-900">{{ $verifiedSnapshot->buyer_name ?: '-' }}</dd>
                                            @if ($verifiedSnapshot->buyer_address)
                                                <dd class="mt-1 whitespace-pre-line text-xs text-gray-500">{{ $verifiedSnapshot->buyer_address }}</dd>
                                            @endif
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Currency</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $verifiedSnapshot->currency_code ?: '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Payment Terms</dt>
                                            <dd class="mt-1 break-words text-sm font-medium text-gray-900">{{ $verifiedSnapshot->payment_terms ?: '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Due Date</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $verifiedSnapshot->due_date?->format('d M Y') ?? '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Expected Delivery Date</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $verifiedSnapshot->expected_delivery_date?->format('d M Y') ?? '-' }}</dd>
                                        </div>
                                    </dl>
                                </div>

                                {{-- Verified financial summary --}}
                                <div>
                                    <h4 class="mb-3 text-sm font-semibold text-gray-900">Verified Financial Summary</h4>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div class="rounded-lg border border-gray-200 p-3">
                                            <p class="text-xs text-gray-500">Subtotal</p>
                                            <p class="mt-1 break-words text-sm font-semibold text-gray-900">
                                                {{ $verifiedSnapshot->subtotal !== null ? number_format((float) $verifiedSnapshot->subtotal, 4) : '-' }}
                                            </p>
                                        </div>
                                        <div class="rounded-lg border border-gray-200 p-3">
                                            <p class="text-xs text-gray-500">Tax Amount</p>
                                            <p class="mt-1 break-words text-sm font-semibold text-gray-900">
                                                {{ $verifiedSnapshot->tax_amount !== null ? number_format((float) $verifiedSnapshot->tax_amount, 4) : '-' }}
                                            </p>
                                        </div>
                                        <div class="rounded-lg border border-green-200 bg-green-50 p-3">
                                            <p class="text-xs text-green-700">Total Amount</p>
                                            <p class="mt-1 break-words text-sm font-bold text-green-900">
                                                {{ $verifiedSnapshot->total_amount !== null ? number_format((float) $verifiedSnapshot->total_amount, 4) : '-' }}
                                            </p>
                                        </div>
                                    </div>
                                    <p class="mt-2 text-xs text-gray-500">
                                        Amounts are displayed using the stored snapshot values. Currency: {{ $verifiedSnapshot->currency_code ?: 'Not specified' }}.
                                    </p>
                                </div>

                                {{-- Verified line items --}}
                                <div>
                                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-sm font-semibold text-gray-900">Verified Line Items</h4>
                                        <span class="text-xs text-gray-500">{{ $snapshotItems->count() }} item(s)</span>
                                    </div>

                                    @if ($snapshotItems->isNotEmpty())
                                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                                <thead class="bg-gray-50">
                                                    <tr>
                                                        <th class="whitespace-nowrap px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Line</th>
                                                        <th class="min-w-48 px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Description</th>
                                                        <th class="whitespace-nowrap px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Quantity</th>
                                                        <th class="whitespace-nowrap px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Unit</th>
                                                        <th class="whitespace-nowrap px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Unit Price</th>
                                                        <th class="whitespace-nowrap px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Line Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100 bg-white">
                                                    @foreach ($snapshotItems as $snapshotItem)
                                                        <tr>
                                                            <td class="whitespace-nowrap px-3 py-3 text-gray-600">{{ $snapshotItem->line_number }}</td>
                                                            <td class="px-3 py-3 font-medium text-gray-900">{{ $snapshotItem->description }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3 text-right text-gray-700">{{ number_format((float) $snapshotItem->quantity, 4) }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3 text-gray-700">{{ $snapshotItem->unit ?: '-' }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3 text-right text-gray-700">{{ number_format((float) $snapshotItem->unit_price, 4) }}</td>
                                                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-gray-900">{{ number_format((float) $snapshotItem->line_total, 4) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
                                            No verified line items were stored in this snapshot.
                                        </p>
                                    @endif
                                </div>

                                {{-- Approval provenance --}}
                                <div class="border-t border-gray-200 pt-4">
                                    <h4 class="mb-3 text-sm font-semibold text-gray-900">Approval Information</h4>
                                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <dt class="text-xs text-gray-500">Decision</dt>
                                            <dd class="mt-1 text-sm font-semibold text-green-700">{{ $snapshotApproval?->decision ? ucfirst($snapshotApproval->decision) : 'Approved' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Reviewer</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $snapshotApproval?->reviewer?->name ?? '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Decision Date</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $snapshotApproval?->decided_at?->format('d M Y H:i') ?? '-' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-gray-500">Snapshot Created</dt>
                                            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $verifiedSnapshot->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- Document Timeline --}}
                    <section class="rounded-xl bg-white p-6 shadow-sm">
                        <h3 class="mb-4 font-semibold text-gray-800">
                            Document Timeline
                        </h3>

                        <div class="space-y-4">
                            <div class="flex gap-3">
                                <div class="mt-1 h-2.5 w-2.5 rounded-full bg-indigo-500"></div>

                                <div>
                                    <p class="text-sm font-medium text-gray-900">
                                        Document Uploaded
                                    </p>

                                    <p class="text-xs text-gray-500">
                                        {{ $document->created_at?->format('d M Y H:i') ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            @foreach ($document->processingAttempts as $attempt)
                                <div class="flex gap-3">
                                    <div class="mt-1 h-2.5 w-2.5 rounded-full bg-blue-500"></div>

                                    <div>
                                        <p class="text-sm font-medium text-gray-900">
                                            Processing Attempt #{{ $attempt->attempt_number }}
                                            — {{ ucfirst($attempt->status) }}
                                        </p>

                                        <p class="text-xs text-gray-500">
                                            {{ $attempt->created_at?->format('d M Y H:i') ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach

                            @if ($document->latestExtraction)
                                <div class="flex gap-3">
                                    <div class="mt-1 h-2.5 w-2.5 rounded-full bg-green-500"></div>

                                    <div>
                                        <p class="text-sm font-medium text-gray-900">
                                            Extraction Available
                                        </p>

                                        <p class="text-xs text-gray-500">
                                            {{ $document->latestExtraction->created_at?->format('d M Y H:i') ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
<script>
(() => {
    const panel = document.getElementById('processing-live-feedback');

    if (!panel) {
        return;
    }

    const statusUrl = panel.dataset.statusUrl;
    const shouldPollInitially = panel.dataset.polling === 'true';
    const badge = document.getElementById('processing-live-badge');
    const message = document.getElementById('processing-live-message');
    const progress = document.getElementById('processing-live-progress');
    const stage = document.getElementById('processing-live-stage');
    const updated = document.getElementById('processing-live-updated');
    const refreshButton = document.getElementById('processing-live-refresh');

    const badgeClasses = {
        queued: 'bg-gray-100 text-gray-800',
        running: 'bg-yellow-100 text-yellow-800',
        succeeded: 'bg-green-100 text-green-800',
        failed: 'bg-red-100 text-red-800',
    };

    let polling = shouldPollInitially;
    let requestInProgress = false;
    let terminalReloadScheduled = false;
    let intervalId = null;

    const setBadge = (status) => {
        badge.textContent = status
            ? status.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
            : 'Unknown';

        badge.className = 'inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold ' +
            (badgeClasses[status] || 'bg-gray-100 text-gray-700');
    };

    const formatDate = (value) => {
        if (!value) {
            return '—';
        }

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return '—';
        }

        return new Intl.DateTimeFormat(undefined, {
            dateStyle: 'medium',
            timeStyle: 'medium',
        }).format(date);
    };

    const stopPolling = () => {
        polling = false;

        if (intervalId !== null) {
            window.clearInterval(intervalId);
            intervalId = null;
        }

        progress.classList.add('hidden');
    };

    const refreshStatus = async () => {
        if (requestInProgress) {
            return;
        }

        requestInProgress = true;

        try {
            const response = await fetch(statusUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                cache: 'no-store',
            });

            if (!response.ok) {
                if ([401, 403, 404].includes(response.status)) {
                    stopPolling();
                    message.textContent = 'Live status is no longer available for this document.';
                    return;
                }

                throw new Error('Unable to retrieve processing status.');
            }

            const payload = await response.json();
            const attempt = payload.attempt;
            const attemptStatus = attempt?.status ?? null;

            setBadge(attemptStatus || payload.document_status);

            if (attemptStatus === 'queued') {
                message.textContent = 'Your document is waiting for a processing worker.';
                stage.textContent = 'Queued';
                progress.classList.remove('hidden');
                polling = true;
            } else if (attemptStatus === 'running') {
                message.textContent = 'Your document is currently being processed. This page will update when it finishes.';
                stage.textContent = 'Processing';
                progress.classList.remove('hidden');
                polling = true;
            } else if (attemptStatus === 'succeeded') {
                message.textContent = 'Processing completed successfully. Refreshing the document details...';
                stopPolling();

                if (!terminalReloadScheduled) {
                    terminalReloadScheduled = true;
                    window.setTimeout(() => window.location.reload(), 900);
                }
            } else if (attemptStatus === 'failed') {
                message.textContent = 'Processing failed. Refreshing the page to show the latest error details...';
                stopPolling();

                if (!terminalReloadScheduled) {
                    terminalReloadScheduled = true;
                    window.setTimeout(() => window.location.reload(), 900);
                }
            } else if (payload.document_status === 'processing') {
                message.textContent = 'The document is marked as processing. Waiting for its attempt status...';
                stage.textContent = 'Waiting for worker';
                progress.classList.remove('hidden');
                polling = true;
            } else {
                message.textContent = 'No active processing task.';
                stopPolling();
            }

            updated.textContent = 'Last checked: ' + formatDate(payload.checked_at);
        } catch (error) {
            message.textContent = 'Connection interrupted. The system will retry checking the processing status.';
            updated.textContent = 'Last check could not be completed.';
        } finally {
            requestInProgress = false;
        }
    };

    refreshButton?.addEventListener('click', refreshStatus);

    if (polling) {
        refreshStatus();
        intervalId = window.setInterval(() => {
            if (polling) {
                refreshStatus();
            }
        }, 4000);
    }
})();
</script>

</x-app-layout>
