<x-layouts.app title="Zarządzanie kategoriami">
    <x-guide-tabs />

    @can('guide:add')
        <div class="mb-6">
            <x-link-button :href="route('cmp.categories.create')" data-form-dialog>Dodaj kategorię</x-link-button>
        </div>
    @endcan

    <x-card class="overflow-x-auto !p-0">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    @foreach (['Id', 'Nazwa', 'Materiały', 'Data dodania', 'Akcje'] as $column)
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-normal">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3">{{ $category->id }}</td>
                        <td class="px-4 py-3 font-bold">{{ $category->name }}</td>
                        <td class="px-4 py-3">{{ $category->items_count }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $category->created_at->timezone('Europe/Warsaw')->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-4">
                                <a href="{{ route('cmp.categories.edit', $category) }}" data-form-dialog class="text-primary hover:underline">Edytuj<span class="sr-only">: {{ $category->name }}</span></a>
                                @can('guide:delete')
                                    <x-delete-button
                                        :action="route('cmp.categories.destroy', $category)"
                                        :name="$category->name"
                                        title="Usunąć kategorię?"
                                        :confirm="'Kategoria „'.$category->name.'” zostanie usunięta razem z materiałami ('.$category->items_count.') i ich plikami. Tej operacji nie można cofnąć.'"
                                    />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-muted">Nie ma jeszcze żadnych kategorii.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-card>

    {{ $categories->links() }}

    <x-form-dialog />
</x-layouts.app>
