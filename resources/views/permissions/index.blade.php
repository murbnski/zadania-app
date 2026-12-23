@php
    $canEdit = Gate::allows('permissions:edit');
    $hasEditableRows = $users->contains(fn ($user) => Gate::allows('managePermissions', $user));
@endphp

<x-layouts.app title="Uprawnienia">
    <form method="GET" action="{{ route('permissions.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <x-select
            name="module"
            label="Moduł"
            :value="$module->value"
            :options="collect(App\Enums\Module::cases())->mapWithKeys(fn ($module) => [$module->value => $module->label()])"
            onchange="this.form.requestSubmit()"
        />
        <x-input name="search" type="search" label="Imię, nazwisko lub e-mail" :value="$search" />
        <x-button variant="secondary" class="h-[42px]">Pokaż</x-button>
    </form>

    @unless ($canEdit)
        <p class="mb-4 text-sm">Masz dostęp tylko do podglądu uprawnień.</p>
    @endunless

    <form method="POST" action="{{ route('permissions.update', $module) }}" data-permissions>
        @csrf
        @method('PUT')

        <x-card class="overflow-x-auto !p-0">
            <table class="w-full text-sm">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left font-normal">Użytkownik</th>
                        @foreach ($permissions as $permission)
                            <th scope="col" class="px-4 py-3 text-center font-normal">{{ $permission->action->label() }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $user)
                        @php($editable = Gate::allows('managePermissions', $user))
                        <tr>
                            <th scope="row" class="px-4 py-3 text-left">
                                @if ($editable)
                                    <input type="hidden" name="users[]" value="{{ $user->id }}">
                                @endif
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$user" />
                                    <div>
                                        <p>{{ $user->full_name }}</p>
                                        <p class="font-normal text-muted">
                                            {{ $user->email }}
                                            @if ($user->isAdmin()) · administrator, zawsze pełny dostęp @endif
                                            @if (! $user->is_active) · nieaktywny @endif
                                        </p>
                                    </div>
                                </div>
                            </th>
                            @foreach ($permissions as $permission)
                                <td class="px-4 py-3 text-center">
                                    <input
                                        type="checkbox"
                                        name="granted[{{ $user->id }}][]"
                                        value="{{ $permission->action->value }}"
                                        aria-label="{{ $user->full_name }}: {{ $permission->action->label() }}"
                                        class="h-5 w-5 accent-primary disabled:opacity-50"
                                        @checked($user->hasPermission($permission->name))
                                        @disabled(! $editable || Gate::denies($permission->name))
                                    >
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $permissions->count() + 1 }}" class="px-4 py-8 text-center text-muted">Nie znaleziono użytkowników.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        @if ($hasEditableRows)
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <x-button>Zapisz</x-button>
                <p class="text-sm text-muted">Zapisz zmiany przed przejściem do innego modułu lub strony. Odznaczenie podglądu odbiera cały dostęp do modułu.</p>
            </div>
        @endif
    </form>

    {{ $users->links() }}
</x-layouts.app>
