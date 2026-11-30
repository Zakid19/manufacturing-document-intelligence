
<div class="mx-auto w-full max-w-7xl space-y-3 px-4 pt-4 sm:px-6 lg:px-8">

    {{-- Success Notification --}}
    @if (session('success'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            role="status"
            aria-live="polite"
            class="flex items-start justify-between gap-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
        >
            <div class="flex min-w-0 items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>

                <p class="break-words">{{ session('success') }}</p>
            </div>

            <button
                type="button"
                @click="show = false"
                class="shrink-0 rounded-md p-1 text-green-700 hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-green-500"
                aria-label="Dismiss notification"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Error Notification --}}
    @if (session('error'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            role="alert"
            aria-live="assertive"
            class="flex items-start justify-between gap-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
        >
            <div class="flex min-w-0 items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 2.57h16.94A2 2 0 0022.18 18L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>

                <p class="break-words">{{ session('error') }}</p>
            </div>

            <button
                type="button"
                @click="show = false"
                class="shrink-0 rounded-md p-1 text-red-700 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500"
                aria-label="Dismiss notification"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Warning Notification --}}
    @if (session('warning'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            role="status"
            aria-live="polite"
            class="flex items-start justify-between gap-4 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800"
        >
            <div class="flex min-w-0 items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 2.57h16.94A2 2 0 0022.18 18L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>

                <p class="break-words">{{ session('warning') }}</p>
            </div>

            <button
                type="button"
                @click="show = false"
                class="shrink-0 rounded-md p-1 text-yellow-700 hover:bg-yellow-100 focus:outline-none focus:ring-2 focus:ring-yellow-500"
                aria-label="Dismiss notification"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Informational Notification --}}
    @if (session('info'))
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            role="status"
            aria-live="polite"
            class="flex items-start justify-between gap-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800"
        >
            <div class="flex min-w-0 items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16v-4m0-4h.01M22 12a10 10 0 11-20 0 10 10 0 0120 0z" />
                </svg>

                <p class="break-words">{{ session('info') }}</p>
            </div>

            <button
                type="button"
                @click="show = false"
                class="shrink-0 rounded-md p-1 text-blue-700 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
                aria-label="Dismiss notification"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition
            role="alert"
            aria-live="assertive"
            class="flex items-start justify-between gap-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
        >
            <div class="min-w-0">
                <div class="flex items-center gap-2 font-semibold">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 2.57h16.94A2 2 0 0022.18 18L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>

                    Please correct the following errors:
                </div>

                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li class="break-words">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>

            <button
                type="button"
                @click="show = false"
                class="shrink-0 rounded-md p-1 text-red-700 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500"
                aria-label="Dismiss validation errors"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

</div>
