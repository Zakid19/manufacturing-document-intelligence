
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Correct Extraction Data
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Document {{ $document->document_code }}
                    · Version {{ $extraction->extraction_version }}
                </p>
            </div>

            <a
                href="{{ route('documents.show', $document) }}"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
                Back to Document
            </a>
        </div>
    </x-slot>

    @php
        $items = old(
            'items',
            $extraction->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])->values()->all()
        );

        $numericItemKeys = array_filter(
            array_keys($items),
            fn ($key) => is_numeric($key)
        );

        $nextItemIndex = count($numericItemKeys)
            ? max(array_map('intval', $numericItemKeys)) + 1
            : 0;

        $dateValue = fn ($value) => $value
            ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d')
            : '';
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if ($errors->has('extraction'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first('extraction') }}
                </div>
            @endif

            @if ($errors->has('extraction_id'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first('extraction_id') }}
                </div>
            @endif

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <h3 class="font-semibold text-amber-900">
                    Manual Correction
                </h3>

                <p class="mt-1 text-sm text-amber-800">
                    Perubahan akan disimpan sebagai versi baru. Data extraction
                    sebelumnya tidak akan ditimpa. Pastikan setiap nilai sudah
                    diperiksa terhadap dokumen PDF sumber.
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('documents.extractions.update', [$document, $extraction]) }}"
                class="space-y-6"
                id="correction-form"
            >
                @csrf
                @method('PUT')

                <input
                    type="hidden"
                    name="extraction_id"
                    value="{{ $extraction->id }}"
                >

                {{-- Document Header --}}
                <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="font-semibold text-gray-800">
                            Document Header Information
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Correct the extracted document information.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">

                        <div>
                            <label for="document_number" class="mb-1 block text-sm font-medium text-gray-700">
                                Document Number
                            </label>
                            <input
                                id="document_number"
                                name="document_number"
                                type="text"
                                maxlength="150"
                                value="{{ old('document_number', $extraction->document_number) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('document_number')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="document_date" class="mb-1 block text-sm font-medium text-gray-700">
                                Document Date
                            </label>
                            <input
                                id="document_date"
                                name="document_date"
                                type="date"
                                value="{{ old('document_date', $dateValue($extraction->document_date)) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('document_date')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="supplier_name" class="mb-1 block text-sm font-medium text-gray-700">
                                Supplier Name
                            </label>
                            <input
                                id="supplier_name"
                                name="supplier_name"
                                type="text"
                                maxlength="255"
                                value="{{ old('supplier_name', $extraction->supplier_name) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('supplier_name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="buyer_name" class="mb-1 block text-sm font-medium text-gray-700">
                                Buyer Name
                            </label>
                            <input
                                id="buyer_name"
                                name="buyer_name"
                                type="text"
                                maxlength="255"
                                value="{{ old('buyer_name', $extraction->buyer_name) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('buyer_name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="supplier_address" class="mb-1 block text-sm font-medium text-gray-700">
                                Supplier Address
                            </label>
                            <textarea
                                id="supplier_address"
                                name="supplier_address"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >{{ old('supplier_address', $extraction->supplier_address) }}</textarea>
                            @error('supplier_address')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="buyer_address" class="mb-1 block text-sm font-medium text-gray-700">
                                Buyer Address
                            </label>
                            <textarea
                                id="buyer_address"
                                name="buyer_address"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >{{ old('buyer_address', $extraction->buyer_address) }}</textarea>
                            @error('buyer_address')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="currency_code" class="mb-1 block text-sm font-medium text-gray-700">
                                Currency Code
                            </label>
                            <input
                                id="currency_code"
                                name="currency_code"
                                type="text"
                                maxlength="3"
                                placeholder="USD"
                                value="{{ old('currency_code', $extraction->currency_code) }}"
                                class="w-full rounded-lg border-gray-300 text-sm uppercase shadow-sm"
                            >
                            @error('currency_code')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="subtotal" class="mb-1 block text-sm font-medium text-gray-700">
                                Subtotal
                            </label>
                            <input
                                id="subtotal"
                                name="subtotal"
                                type="number"
                                min="0"
                                step="0.0001"
                                value="{{ old('subtotal', $extraction->subtotal) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('subtotal')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tax_amount" class="mb-1 block text-sm font-medium text-gray-700">
                                Tax Amount
                            </label>
                            <input
                                id="tax_amount"
                                name="tax_amount"
                                type="number"
                                min="0"
                                step="0.0001"
                                value="{{ old('tax_amount', $extraction->tax_amount) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('tax_amount')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="total_amount" class="mb-1 block text-sm font-medium text-gray-700">
                                Total Amount
                            </label>
                            <input
                                id="total_amount"
                                name="total_amount"
                                type="number"
                                min="0"
                                step="0.0001"
                                value="{{ old('total_amount', $extraction->total_amount) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('total_amount')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="due_date" class="mb-1 block text-sm font-medium text-gray-700">
                                Due Date
                            </label>
                            <input
                                id="due_date"
                                name="due_date"
                                type="date"
                                value="{{ old('due_date', $dateValue($extraction->due_date)) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('due_date')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="expected_delivery_date" class="mb-1 block text-sm font-medium text-gray-700">
                                Expected Delivery Date
                            </label>
                            <input
                                id="expected_delivery_date"
                                name="expected_delivery_date"
                                type="date"
                                value="{{ old('expected_delivery_date', $dateValue($extraction->expected_delivery_date)) }}"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >
                            @error('expected_delivery_date')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="payment_terms" class="mb-1 block text-sm font-medium text-gray-700">
                                Payment Terms
                            </label>
                            <textarea
                                id="payment_terms"
                                name="payment_terms"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                            >{{ old('payment_terms', $extraction->payment_terms) }}</textarea>
                            @error('payment_terms')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </section>

                {{-- Line Items --}}
                <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-6 py-4">
                        <div>
                            <h3 class="font-semibold text-gray-800">
                                Line Items
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Add, remove, or correct extracted item rows.
                            </p>
                        </div>

                        <button
                            type="button"
                            id="add-item"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                        >
                            Add Line Item
                        </button>
                    </div>

                    <div class="space-y-4 p-6">
                        <div id="items-container" class="space-y-4">
                            @foreach ($items as $index => $item)
                                <div class="item-row rounded-lg border border-gray-200 p-4">
                                    <div class="mb-4 flex items-center justify-between">
                                        <h4 class="item-title text-sm font-semibold text-gray-700">
                                            Line Item {{ $loop->iteration }}
                                        </h4>

                                        <button
                                            type="button"
                                            class="remove-item text-sm font-medium text-red-600 hover:text-red-800"
                                        >
                                            Remove
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                                        <div class="lg:col-span-2">
                                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                                Description
                                            </label>
                                            <input
                                                type="text"
                                                name="items[{{ $index }}][description]"
                                                value="{{ $item['description'] ?? '' }}"
                                                maxlength="10000"
                                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                            >
                                            @error("items.$index.description")
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                                Quantity
                                            </label>
                                            <input
                                                type="number"
                                                name="items[{{ $index }}][quantity]"
                                                value="{{ $item['quantity'] ?? '' }}"
                                                min="0"
                                                step="0.0001"
                                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                            >
                                            @error("items.$index.quantity")
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                                Unit
                                            </label>
                                            <input
                                                type="text"
                                                name="items[{{ $index }}][unit]"
                                                value="{{ $item['unit'] ?? '' }}"
                                                maxlength="50"
                                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                            >
                                            @error("items.$index.unit")
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                                Unit Price
                                            </label>
                                            <input
                                                type="number"
                                                name="items[{{ $index }}][unit_price]"
                                                value="{{ $item['unit_price'] ?? '' }}"
                                                min="0"
                                                step="0.0001"
                                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                            >
                                            @error("items.$index.unit_price")
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-gray-600">
                                                Line Total
                                            </label>
                                            <input
                                                type="number"
                                                name="items[{{ $index }}][line_total]"
                                                value="{{ $item['line_total'] ?? '' }}"
                                                min="0"
                                                step="0.0001"
                                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                            >
                                            @error("items.$index.line_total")
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <p
                            id="empty-items-message"
                            class="{{ count($items) ? 'hidden' : '' }} rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500"
                        >
                            No line items. Click "Add Line Item" to add one.
                        </p>

                        @error('items')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        <p id="items-limit-message" class="hidden text-sm text-red-600">
                            Maksimal 500 line items dalam satu dokumen.
                        </p>
                    </div>
                </section>

                {{-- Actions --}}
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a
                        href="{{ route('documents.show', $document) }}"
                        class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Save Correction
                    </button>
                </div>
            </form>
        </div>
    </div>

    <template id="item-template">
        <div class="item-row rounded-lg border border-gray-200 p-4">
            <div class="mb-4 flex items-center justify-between">
                <h4 class="item-title text-sm font-semibold text-gray-700">
                    Line Item
                </h4>

                <button
                    type="button"
                    class="remove-item text-sm font-medium text-red-600 hover:text-red-800"
                >
                    Remove
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-600">
                        Description
                    </label>
                    <input
                        type="text"
                        name="items[__INDEX__][description]"
                        maxlength="10000"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                    >
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">
                        Quantity
                    </label>
                    <input
                        type="number"
                        name="items[__INDEX__][quantity]"
                        min="0"
                        step="0.0001"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                    >
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">
                        Unit
                    </label>
                    <input
                        type="text"
                        name="items[__INDEX__][unit]"
                        maxlength="50"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                    >
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">
                        Unit Price
                    </label>
                    <input
                        type="number"
                        name="items[__INDEX__][unit_price]"
                        min="0"
                        step="0.0001"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                    >
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">
                        Line Total
                    </label>
                    <input
                        type="number"
                        name="items[__INDEX__][line_total]"
                        min="0"
                        step="0.0001"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                    >
                </div>
            </div>
        </div>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('items-container');
            const template = document.getElementById('item-template');
            const addButton = document.getElementById('add-item');
            const emptyMessage = document.getElementById('empty-items-message');
            const limitMessage = document.getElementById('items-limit-message');

            let nextIndex = {{ $nextItemIndex }};

            function refreshItems() {
                const rows = container.querySelectorAll('.item-row');
                const count = rows.length;
                const limitReached = count >= 500;

                rows.forEach((row, index) => {
                    const title = row.querySelector('.item-title');

                    if (title) {
                        title.textContent = `Line Item ${index + 1}`;
                    }
                });

                emptyMessage.classList.toggle('hidden', count > 0);
                limitMessage.classList.toggle('hidden', !limitReached);
                addButton.disabled = limitReached;

                addButton.classList.toggle('opacity-50', limitReached);
                addButton.classList.toggle('cursor-not-allowed', limitReached);
            }

            addButton.addEventListener('click', function () {
                if (container.querySelectorAll('.item-row').length >= 500) {
                    refreshItems();
                    return;
                }

                const html = template.innerHTML.replaceAll(
                    '__INDEX__',
                    String(nextIndex++)
                );

                container.insertAdjacentHTML('beforeend', html);

                refreshItems();
            });

            container.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-item');

                if (!button) {
                    return;
                }

                button.closest('.item-row').remove();

                refreshItems();
            });

            refreshItems();
        });
    </script>
</x-app-layout>
