@props(['title'])

<x-layouts.base :title="$title">
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-8 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="py-4 text-xl font-bold text-primary">Intranet</a>

            <nav aria-label="Menu główne" class="order-last flex w-full gap-6 overflow-x-auto lg:order-none lg:w-auto">
                <x-nav-link route="home">Start</x-nav-link>
                @can('guide:view')
                    <x-nav-link route="cmp.index" active="cmp.*">Poradnik CMP</x-nav-link>
                @endcan
                @can('users:view')
                    <x-nav-link route="users.index" active="users.*">Użytkownicy</x-nav-link>
                @endcan
                @can('permissions:view')
                    <x-nav-link route="permissions.index" active="permissions.*">Uprawnienia</x-nav-link>
                @endcan
            </nav>

            <div class="ml-auto flex min-w-0 items-center gap-4 py-3">
                <div class="min-w-0 text-right text-sm">
                    <p class="max-w-32 truncate sm:max-w-48">{{ auth()->user()->first_name }}</p>
                    <a href="{{ route('password.edit') }}" class="whitespace-nowrap text-primary hover:underline">Zmień hasło</a>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="secondary">Wyloguj</x-button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <h1 class="mb-6 text-2xl font-bold">{{ $title }}</h1>

        @if (session('status'))
            <p role="status" class="mb-6 rounded border border-line border-l-4 border-l-primary bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        {{ $slot }}
    </main>

    <x-confirm-dialog />
</x-layouts.base>
