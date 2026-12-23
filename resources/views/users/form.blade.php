<x-card class="max-w-3xl">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="grid gap-6" novalidate>
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="first_name" label="Imię" :value="old('first_name', $user->first_name)" autocomplete="off" />
            <x-input name="last_name" label="Nazwisko" :value="old('last_name', $user->last_name)" autocomplete="off" />
            <x-input name="email" type="email" label="Adres e-mail" :value="old('email', $user->email)" autocomplete="off" />
            <x-input name="phone" type="tel" label="Telefon (opcjonalnie)" :value="old('phone', $user->phone)" autocomplete="off" />
            <x-input name="position" label="Stanowisko (opcjonalnie)" :value="old('position', $user->position)" autocomplete="off" />
        </div>

        @can('setPassword', $user)
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="password" type="password" :label="$user->exists ? 'Nowe hasło (opcjonalnie)' : 'Hasło'" autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" label="Powtórz hasło" autocomplete="new-password" />
                <p class="text-sm text-muted sm:col-span-2">
                    Co najmniej 8 znaków, w tym litera i cyfra.
                    @if ($user->exists) Zostaw puste, aby nie zmieniać hasła. @endif
                </p>
            </div>
        @endcan

        @if ($user->is(auth()->user()))
            <p class="text-sm text-muted">Nie możesz zmienić własnej roli ani statusu.</p>
        @elseif (Gate::any(['changeRole', 'changeStatus'], $user))
            <div class="grid gap-4 sm:grid-cols-2">
                @can('changeRole', $user)
                    <x-select name="role" label="Rola" :value="old('role', $user->role->value)" :options="collect(App\Enums\Role::cases())->reverse()->mapWithKeys(fn ($role) => [$role->value => $role->label()])" />
                @endcan
                @can('changeStatus', $user)
                    <x-select name="is_active" label="Status" :value="old('is_active', (int) $user->is_active)" :options="['1' => 'Aktywny', '0' => 'Nieaktywny']" />
                @endcan
            </div>
        @endif

        <div class="flex gap-3">
            <x-button>{{ $user->exists ? 'Zapisz zmiany' : 'Dodaj użytkownika' }}</x-button>
            <x-link-button variant="secondary" data-close :href="route('users.index')">Anuluj</x-link-button>
        </div>
    </form>
</x-card>
