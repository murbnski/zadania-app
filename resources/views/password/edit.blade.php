<x-layouts.app title="Zmień hasło">
    <x-card class="max-w-md">
        <form method="POST" action="{{ route('password.update') }}" class="grid gap-4" novalidate>
            @csrf
            @method('PUT')
            <x-input name="current_password" type="password" label="Obecne hasło" autocomplete="current-password" />
            <x-input name="password" type="password" label="Nowe hasło" autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" label="Powtórz nowe hasło" autocomplete="new-password" />
            <p class="text-sm text-muted">Co najmniej 8 znaków, w tym litera i cyfra. Po zmianie wylogujemy Cię na innych urządzeniach.</p>
            <x-button class="justify-self-start">Zmień hasło</x-button>
        </form>
    </x-card>
</x-layouts.app>
