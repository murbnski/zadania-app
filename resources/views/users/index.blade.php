<x-layouts.app title="Użytkownicy">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('users.index') }}" role="search" class="flex flex-wrap items-end gap-3">
            <x-input name="search" type="search" label="Imię, nazwisko lub e-mail" :value="$search" />
            <x-select name="status" label="Status" :value="$status" :options="['' => 'Wszyscy', 'active' => 'Aktywni', 'inactive' => 'Nieaktywni']" />
            <x-button variant="secondary" class="h-[42px]">Szukaj</x-button>
        </form>

        @can('users:add')
            <x-link-button :href="route('users.create')">Dodaj użytkownika</x-link-button>
        @endcan
    </div>

    <x-card class="overflow-x-auto !p-0">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    @foreach (['Imię i nazwisko', 'E-mail', 'Stanowisko', 'Rola', 'Status', 'Akcje'] as $column)
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-normal">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-bold">
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$user" />
                                {{ $user->full_name }}
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ $user->position ?? '–' }}</td>
                        <td class="px-4 py-3">{{ $user->role->label() }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold',
                                'bg-green-100 text-green-800' => $user->is_active,
                                'bg-red-100 text-red-800' => ! $user->is_active,
                            ])>{{ $user->is_active ? 'Aktywny' : 'Nieaktywny' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-4">
                                @can('update', $user)
                                    <a href="{{ route('users.edit', $user) }}" data-form-dialog class="text-primary hover:underline">Edytuj<span class="sr-only">: {{ $user->full_name }}</span></a>
                                @endcan

                                @can('permissions:view')
                                    <a href="{{ route('permissions.index', ['search' => $user->email]) }}" class="text-primary hover:underline">Uprawnienia<span class="sr-only">: {{ $user->full_name }}</span></a>
                                @endcan

                                @if (! Gate::check('changeStatus', $user))
                                    {{-- No status action for this user. --}}
                                @elseif (! $user->is_active)
                                    <form method="POST" action="{{ route('users.activate', $user) }}">
                                        @csrf
                                        <button class="text-primary hover:underline">Aktywuj<span class="sr-only">: {{ $user->full_name }}</span></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('users.deactivate', $user) }}" data-confirm-title="Dezaktywować konto?" data-confirm="{{ $user->full_name }} straci dostęp do intranetu. Konto można później aktywować." data-confirm-button="Dezaktywuj">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-primary hover:underline">Dezaktywuj<span class="sr-only">: {{ $user->full_name }}</span></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-muted">Nie znaleziono użytkowników.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-card>

    {{ $users->links() }}

    <x-form-dialog />
</x-layouts.app>
