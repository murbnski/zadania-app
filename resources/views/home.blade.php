<x-layouts.app title="Start">
    <p class="mb-6">Witaj, {{ auth()->user()->first_name }}.</p>

    @php($cards = array_filter([
        Gate::allows('guide:view') ? ['cmp.index', 'Poradnik CMP', 'Materiały i instrukcje podzielone na kategorie.'] : null,
        Gate::allows('users:view') ? ['users.index', 'Użytkownicy', 'Konta osób korzystających z intranetu.'] : null,
        Gate::allows('permissions:view') ? ['permissions.index', 'Uprawnienia', 'Dostęp do poszczególnych części serwisu.'] : null,
    ]))

    <div class="grid gap-6 md:grid-cols-3">
        @forelse ($cards as [$route, $name, $description])
            <x-card>
                <h2 class="font-bold">{{ $name }}</h2>
                <p class="mb-4 mt-1 text-sm text-muted">{{ $description }}</p>
                <a href="{{ route($route) }}" class="text-sm font-bold text-primary hover:underline">Przejdź<span class="sr-only"> do: {{ $name }}</span></a>
            </x-card>
        @empty
            <x-card class="md:col-span-3">
                <p class="text-muted">Nie masz jeszcze dostępu do żadnego modułu. Skontaktuj się z administratorem.</p>
            </x-card>
        @endforelse
    </div>
</x-layouts.app>
