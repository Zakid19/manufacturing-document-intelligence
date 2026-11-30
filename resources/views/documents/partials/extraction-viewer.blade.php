
@php
    use App\Models\Document;

    $formatAmount = fn ($value) => $value !== null
        ? number_format((float) $value, 2)
        : '-';

    $headerFields = [
        'Document Number' => $extraction->document_number,
        'Document Date' => $extraction->document_date?->format('d M Y'),
        'Supplier Name' => $extraction->supplier_name,
        'Supplier Address' => $extraction->supplier_address,
        'Buyer Name' => $extraction->buyer_name,
        'Buyer Address' => $extraction->buyer_address,
        'Currency' => $extraction->currency_code,
        'Subtotal' => $formatAmount($extraction->subtotal),
        'Tax Amount' => $formatAmount($extraction->tax_amount),
        'Total Amount' => $formatAmount($extraction->total_amount),
        'Due Date' => $extraction->due_date?->format('d M Y'),
        'Expected Delivery Date' => $extraction->expected_delivery_date?->format('d M Y'),
        'Payment Terms' => $extraction->payment_terms,
    ];

    $validationClasses = [
        'passed' => 'bg-green-100 text-green-800',
        'warning' => 'bg-yellow-100 text-yellow-800',
        'failed' => 'bg-red-100 text-red-800',
    ];

    $canCorrectExtraction =
        ! in_array($document->status, [
            Document::STATUS_PENDING_REVIEW,
            Document::STATUS_APPROVED,
        ], true);

    $isManualExtraction = $extraction->extraction_source === 'manual';

    $evidenceExtraction = $isManualExtraction
        ? $extraction->basedOnExtraction
        : $extraction;

    if ($evidenceExtraction) {
        $evidenceExtraction->loadMissing('fieldEvidence');
    }
@endphp

<section class="overflow-hidden rounded-xl bg-white shadow-sm">

    {{-- Header --}}
    <div class="border-b border-gray-200 px-6 py-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-800">
                    Extraction Result Viewer
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Structured information extracted from the source document.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-800">
                    Version {{ $extraction->extraction_version }}
                </span>

                <span class="rounded-full px-3 py-1 text-xs font-semibold
                    {{ $isManualExtraction
                        ? 'bg-amber-100 text-amber-800'
                        : 'bg-gray-100 text-gray-700' }}">
                    {{ $isManualExtraction ? 'Manual Correction' : 'AI Extraction' }}
                </span>

                @can('correctExtraction', $document)
                    @if ($canCorrectExtraction)
                        <a
                            href="{{ route('documents.extractions.edit', [$document, $extraction]) }}"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                        >
                            Correct Extraction
                        </a>
                    @endif
                @endcan
            </div>
        </div>

        <div class="mt-3 text-xs text-gray-500">
            Created at:
            {{ $extraction->created_at?->format('d M Y H:i:s') ?? '-' }}

            @if ($extraction->creator)
                · Created by {{ $extraction->creator->name }}
            @endif
        </div>

        @if ($extraction->based_on_extraction_id)
            <div class="mt-3 rounded-lg bg-indigo-50 p-3 text-sm text-indigo-800">
                This version is based on extraction
                <strong>#{{ $extraction->based_on_extraction_id }}</strong>.
                The previous version remains unchanged.
            </div>
        @endif

        @if ($isManualExtraction)
            <div class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                This is a manually corrected version.
                Source evidence remains attached to the original extraction.
            </div>
        @endif
    </div>

    <div class="space-y-7 p-6">

        {{-- Header Fields --}}
        <div>
            <h4 class="mb-4 text-sm font-semibold text-gray-800">
                Document Header Information
            </h4>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                @foreach ($headerFields as $label => $value)
                    <div>
                        <dt class="text-xs font-medium text-gray-500">
                            {{ $label }}
                        </dt>

                        <dd class="mt-1 break-words text-sm font-medium text-gray-900">
                            {{ filled($value) ? $value : '-' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Line Items --}}
        <div>
            <div class="mb-3 flex items-center justify-between">
                <h4 class="text-sm font-semibold text-gray-800">
                    Line Items
                </h4>

                <span class="text-xs text-gray-500">
                    {{ $extraction->items->count() }} item(s)
                </span>
            </div>

            @if ($extraction->items->isNotEmpty())
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">
                                    Line
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">
                                    Description
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">
                                    Quantity
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">
                                    Unit
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">
                                    Unit Price
                                </th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">
                                    Line Total
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($extraction->items->sortBy('line_number') as $item)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                        {{ $item->line_number }}
                                    </td>

                                    <td class="min-w-48 px-4 py-3 text-gray-900">
                                        {{ $item->description ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right text-gray-700">
                                        {{ $item->quantity ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                        {{ $item->unit ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right text-gray-700">
                                        {{ $formatAmount($item->unit_price) }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-gray-900">
                                        {{ $formatAmount($item->line_total) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center">
                    <p class="text-sm text-gray-500">
                        No line items were recorded for this extraction version.
                    </p>
                </div>
            @endif
        </div>

        {{-- Validation Results --}}
        <div>
            <h4 class="mb-3 text-sm font-semibold text-gray-800">
                Validation Results
            </h4>

            @if ($extraction->validations->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($extraction->validations->sortByDesc('validated_at') as $validation)
                        <div class="rounded-lg border border-gray-200 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $validationClasses[$validation->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($validation->status) }}
                                </span>

                                <span class="text-xs text-gray-500">
                                    {{ $validation->validated_at?->format('d M Y H:i:s') ?? '-' }}
                                </span>
                            </div>

                            @if ($validation->summary)
                                <pre class="mt-3 overflow-x-auto whitespace-pre-wrap break-words rounded-lg bg-gray-50 p-3 text-xs text-gray-700">{{ json_encode($validation->summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                    No validation result is available for this extraction version.
                </p>
            @endif
        </div>

        {{-- Field Evidence --}}
        <div>
            <div class="mb-3">
                <h4 class="text-sm font-semibold text-gray-800">
                    Field Evidence
                </h4>

                <p class="mt-1 text-xs text-gray-500">
                    Source references recorded by the extraction process.
                </p>
            </div>

            @if ($isManualExtraction && $evidenceExtraction)
                <p class="mb-3 rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
                    Evidence below belongs to source extraction
                    #{{ $evidenceExtraction->id }}.
                    It is shown for traceability and has not been re-generated
                    for this manual version.
                </p>
            @endif

            @if ($evidenceExtraction && $evidenceExtraction->fieldEvidence->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($evidenceExtraction->fieldEvidence->groupBy('field_path') as $fieldPath => $evidences)
                        <div class="rounded-lg border border-gray-200 p-4">
                            <p class="text-sm font-semibold text-gray-800">
                                {{ $fieldPath }}
                            </p>

                            <div class="mt-3 space-y-3">
                                @foreach ($evidences as $evidence)
                                    <div class="border-l-2 border-indigo-300 pl-3">
                                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                                            <span>
                                                Page: {{ $evidence->page_number ?? '-' }}
                                            </span>
                                        </div>

                                        @if ($evidence->quoted_text)
                                            <p class="mt-1 whitespace-pre-wrap text-sm text-gray-700">
                                                "{{ $evidence->quoted_text }}"
                                            </p>
                                        @else
                                            <p class="mt-1 text-xs italic text-gray-400">
                                                No quoted source text available.
                                            </p>
                                        @endif

                                        @if ($evidence->bounding_box)
                                            <p class="mt-2 break-all text-xs text-gray-400">
                                                Bounding box:
                                                {{ json_encode($evidence->bounding_box) }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                    No source evidence is available for this extraction.
                </p>
            @endif
        </div>

    </div>
</section>
