<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Document Types
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Kelola jenis dokumen yang dapat diproses sistem.
                </p>
            </div>

            <a
                href="{{ route('document-types.create') }}"
                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
            >
                Tambah Document Type
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden rounded-xl bg-white shadow-sm">

                <div class="border-b border-gray-200 p-6">
                    <form
                        action="{{ route('document-types.index') }}"
                        method="GET"
                        class="grid grid-cols-1 gap-4 md:grid-cols-3"
                    >
                        <div class="md:col-span-2">
                            <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                                Cari Document Type
                            </label>

                            <input
                                type="text"
                                name="search"
                                id="search"
                                value="{{ request('search') }}"
                                placeholder="Kode atau nama dokumen..."
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div>
                            <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                                Status
                            </label>

                            <select
                                name="status"
                                id="status"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Semua Status</option>

                                <option
                                    value="active"
                                    @selected(request('status') === 'active')
                                >
                                    Aktif
                                </option>

                                <option
                                    value="inactive"
                                    @selected(request('status') === 'inactive')
                                >
                                    Nonaktif
                                </option>
                            </select>
                        </div>

                        <div class="flex gap-2 md:col-span-3">
                            <button
                                type="submit"
                                class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900"
                            >
                                Terapkan Filter
                            </button>

                            <a
                                href="{{ route('document-types.index') }}"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Kode
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Nama
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Deskripsi
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($documentTypes as $documentType)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="font-mono text-sm font-semibold text-gray-800">
                                            {{ $documentType->code }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                        {{ $documentType->name }}
                                    </td>

                                    <td class="max-w-sm px-6 py-4 text-sm text-gray-500">
                                        {{ $documentType->description ?: '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($documentType->is_active)
                                            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <a
                                                href="{{ route('document-types.edit', $documentType) }}"
                                                class="rounded-md border border-indigo-200 px-3 py-1.5 text-sm font-medium text-indigo-700 hover:bg-indigo-50"
                                            >
                                                Edit
                                            </a>

                                            @if ($documentType->is_active)
                                                <form
                                                    action="{{ route('document-types.deactivate', $documentType) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Nonaktifkan jenis dokumen ini?')"
                                                >
                                                    @csrf

                                                    <button
                                                        type="submit"
                                                        class="rounded-md border border-red-200 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50"
                                                    >
                                                        Nonaktifkan
                                                    </button>
                                                </form>
                                            @else
                                                <form
                                                    action="{{ route('document-types.activate', $documentType) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Aktifkan kembali jenis dokumen ini?')"
                                                >
                                                    @csrf

                                                    <button
                                                        type="submit"
                                                        class="rounded-md border border-green-200 px-3 py-1.5 text-sm font-medium text-green-700 hover:bg-green-50"
                                                    >
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">
                                        Belum ada jenis dokumen.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $documentTypes->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
