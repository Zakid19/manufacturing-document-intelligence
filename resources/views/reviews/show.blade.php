
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Document Review
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Review document extraction and make an approval decision.
                </p>
            </div>

            <a
                href="{{ route('reviews.index') }}"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
                Back to Review Queue
            </a>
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

            {{-- Review Summary --}}
            <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ $document->document_code }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ $document->documentType->name ?? 'Unknown document type' }}
                        </p>

                        <p class="mt-1 text-sm text-gray-700">
                            {{ $document->file->original_filename ?? 'File unavailable' }}
                        </p>
                    </div>

                    @if ($review->status === 'pending')
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                            Pending
                        </span>
                    @elseif ($review->status === 'approved')
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                            Approved
                        </span>
                    @else
                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                            Rejected
                        </span>
                    @endif
                </div>

                <div class="mt-6 grid grid-cols-1 gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500">Review Round</p>
                        <p class="mt-1 text-sm font-semibold text-gray-900">
                            #{{ $review->review_round }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Submitted By</p>
                        <p class="mt-1 text-sm font-medium text-gray-900">
                            {{ $review->submitter->name ?? '-' }}
                        </p>
                        <p class="text-xs text-gray-500">
                            {{ $review->submitter->email ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Submitted At</p>
                        <p class="mt-1 text-sm text-gray-900">
                            {{ $review->submitted_at?->format('d M Y H:i') ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Assigned Manager</p>
                        <p class="mt-1 text-sm font-medium text-gray-900">
                            {{ $review->assignee->name ?? 'Not assigned' }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap gap-3 border-t border-gray-100 pt-5">
                    <a
                        href="{{ route('documents.show', $document) }}"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        View Document
                    </a>

                    <a
                        href="{{ route('documents.download', $document) }}"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Download Original PDF
                    </a>
                </div>
            </section>

            {{-- Approval Result --}}
            @if ($review->approval)
                <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">
                        Review Decision
                    </h3>

                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-medium text-gray-500">Decision</p>
                            <p class="mt-1 text-sm font-semibold {{ $review->approval->decision === 'approved' ? 'text-green-700' : 'text-red-700' }}">
                                {{ ucfirst($review->approval->decision) }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-gray-500">Reviewed By</p>
                            <p class="mt-1 text-sm text-gray-900">
                                {{ $review->approval->reviewer->name ?? '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-gray-500">Decision Date</p>
                            <p class="mt-1 text-sm text-gray-900">
                                {{ $review->approval->decided_at?->format('d M Y H:i') ?? '-' }}
                            </p>
                        </div>
                    </div>

                    @if ($review->approval->reason)
                        <div class="mt-5 rounded-lg bg-gray-50 p-4">
                            <p class="text-xs font-semibold text-gray-500">
                                Rejection Reason
                            </p>
                            <p class="mt-2 whitespace-pre-line text-sm text-gray-800">{{ $review->approval->reason }}</p>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Verified Snapshot --}}
            @if ($review->approval?->decision === 'approved')
                <section class="rounded-xl border border-green-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-900">
                                Verified Document Snapshot
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                This is the approved, immutable data snapshot created from the reviewed extraction.
                            </p>
                        </div>

                        @if ($verifiedSnapshot)
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                                Verified
                            </span>
                        @endif
                    </div>

                    @if ($verifiedSnapshot)
                        <div class="mt-5 grid grid-cols-1 gap-4 border-t border-gray-100 pt-5 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <p class="text-xs font-medium text-gray-500">Snapshot Version</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    #{{ $verifiedSnapshot->snapshot_version }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Document Number</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->document_number ?: '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Document Date</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->document_date?->format('d M Y') ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Supplier</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->supplier_name ?: '-' }}
                                </p>
                                @if ($verifiedSnapshot->supplier_address)
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $verifiedSnapshot->supplier_address }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Buyer</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->buyer_name ?: '-' }}
                                </p>
                                @if ($verifiedSnapshot->buyer_address)
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $verifiedSnapshot->buyer_address }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Currency</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->currency_code ?: '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Subtotal</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->subtotal ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Tax Amount</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->tax_amount ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Total Amount</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    {{ $verifiedSnapshot->total_amount ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Due Date</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->due_date?->format('d M Y') ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Expected Delivery</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->expected_delivery_date?->format('d M Y') ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium text-gray-500">Payment Terms</p>
                                <p class="mt-1 text-sm text-gray-900">
                                    {{ $verifiedSnapshot->payment_terms ?: '-' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-6 border-t border-gray-100 pt-5">
                            <h4 class="font-semibold text-gray-900">
                                Verified Line Items
                            </h4>

                            @if ($verifiedSnapshot->items->isNotEmpty())
                                <div class="mt-3 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left font-semibold text-gray-600">#</th>
                                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Description</th>
                                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Quantity</th>
                                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Unit</th>
                                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Unit Price</th>
                                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Line Total</th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-gray-100 bg-white">
                                            @foreach ($verifiedSnapshot->items as $item)
                                                <tr>
                                                    <td class="px-4 py-3 text-gray-700">
                                                        {{ $item->line_number }}
                                                    </td>
                                                    <td class="px-4 py-3 text-gray-900">
                                                        {{ $item->description }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right text-gray-700">
                                                        {{ $item->quantity ?? '-' }}
                                                    </td>
                                                    <td class="px-4 py-3 text-gray-700">
                                                        {{ $item->unit ?: '-' }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right text-gray-700">
                                                        {{ $item->unit_price ?? '-' }}
                                                    </td>
                                                    <td class="px-4 py-3 text-right font-medium text-gray-900">
                                                        {{ $item->line_total ?? '-' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="mt-3 text-sm text-gray-500">
                                    No verified line items are available for this snapshot.
                                </p>
                            @endif
                        </div>
                    @else
                        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                            The review is approved, but its verified snapshot could not be loaded. Please check the approval and snapshot records.
                        </div>
                    @endif
                </section>
            @endif

            {{-- PDF Preview --}}
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h3 class="font-semibold text-gray-900">
                        Original Document Preview
                    </h3>
                </div>

                <div class="bg-gray-100 p-2">
                    <iframe
                        src="{{ route('documents.preview', $document) }}"
                        title="Original document PDF preview"
                        class="h-[650px] w-full rounded-lg bg-white"
                    ></iframe>
                </div>
            </section>

            {{-- Extraction Data --}}
            <section class="space-y-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">
                        Reviewed Extraction Data
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Version {{ $extraction->extraction_version }}
                        · {{ ucfirst($extraction->extraction_source) }}
                    </p>
                </div>

                @include('documents.partials.extraction-viewer', [
                    'document' => $document,
                    'extraction' => $extraction,
                ])
            </section>

            {{-- Decision Actions --}}
            @if (
                $review->status === 'pending'
                && $document->status === 'pending_review'
                && (int) $review->assigned_to === (int) auth()->id()
            )
                <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="font-semibold text-gray-900">
                        Make Review Decision
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Review the original document and extracted data carefully before making a decision.
                    </p>

                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">

                        @can('reviews.approve')
                            <div class="rounded-lg border border-green-200 p-5">
                                <h4 class="font-semibold text-green-800">
                                    Approve Document
                                </h4>

                                <p class="mt-1 text-sm text-gray-600">
                                    Confirm that the extracted information is acceptable.
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route('reviews.approve', $review) }}"
                                    class="mt-5"
                                    onsubmit="return confirm('Are you sure you want to approve this document?');"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="w-full rounded-lg bg-green-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-700"
                                    >
                                        Approve Document
                                    </button>
                                </form>
                            </div>
                        @endcan

                        @can('reviews.reject')
                            <div class="rounded-lg border border-red-200 p-5">
                                <h4 class="font-semibold text-red-800">
                                    Reject Document
                                </h4>

                                <p class="mt-1 text-sm text-gray-600">
                                    Provide a clear reason so Staff can make the required corrections.
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route('reviews.reject', $review) }}"
                                    class="mt-5 space-y-3"
                                    onsubmit="return confirm('Are you sure you want to reject this document?');"
                                >
                                    @csrf

                                    <div>
                                        <label
                                            for="reason"
                                            class="mb-1 block text-sm font-medium text-gray-700"
                                        >
                                            Rejection Reason
                                        </label>

                                        <textarea
                                            id="reason"
                                            name="reason"
                                            rows="4"
                                            required
                                            minlength="5"
                                            maxlength="5000"
                                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-red-500 focus:ring-red-500"
                                            placeholder="Explain why this document is being rejected..."
                                        >{{ old('reason') }}</textarea>

                                        @error('reason')
                                            <p class="mt-1 text-sm text-red-600">
                                                {{ $message }}
                                            </p>
                                        @enderror
                                    </div>

                                    <button
                                        type="submit"
                                        class="w-full rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700"
                                    >
                                        Reject Document
                                    </button>
                                </form>
                            </div>
                        @endcan
                    </div>
                </section>
            @elseif ($review->status === 'pending')
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    This review is pending but is not assigned to your account. You cannot make a decision.
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
