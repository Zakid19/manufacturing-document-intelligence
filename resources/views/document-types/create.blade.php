
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">
                Tambah Document Type
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Tambahkan jenis dokumen baru ke dalam sistem.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-xl bg-white shadow-sm">

                <div class="border-b border-gray-200 px-6 py-5">
                    <h3 class="font-semibold text-gray-800">
                        Informasi Document Type
                    </h3>
                </div>

                <form action="{{ route('document-types.store') }}" method="POST">
                    @csrf

                    <div class="p-6">
                        @include('document-types._form')
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4 sm:flex-row sm:justify-end">
                        <a
                            href="{{ route('document-types.index') }}"
                            class="inline-flex justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-white"
                        >
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="inline-flex justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                        >
                            Simpan Document Type
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
