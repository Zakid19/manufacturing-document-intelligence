
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">
                Upload Document
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Unggah Commercial Invoice atau Purchase Order dalam format PDF.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Upload Success --}}
            @if (session('success'))
                <div
                    class="rounded-xl border border-green-200 bg-green-50 p-5"
                    role="status"
                >
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700">
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold text-green-900">
                                Upload Successful
                            </h3>

                            <p class="mt-1 text-sm text-green-800">
                                {{ session('success') }}
                            </p>

                            @if (session('uploaded_document_code'))
                                <p class="mt-2 text-sm font-semibold text-green-900">
                                    Document Code:
                                    {{ session('uploaded_document_code') }}
                                </p>
                            @endif

                            @if (session('uploaded_document_id'))
                                <a
                                    href="{{ route('documents.show', session('uploaded_document_id')) }}"
                                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800"
                                >
                                    View Document Detail

                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5l7 7-7 7"
                                        />
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- Validation Errors --}}
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-5">
                    <h3 class="font-semibold text-red-900">
                        Upload Failed
                    </h3>

                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-800">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Upload Form --}}
            <div class="overflow-hidden rounded-xl bg-white shadow-sm">

                <div class="border-b border-gray-200 px-6 py-5">
                    <h3 class="font-semibold text-gray-800">
                        Document Information
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Lengkapi informasi dokumen sebelum mengunggah file.
                    </p>
                </div>

                <form
                    id="document-upload-form"
                    action="{{ route('documents.store') }}"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    @csrf

                    <div class="space-y-6 p-6">

                        {{-- Document Type --}}
                        <div>
                            <label
                                for="document_type_id"
                                class="mb-2 block text-sm font-medium text-gray-700"
                            >
                                Document Type
                                <span class="text-red-500">*</span>
                            </label>

                            <select
                                name="document_type_id"
                                id="document_type_id"
                                required
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">
                                    Select document type
                                </option>

                                @foreach ($documentTypes as $documentType)
                                    <option
                                        value="{{ $documentType->id }}"
                                        @selected(
                                            (string) old('document_type_id') ===
                                            (string) $documentType->id
                                        )
                                    >
                                        {{ $documentType->name }}
                                    </option>
                                @endforeach
                            </select>

                            @error('document_type_id')
                                <p class="mt-2 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- PDF File --}}
                        <div>
                            <label
                                for="file"
                                class="mb-2 block text-sm font-medium text-gray-700"
                            >
                                PDF Document
                                <span class="text-red-500">*</span>
                            </label>

                            <div class="rounded-xl border-2 border-dashed border-gray-300 p-5 transition hover:border-indigo-400">
                                <input
                                    type="file"
                                    name="file"
                                    id="file"
                                    accept=".pdf,application/pdf"
                                    required
                                    class="block w-full cursor-pointer text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                >

                                <div
                                    id="selected-file-information"
                                    class="mt-4 hidden rounded-lg bg-gray-50 p-4"
                                >
                                    <div class="flex items-start gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600">
                                            <svg
                                                class="h-6 w-6"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="1.7"
                                                    d="M7 3.75h7l5 5v11.5A.75.75 0 0118.25 21h-11.5a.75.75 0 01-.75-.75V4.5A.75.75 0 016.75 3.75z"
                                                />
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="1.7"
                                                    d="M14 3.75V9h5M8.5 14h7M8.5 17h5"
                                                />
                                            </svg>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <p
                                                id="selected-file-name"
                                                class="break-all text-sm font-semibold text-gray-800"
                                            ></p>

                                            <p
                                                id="selected-file-size"
                                                class="mt-1 text-xs text-gray-500"
                                            ></p>
                                        </div>

                                        <button
                                            type="button"
                                            id="remove-selected-file"
                                            class="text-sm font-medium text-red-600 hover:text-red-800"
                                        >
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            </div>

                            @error('file')
                                <p class="mt-2 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror

                            <p class="mt-2 text-xs text-gray-500">
                                Format PDF saja. Ukuran maksimal 10 MB.
                            </p>

                            <p
                                id="client-file-error"
                                class="mt-2 hidden text-sm text-red-600"
                                role="alert"
                            ></p>
                        </div>

                        {{-- Upload Information --}}
                        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                            <h4 class="text-sm font-semibold text-blue-900">
                                Before You Upload
                            </h4>

                            <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-blue-800">
                                <li>Pastikan file merupakan dokumen PDF.</li>
                                <li>Pastikan isi dokumen dapat dibaca dengan jelas.</li>
                                <li>Gunakan document type yang sesuai.</li>
                                <li>File akan disimpan di private storage.</li>
                                <li>Document Code dibuat otomatis oleh sistem.</li>
                            </ul>
                        </div>

                        {{-- No Active Document Types --}}
                        @if ($documentTypes->isEmpty())
                            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">
                                Belum ada Document Type aktif. Hubungi Administrator.
                            </div>
                        @endif

                        {{-- Upload Progress Feedback --}}
                        <div
                            id="upload-submitting-message"
                            class="hidden rounded-lg border border-indigo-200 bg-indigo-50 p-4"
                            role="status"
                            aria-live="polite"
                        >
                            <div class="flex items-center gap-3">
                                <svg
                                    class="h-5 w-5 animate-spin text-indigo-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    />
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                    />
                                </svg>

                                <div>
                                    <p class="text-sm font-semibold text-indigo-900">
                                        Uploading document...
                                    </p>

                                    <p class="mt-1 text-xs text-indigo-700">
                                        Mohon tunggu dan jangan tutup halaman ini.
                                    </p>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Form Actions --}}
                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4 sm:flex-row sm:justify-between">

                        <a
                            href="{{ route('documents.index') }}"
                            class="inline-flex justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-white"
                        >
                            Back to Documents
                        </a>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row">
                            <button
                                type="reset"
                                id="reset-upload-form"
                                class="inline-flex justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-white"
                            >
                                Reset
                            </button>

                            <button
                                type="submit"
                                id="upload-submit-button"
                                @disabled($documentTypes->isEmpty())
                                class="inline-flex justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span id="upload-button-label">
                                    Upload Document
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h3 class="text-sm font-semibold text-gray-800">
                    What happens after upload?
                </h3>

                <ol class="mt-3 space-y-3 text-sm text-gray-600">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                            1
                        </span>
                        <span>
                            Sistem menyimpan PDF dan membuat document record.
                        </span>
                    </li>

                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                            2
                        </span>
                        <span>
                            Buka detail dokumen untuk melihat status dan memulai pemrosesan AI.
                        </span>
                    </li>

                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                            3
                        </span>
                        <span>
                            Sistem menampilkan hasil extraction atau informasi kegagalan pemrosesan.
                        </span>
                    </li>
                </ol>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('document-upload-form');
            const fileInput = document.getElementById('file');
            const fileInformation = document.getElementById('selected-file-information');
            const fileName = document.getElementById('selected-file-name');
            const fileSize = document.getElementById('selected-file-size');
            const fileError = document.getElementById('client-file-error');
            const removeFileButton = document.getElementById('remove-selected-file');
            const submitButton = document.getElementById('upload-submit-button');
            const submitLabel = document.getElementById('upload-button-label');
            const submittingMessage = document.getElementById('upload-submitting-message');
            const resetButton = document.getElementById('reset-upload-form');

            const maximumFileSize = 10 * 1024 * 1024;
            let isSubmitting = false;

            function formatFileSize(bytes) {
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function clearFileError() {
                fileError.textContent = '';
                fileError.classList.add('hidden');
            }

            function resetSelectedFile() {
                fileInput.value = '';
                fileInformation.classList.add('hidden');
                fileName.textContent = '';
                fileSize.textContent = '';
                clearFileError();
            }

            fileInput.addEventListener('change', function () {
                clearFileError();

                const file = this.files[0];

                if (!file) {
                    fileInformation.classList.add('hidden');
                    return;
                }

                const isPdf = file.type === 'application/pdf'
                    || file.name.toLowerCase().endsWith('.pdf');

                if (!isPdf) {
                    resetSelectedFile();
                    fileError.textContent = 'File harus berformat PDF.';
                    fileError.classList.remove('hidden');
                    return;
                }

                if (file.size > maximumFileSize) {
                    resetSelectedFile();
                    fileError.textContent = 'Ukuran file melebihi batas maksimal 10 MB.';
                    fileError.classList.remove('hidden');
                    return;
                }

                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);
                fileInformation.classList.remove('hidden');
            });

            removeFileButton.addEventListener('click', resetSelectedFile);

            resetButton.addEventListener('click', function () {
                window.setTimeout(function () {
                    resetSelectedFile();
                }, 0);
            });

            form.addEventListener('submit', function (event) {
                if (isSubmitting) {
                    event.preventDefault();
                    return;
                }

                const file = fileInput.files[0];

                if (!file) {
                    event.preventDefault();
                    fileError.textContent = 'Pilih file PDF terlebih dahulu.';
                    fileError.classList.remove('hidden');
                    return;
                }

                const isPdf = file.type === 'application/pdf'
                    || file.name.toLowerCase().endsWith('.pdf');

                if (!isPdf || file.size > maximumFileSize) {
                    event.preventDefault();
                    fileError.textContent = !isPdf
                        ? 'File harus berformat PDF.'
                        : 'Ukuran file melebihi batas maksimal 10 MB.';
                    fileError.classList.remove('hidden');
                    return;
                }

                isSubmitting = true;
                submitButton.disabled = true;
                resetButton.disabled = true;

                submitButton.classList.add('opacity-70', 'cursor-not-allowed');
                resetButton.classList.add('opacity-50', 'cursor-not-allowed');

                submitLabel.textContent = 'Uploading...';
                submittingMessage.classList.remove('hidden');
            });
        });
    </script>
</x-app-layout>
