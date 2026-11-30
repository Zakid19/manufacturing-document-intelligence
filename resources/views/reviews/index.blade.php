
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Review Queue
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Manage submitted documents and assign reviewers.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">
                        There are errors that need attention:
                    </p>

                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Summary --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">
                        Total Pending Reviews
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ $pendingCount }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">
                        Unassigned Reviews
                    </p>

                    <p class="mt-2 text-2xl font-bold text-amber-600">
                        {{ $unassignedCount }}
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">
                        Assigned Reviews
                    </p>

                    <p class="mt-2 text-2xl font-bold text-green-600">
                        {{ $assignedCount }}
                    </p>
                </div>
            </div>

            {{-- Filters --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <form
                    method="GET"
                    action="{{ route('reviews.index') }}"
                    class="grid grid-cols-1 items-end gap-4 md:grid-cols-3"
                >
                    <div>
                        <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                            Search
                        </label>

                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ request('search') }}"
                            placeholder="Document code, filename, or user..."
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>

                    <div>
                        <label for="assignment" class="mb-1 block text-sm font-medium text-gray-700">
                            Assignment Status
                        </label>

                        <select
                            id="assignment"
                            name="assignment"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="all" @selected($assignment === 'all')>
                                All Pending Reviews
                            </option>

                            <option value="unassigned" @selected($assignment === 'unassigned')>
                                Unassigned
                            </option>

                            <option value="assigned" @selected($assignment === 'assigned')>
                                Assigned
                            </option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            Apply Filters
                        </button>

                        <a
                            href="{{ route('reviews.index') }}"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            {{-- Review Queue --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h3 class="font-semibold text-gray-800">
                        Pending Review Requests
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Documents submitted by Staff and waiting for Manager review.
                    </p>
                </div>

                @if ($reviews->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <p class="font-medium text-gray-700">
                            No pending reviews found.
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            New review requests will appear here after Staff submits documents.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-gray-200">
                        @foreach ($reviews as $review)
                            <article class="space-y-4 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="font-semibold text-gray-900">
                                                {{ $review->document->document_code }}
                                            </h4>

                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                                Pending
                                            </span>

                                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">
                                                Round #{{ $review->review_round }}
                                            </span>
                                        </div>

                                        <p class="mt-1 text-sm text-gray-500">
                                            {{ $review->document->documentType->name ?? 'Unknown document type' }}
                                        </p>

                                        <p class="mt-1 text-sm text-gray-700">
                                            {{ $review->document->file->original_filename ?? 'File unavailable' }}
                                        </p>
                                    </div>

                                    <a
                                        href="{{ route('reviews.show', $review) }}"
                                        class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                                    >
                                        Open Review
                                    </a>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <p class="text-xs font-medium text-gray-500">
                                            Submitted By
                                        </p>

                                        <p class="mt-1 text-sm font-medium text-gray-900">
                                            {{ $review->submitter->name ?? 'Unknown user' }}
                                        </p>

                                        <p class="text-xs text-gray-500">
                                            {{ $review->submitter->email ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-gray-500">
                                            Submitted At
                                        </p>

                                        <p class="mt-1 text-sm text-gray-900">
                                            {{ $review->submitted_at?->format('d M Y H:i') ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-gray-500">
                                            Extraction Version
                                        </p>

                                        <p class="mt-1 text-sm text-gray-900">
                                            {{ $review->extractedDocumentData->extraction_version ?? '-' }}
                                        </p>
                                    </div>

                                    <div>
                                        <p class="text-xs font-medium text-gray-500">
                                            Assigned Manager
                                        </p>

                                        @if ($review->assignee)
                                            <p class="mt-1 text-sm font-medium text-green-700">
                                                {{ $review->assignee->name }}
                                            </p>

                                            <p class="text-xs text-gray-500">
                                                {{ $review->assignee->email }}
                                            </p>
                                        @else
                                            <p class="mt-1 text-sm font-medium text-amber-700">
                                                Not assigned
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                @can('reviews.assign')
                                    <div class="border-t border-gray-100 pt-4">
                                        @if ($managers->isEmpty())
                                            <p class="text-sm text-amber-700">
                                                No active Manager account is available. Create or activate a Manager account before assigning this review.
                                            </p>
                                        @else
                                            <form
                                                method="POST"
                                                action="{{ route('reviews.assign', $review) }}"
                                                class="flex flex-col gap-3 sm:flex-row sm:items-end"
                                            >
                                                @csrf

                                                <input
                                                    type="hidden"
                                                    name="search"
                                                    value="{{ request('search') }}"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="assignment"
                                                    value="{{ $assignment }}"
                                                >

                                                <div class="w-full sm:max-w-md">
                                                    <label
                                                        for="manager-{{ $review->id }}"
                                                        class="mb-1 block text-sm font-medium text-gray-700"
                                                    >
                                                        Assign to Manager
                                                    </label>

                                                    <select
                                                        id="manager-{{ $review->id }}"
                                                        name="manager_id"
                                                        required
                                                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                    >
                                                        <option value="">
                                                            Select Manager
                                                        </option>

                                                        @foreach ($managers as $manager)
                                                            <option
                                                                value="{{ $manager->id }}"
                                                                @selected((int) $review->assigned_to === (int) $manager->id)
                                                            >
                                                                {{ $manager->name }} ({{ $manager->email }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <button
                                                    type="submit"
                                                    class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                                                >
                                                    {{ $review->assigned_to ? 'Reassign Review' : 'Assign Review' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endcan
                            </article>
                        @endforeach
                    </div>

                    <div class="border-t border-gray-200 px-5 py-4">
                        {{ $reviews->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
