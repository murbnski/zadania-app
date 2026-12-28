<x-layouts.app :title="$category->exists ? 'Edytuj kategorię' : 'Dodaj kategorię'">
    <x-guide-tabs />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ $category->exists ? route('cmp.categories.update', $category) : route('cmp.categories.store') }}" class="grid gap-6" novalidate>
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <x-input name="name" label="Nazwa" :value="old('name', $category->name)" maxlength="255" autocomplete="off" autofocus />

            <div class="flex gap-3">
                <x-button>{{ $category->exists ? 'Zapisz zmiany' : 'Dodaj kategorię' }}</x-button>
                <x-link-button variant="secondary" data-close :href="route('cmp.categories.index')">Anuluj</x-link-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
