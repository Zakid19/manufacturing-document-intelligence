<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    User Management
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Kelola akun pengguna dan hak akses sistem.
                </p>
            </div>

            @can('create', App\Models\User::class)
                <a
                    href="{{ route('users.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    Tambah User
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">Terjadi kesalahan:</p>

                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                <div class="border-b border-gray-200 p-6">
                    <form
                        action="{{ route('users.index') }}"
                        method="GET"
                        class="grid grid-cols-1 gap-4 md:grid-cols-4"
                    >
                        <div class="md:col-span-2">
                            <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                                Cari pengguna
                            </label>

                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Nama atau email..."
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                        </div>

                        <div>
                            <label for="role" class="mb-1 block text-sm font-medium text-gray-700">
                                Filter Role
                            </label>

                            <select
                                id="role"
                                name="role"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Semua Role</option>

                                @foreach ($roles as $role)
                                    <option
                                        value="{{ $role->name }}"
                                        @selected(request('role') === $role->name)
                                    >
                                        {{ ucfirst(str_replace('_', ' ', $role->name)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                                Status Akun
                            </label>

                            <select
                                id="status"
                                name="status"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Semua Status</option>
                                <option value="active" @selected(request('status') === 'active')>
                                    Aktif
                                </option>
                                <option value="inactive" @selected(request('status') === 'inactive')>
                                    Nonaktif
                                </option>
                            </select>
                        </div>

                        <div class="flex flex-wrap gap-2 md:col-span-4">
                            <button
                                type="submit"
                                class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900"
                            >
                                Terapkan Filter
                            </button>

                            <a
                                href="{{ route('users.index') }}"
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
                                    Pengguna
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Role
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status
                                </th>

                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Bergabung
                                </th>

                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($users as $user)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="font-medium text-gray-900">
                                            {{ $user->name }}
                                        </div>

                                        <div class="text-sm text-gray-500">
                                            {{ $user->email }}
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($user->getRoleNames() as $roleName)
                                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                                    {{ ucfirst(str_replace('_', ' ', $roleName)) }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-gray-400">
                                                    Belum ada role
                                                </span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($user->is_active)
                                            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {{ $user->created_at?->format('d M Y') ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            @can('update', $user)
                                                <a
                                                    href="{{ route('users.edit', $user) }}"
                                                    class="rounded-md border border-indigo-200 px-3 py-1.5 font-medium text-indigo-700 hover:bg-indigo-50"
                                                >
                                                    Edit
                                                </a>
                                            @endcan

                                            @if ($user->is_active)
                                                @can('deactivate', $user)
                                                    <form
                                                        action="{{ route('users.deactivate', $user) }}"
                                                        method="POST"
                                                        onsubmit="return confirm('Nonaktifkan akun {{ $user->name }}?')"
                                                    >
                                                        @csrf

                                                        <button
                                                            type="submit"
                                                            class="rounded-md border border-red-200 px-3 py-1.5 font-medium text-red-700 hover:bg-red-50"
                                                        >
                                                            Nonaktifkan
                                                        </button>
                                                    </form>
                                                @endcan
                                            @else
                                                @can('update', $user)
                                                    <form
                                                        action="{{ route('users.activate', $user) }}"
                                                        method="POST"
                                                        onsubmit="return confirm('Aktifkan kembali akun {{ $user->name }}?')"
                                                    >
                                                        @csrf

                                                        <button
                                                            type="submit"
                                                            class="rounded-md border border-green-200 px-3 py-1.5 font-medium text-green-700 hover:bg-green-50"
                                                        >
                                                            Aktifkan
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">
                                        Tidak ada pengguna yang ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
