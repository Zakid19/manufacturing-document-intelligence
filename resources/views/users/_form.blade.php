@php
    $isEditing = isset($user) && $user !== null;
    $selectedRole = old(
        'role',
        $isEditing ? $user->getRoleNames()->first() : ''
    );
@endphp

<div class="space-y-6">

    <div>
        <label for="name" class="mb-1 block text-sm font-medium text-gray-700">
            Nama Lengkap
        </label>

        <input
            type="text"
            name="name"
            id="name"
            value="{{ old('name', $isEditing ? $user->name : '') }}"
            required
            maxlength="255"
            autocomplete="name"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-1 block text-sm font-medium text-gray-700">
            Email
        </label>

        <input
            type="email"
            name="email"
            id="email"
            value="{{ old('email', $isEditing ? $user->email : '') }}"
            required
            maxlength="255"
            autocomplete="email"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('email')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="mb-1 block text-sm font-medium text-gray-700">
            Role Pengguna
        </label>

        <select
            name="role"
            id="role"
            required
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >
            <option value="">Pilih Role</option>

            @foreach ($roles as $role)
                <option
                    value="{{ $role->name }}"
                    @selected($selectedRole === $role->name)
                >
                    {{ ucfirst(str_replace('_', ' ', $role->name)) }}
                </option>
            @endforeach
        </select>

        @error('role')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="border-t border-gray-200 pt-6">
        <h3 class="text-sm font-semibold text-gray-800">
            Informasi Password
        </h3>

        @if ($isEditing)
            <p class="mt-1 text-sm text-gray-500">
                Kosongkan password jika tidak ingin mengubah password pengguna.
            </p>
        @else
            <p class="mt-1 text-sm text-gray-500">
                Password minimal 8 karakter.
            </p>
        @endif
    </div>

    <div>
        <label for="password" class="mb-1 block text-sm font-medium text-gray-700">
            Password {{ $isEditing ? '(Opsional)' : '' }}
        </label>

        <input
            type="password"
            name="password"
            id="password"
            @required(! $isEditing)
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('password')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="mb-1 block text-sm font-medium text-gray-700">
            Konfirmasi Password
        </label>

        <input
            type="password"
            name="password_confirmation"
            id="password_confirmation"
            @required(! $isEditing)
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >
    </div>

</div>
