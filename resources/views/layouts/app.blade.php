
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Manufacturing Document Intelligence System') }}</title>

        <meta
            name="description"
            content="Manufacturing Document Intelligence System for document processing, AI extraction, validation, and review management."
        >

        <meta name="theme-color" content="#ffffff">

        {{-- Fonts --}}
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link
            href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"
            rel="stylesheet"
        >

        {{-- Application Assets --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-screen overflow-x-hidden bg-gray-100 font-sans text-gray-900 antialiased">

        {{-- Skip Navigation --}}
        <a
            href="#main-content"
            class="sr-only z-50 rounded-md bg-white px-4 py-2 text-sm font-medium text-indigo-700 shadow focus:not-sr-only focus:fixed focus:left-4 focus:top-4"
        >
            Skip to main content
        </a>

        <div class="flex min-h-screen flex-col">

            {{-- Main Navigation --}}
            @include('layouts.navigation')

            {{-- Page Heading --}}
            @isset($header)
                <header class="border-b border-gray-200 bg-white shadow-sm">
                    <div class="mx-auto w-full max-w-7xl px-4 py-4 sm:px-6 sm:py-5 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{-- Global Notifications --}}
            @include('layouts.partials.notifications')

            {{-- Page Content --}}
            <main
                id="main-content"
                tabindex="-1"
                class="min-w-0 flex-1"
            >
                {{ $slot }}
            </main>

        </div>

    </body>
</html>
