<div class="space-y-6">

    <div>
        <label for="code" class="mb-1 block text-sm font-medium text-gray-700">
            Document Code
        </label>

        <input
            type="text"
            name="code"
            id="code"
            value="{{ old('code', $documentType->code ?? '') }}"
            required
            maxlength="50"
            pattern="[A-Za-z0-9_]+"
            placeholder="COMMERCIAL_INVOICE"
            class="w-full rounded-lg border-gray-300 font-mono text-sm uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        <p class="mt-1 text-xs text-gray-500">
            Gunakan huruf, angka, dan underscore. Contoh: PURCHASE_ORDER.
        </p>

        @error('code')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="name" class="mb-1 block text-sm font-medium text-gray-700">
            Document Name
        </label>

        <input
            type="text"
            name="name"
            id="name"
            value="{{ old('name', $documentType->name ?? '') }}"
            required
            maxlength="100"
            placeholder="Commercial Invoice"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="mb-1 block text-sm font-medium text-gray-700">
            Description
        </label>

        <textarea
            name="description"
            id="description"
            rows="4"
            maxlength="1000"
            placeholder="Deskripsi jenis dokumen..."
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >{{ old('description', $documentType->description ?? '') }}</textarea>

        @error('description')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

</div>
