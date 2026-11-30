<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Audit Logs
            </h2>
            <p class="text-sm text-gray-500">
                Review recorded activity across the Manufacturing Document Intelligence System.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Filters --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        Filter Audit Logs
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Narrow the activity history by date, event, subject type, or keyword.
                    </p>
                </div>

                <form method="GET" action="{{ route('audit-logs.index') }}" class="p-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label for="start_date" class="mb-1 block text-sm font-medium text-gray-700">
                                Start Date
                            </label>
                            <input
                                id="start_date"
                                name="start_date"
                                type="date"
                                value="{{ $filters['start_date'] ?? '' }}"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div>
                            <label for="end_date" class="mb-1 block text-sm font-medium text-gray-700">
                                End Date
                            </label>
                            <input
                                id="end_date"
                                name="end_date"
                                type="date"
                                value="{{ $filters['end_date'] ?? '' }}"
                                min="{{ $filters['start_date'] ?? '' }}"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div>
                            <label for="event" class="mb-1 block text-sm font-medium text-gray-700">
                                Event
                            </label>
                            <select
                                id="event"
                                name="event"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All Events</option>
                                @foreach ($events as $event)
                                    <option
                                        value="{{ $event }}"
                                        @selected(($filters['event'] ?? '') === $event)
                                    >
                                        {{ $event }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="subject_type" class="mb-1 block text-sm font-medium text-gray-700">
                                Subject Type
                            </label>
                            <input
                                id="subject_type"
                                name="subject_type"
                                type="text"
                                maxlength="150"
                                value="{{ $filters['subject_type'] ?? '' }}"
                                placeholder="e.g. App\Models\Document"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                                Search
                            </label>
                            <input
                                id="search"
                                name="search"
                                type="search"
                                maxlength="255"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="Search description, event, actor, email, IP address, or subject ID"
                                class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                            <p class="font-medium">Please review the filter values.</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            Apply Filters
                        </button>

                        <a
                            href="{{ route('audit-logs.index') }}"
                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            Clear Filters
                        </a>
                    </div>
                </form>
            </section>

            {{-- Audit Log Results --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex flex-col gap-2 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">
                            Activity History
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            @if ($logs->total() > 0)
                                Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }}
                                of {{ number_format($logs->total()) }} records
                            @else
                                No audit records found
                            @endif
                        </p>
                    </div>
                    <span class="text-xs text-gray-500">
                        Newest activity first
                    </span>
                </div>

                @if ($logs->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <h4 class="text-sm font-semibold text-gray-900">
                            No audit logs to display
                        </h4>
                        <p class="mt-1 text-sm text-gray-500">
                            Try changing or clearing the filters. New records appear when application activity is recorded.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Activity
                                    </th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Actor
                                    </th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Subject
                                    </th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Source
                                    </th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Date & Time
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($logs as $log)
                                    <tr class="align-top">
                                        <td class="max-w-md px-5 py-4">
                                            <div class="font-semibold text-gray-900">
                                                {{ $log->event }}
                                            </div>

                                            @if ($log->description)
                                                <p class="mt-1 whitespace-normal break-words text-sm text-gray-600">
                                                    {{ $log->description }}
                                                </p>
                                            @endif

                                            @if (! empty($log->properties))
                                                <details class="mt-3">
                                                    <summary class="cursor-pointer text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                                        View event properties
                                                    </summary>
                                                    <pre class="mt-2 max-h-64 overflow-auto rounded-lg bg-gray-50 p-3 text-xs leading-relaxed text-gray-700">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                                </details>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4">
                                            @if ($log->actor)
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ $log->actor->name }}
                                                </div>
                                                <div class="mt-1 text-xs text-gray-500">
                                                    {{ $log->actor->email }}
                                                </div>
                                            @else
                                                <span class="text-sm text-gray-500">
                                                    System / Deleted User
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="max-w-xs break-all text-sm font-medium text-gray-800">
                                                {{ class_basename($log->subject_type) }}
                                            </div>
                                            <div class="mt-1 text-xs text-gray-500">
                                                {{ $log->subject_type }} #{{ $log->subject_id }}
                                            </div>
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="text-sm text-gray-800">
                                                {{ $log->ip_address ?: '—' }}
                                            </div>
                                            @if ($log->user_agent)
                                                <details class="mt-1 max-w-xs">
                                                    <summary class="cursor-pointer text-xs text-indigo-600 hover:text-indigo-800">
                                                        User agent
                                                    </summary>
                                                    <p class="mt-1 break-all text-xs text-gray-500">
                                                        {{ $log->user_agent }}
                                                    </p>
                                                </details>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                            @if ($log->created_at)
                                                <div class="font-medium text-gray-800">
                                                    {{ $log->created_at->format('d M Y') }}
                                                </div>
                                                <div class="mt-1 text-xs text-gray-500">
                                                    {{ $log->created_at->format('H:i:s') }}
                                                </div>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-gray-200 px-5 py-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            </section>

        </div>
    </div>
</x-app-layout>
