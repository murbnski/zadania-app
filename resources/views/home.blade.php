<x-layouts.app title="Start">
    <p class="mb-6">Witaj, {{ auth()->user()->first_name }}.</p>

    <div class="grid gap-6 md:grid-cols-3">
        @foreach (array_filter([
            ['cmp.index', 'Poradnik CMP', 'Materiały i instrukcje podzielone na kategorie.'],
            Gate::allows('manage-users') ? ['users.index', 'Użytkownicy', 'Konta osób korzystających z intranetu.'] : null,
            ['permissions.index', 'Uprawnienia', 'Dostęp do poszczególnych części serwisu.'],
        ]) as [$route, $name, $description])
            <x-card>
                <h2 class="font-bold">{{ $name }}</h2>
                <p class="mb-4 mt-1 text-sm text-muted">{{ $description }}</p>
                <a href="{{ route($route) }}" class="text-sm font-bold text-primary hover:underline">Przejdź<span class="sr-only"> do: {{ $name }}</span></a>
            </x-card>
        @endforeach
    </div>
</x-layouts.app>
