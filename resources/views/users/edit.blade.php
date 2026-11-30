<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Edit Pengguna
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Perbarui informasi dan hak akses pengguna.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">

            <div class="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Mengelola akun</p>

                        <h3 class="mt-1 text-lg font-semibold text-gray-900">
                            {{ $user->name }}
                        </h3>

                        <p class="text-sm text-gray-500">
                            {{ $user->email }}
                        </p>
                    </div>

                    <div>
                        @if ($user->is_active)
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                Aktif
                            </span>
                        @else
                            <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-medium text-red-700">
                                Nonaktif
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-5">
                    <h3 class="font-semibold text-gray-800">
                        Perbarui Informasi
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Perubahan role akan memengaruhi hak akses pengguna.
                    </p>
                </div>

                <form action="{{ route('users.update', $user) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="space-y-6 p-6">
                        @include('users._form', ['user' => $user])
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4 sm:flex-row sm:justify-end">
                        <a
                            href="{{ route('users.index') }}"
                            class="inline-flex justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-white"
                        >
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="inline-flex justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
