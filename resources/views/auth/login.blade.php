
<x-guest-layout>
    {{-- Application Introduction --}}
<div class="mb-6">
    <h1 class="text-xl font-bold text-gray-900">
        Manufacturing Document Intelligence System
    </h1>

    <p class="mt-2 text-sm leading-relaxed text-gray-600">
        MDIS merupakan sistem pengelolaan dokumen manufaktur yang
        memanfaatkan teknologi AI untuk membantu proses klasifikasi
        dokumen dan ekstraksi data secara terstruktur. Staff dapat
        memeriksa serta memperbaiki hasil ekstraksi, sedangkan Manager
        bertugas meninjau dan memberikan persetujuan terhadap dokumen
        yang diajukan. Seluruh proses terintegrasi dalam satu alur kerja
        pengelolaan dokumen.
    </p>
</div>
    {{-- Session Status --}}
    <x-auth-session-status
        class="mb-4"
        :status="session('status')"
    />

    {{-- Login Form --}}
    <form method="POST" action="{{ route('login') }}">
        @csrf

        {{-- Email --}}
        <div>
            <x-input-label
                for="email"
                :value="__('Email')"
            />

            <x-text-input
                id="email"
                class="block mt-1 w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
            />

            <x-input-error
                :messages="$errors->get('email')"
                class="mt-2"
            />
        </div>

        {{-- Password --}}
        <div class="mt-4">
            <x-input-label
                for="password"
                :value="__('Password')"
            />

            <x-text-input
                id="password"
                class="block mt-1 w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            />

            <x-input-error
                :messages="$errors->get('password')"
                class="mt-2"
            />
        </div>

        {{-- Remember Me --}}
        <div class="block mt-4">
            <label
                for="remember_me"
                class="inline-flex items-center"
            >
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                    name="remember"
                >

                <span class="ms-2 text-sm text-gray-600">
                    {{ __('Remember me') }}
                </span>
            </label>
        </div>

        {{-- Login Button --}}
        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a
                    class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    href="{{ route('password.request') }}"
                >
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    {{-- Demo Access Panel --}}
    @if (config('demo.enabled'))
        <div class="mt-6 border-t border-gray-200 pt-5">

            <h3 class="text-base font-semibold text-gray-800">
                Demo Access
            </h3>

            <p class="mt-1 text-sm text-gray-600">
                Explore MDIS using the demo accounts below.
                Each role has different access permissions.
            </p>

            {{-- Staff and Manager Accounts --}}
            @foreach (['staff', 'manager'] as $role)
                @php
                    $account = config("demo.accounts.{$role}");
                @endphp

                @if (!empty($account['email']) && !empty($account['password']))
                    <div class="mt-4 rounded-lg border border-gray-200 p-4">

                        <h4 class="text-sm font-semibold text-gray-800">
                            {{ ucfirst($role) }}
                        </h4>

                        <div class="mt-2 text-sm text-gray-600">
                            <p>
                                <span class="font-medium">
                                    Email:
                                </span>

                                {{ $account['email'] }}
                            </p>

                            <p class="mt-1 break-all">
                                <span class="font-medium">
                                    Password:
                                </span>

                                {{ $account['password'] }}
                            </p>
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Demo Notice --}}
            <p class="mt-4 text-xs text-gray-500">
                Demo accounts are provided for evaluation purposes.
                Please use synthetic documents and do not upload
                confidential or personal information.
            </p>

        </div>
    @endif
</x-guest-layout>
