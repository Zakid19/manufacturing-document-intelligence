<nav
    x-data="{ open: false }"
    class="border-b border-gray-200 bg-white"
>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex min-h-16 items-center justify-between gap-4">

            {{-- Logo --}}
            <div class="flex min-w-0 items-center">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex shrink-0 items-center"
                    aria-label="Go to dashboard"
                >
                    <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                </a>

                {{-- Desktop Navigation --}}
                <div class="ml-8 hidden items-center gap-5 lg:flex">
                    <x-nav-link
                        :href="route('dashboard')"
                        :active="request()->routeIs('dashboard')"
                    >
                        Dashboard
                    </x-nav-link>

                    @can('viewAny', \App\Models\Document::class)
                        <x-nav-link
                            :href="route('documents.index')"
                            :active="request()->routeIs('documents.index', 'documents.show')"
                        >
                            Documents
                        </x-nav-link>
                    @endcan

                    @can('documents.upload')
                        <x-nav-link
                            :href="route('documents.create')"
                            :active="request()->routeIs('documents.create')"
                        >
                            Upload
                        </x-nav-link>
                    @endcan

                    @can('reviews.view_all')
                        <x-nav-link
                            :href="route('reviews.index')"
                            :active="request()->routeIs('reviews.*')"
                        >
                            Review Queue
                        </x-nav-link>
                    @endcan

                    @can('users.view')
                        <x-nav-link
                            :href="route('users.index')"
                            :active="request()->routeIs('users.*')"
                        >
                            Users
                        </x-nav-link>
                    @endcan

                    @can('document_types.manage')
                        <x-nav-link
                            :href="route('document-types.index')"
                            :active="request()->routeIs('document-types.*')"
                        >
                            Document Types
                        </x-nav-link>
                    @endcan

                    @can('audit.view')
                        <x-nav-link
                            :href="route('audit-logs.index')"
                            :active="request()->routeIs('audit-logs.*')"
                        >
                            Audit Logs
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            {{-- Desktop User Menu --}}
            <div class="hidden shrink-0 items-center lg:flex">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button
                            type="button"
                            class="inline-flex max-w-56 items-center gap-2 rounded-lg border border-transparent bg-white px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            <span class="truncate">
                                {{ Auth::user()->name }}
                            </span>

                            <svg
                                class="h-4 w-4 shrink-0 fill-current"
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 20 20"
                                aria-hidden="true"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profile
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none"
                            >
                                Log Out
                            </button>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            {{-- Mobile / Tablet Menu Toggle --}}
            <div class="flex shrink-0 items-center lg:hidden">
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="mobile-navigation"
                    aria-label="Toggle navigation menu"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    <svg
                        x-show="!open"
                        class="h-6 w-6"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>

                    <svg
                        x-show="open"
                        x-cloak
                        class="h-6 w-6"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile / Tablet Navigation --}}
    <div
        id="mobile-navigation"
        x-show="open"
        x-cloak
        x-transition.origin.top
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        class="border-t border-gray-200 bg-white lg:hidden"
    >
        <div class="space-y-1 px-3 py-3">

            <x-responsive-nav-link
                :href="route('dashboard')"
                :active="request()->routeIs('dashboard')"
            >
                Dashboard
            </x-responsive-nav-link>

            @can('viewAny', \App\Models\Document::class)
                <x-responsive-nav-link
                    :href="route('documents.index')"
                    :active="request()->routeIs('documents.index', 'documents.show')"
                >
                    Documents
                </x-responsive-nav-link>
            @endcan

            @can('documents.upload')
                <x-responsive-nav-link
                    :href="route('documents.create')"
                    :active="request()->routeIs('documents.create')"
                >
                    Upload
                </x-responsive-nav-link>
            @endcan

            @can('reviews.view_all')
                <x-responsive-nav-link
                    :href="route('reviews.index')"
                    :active="request()->routeIs('reviews.*')"
                >
                    Review Queue
                </x-responsive-nav-link>
            @endcan

            @can('users.view')
                <x-responsive-nav-link
                    :href="route('users.index')"
                    :active="request()->routeIs('users.*')"
                >
                    Users
                </x-responsive-nav-link>
            @endcan

            @can('document_types.manage')
                <x-responsive-nav-link
                    :href="route('document-types.index')"
                    :active="request()->routeIs('document-types.*')"
                >
                    Document Types
                </x-responsive-nav-link>
            @endcan

            @can('audit.view')
                <x-responsive-nav-link
                    :href="route('audit-logs.index')"
                    :active="request()->routeIs('audit-logs.*')"
                >
                    Audit Logs
                </x-responsive-nav-link>
            @endcan
        </div>

        {{-- Mobile / Tablet User Information --}}
        <div class="border-t border-gray-200 px-4 py-4">
            <div class="min-w-0">
                <p class="truncate text-base font-semibold text-gray-800">
                    {{ Auth::user()->name }}
                </p>

                <p class="truncate text-sm text-gray-500">
                    {{ Auth::user()->email }}
                </p>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Profile
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button
                        type="submit"
                        class="block w-full rounded-md px-4 py-2 text-start text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:bg-gray-100 focus:outline-none"
                    >
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
