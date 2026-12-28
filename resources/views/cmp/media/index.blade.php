<x-layouts.app title="Zarządzanie mediami">
    <x-guide-tabs />

    @can('guide:add')
        <div class="mb-6">
            <x-link-button :href="route('cmp.media.create')" data-form-dialog>Dodaj materiał</x-link-button>
        </div>
    @endcan

    <x-card class="overflow-x-auto !p-0">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    @foreach (['Miniaturka i tytuł', 'Opis', 'Typ', 'Kategoria', 'Medium', 'Data', 'Akcje'] as $column)
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-normal">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($items as $item)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex min-w-56 items-center gap-3">
                                @if ($item->thumbnail_url)
                                    <img src="{{ $item->thumbnail_url }}" alt="" width="96" height="62" loading="lazy" class="h-[62px] w-24 shrink-0 rounded border border-line object-cover">
                                @else
                                    <span class="flex h-[62px] w-24 shrink-0 items-center justify-center rounded bg-line text-xs text-muted">Brak</span>
                                @endif
                                <span class="font-bold [overflow-wrap:anywhere]">{{ $item->title }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3"><p class="line-clamp-3 min-w-32 [overflow-wrap:anywhere]">{{ $item->description ?? '–' }}</p></td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->type->label() }}</td>
                        <td class="px-4 py-3">{{ $item->category->name }}</td>
                        <td class="px-4 py-3">
                            @if ($item->url)
                                <a href="{{ $item->url }}" @if ($item->type !== App\Enums\GuideItemType::File) target="_blank" rel="noopener noreferrer" @endif class="text-primary hover:underline">{{ $item->type === App\Enums\GuideItemType::File ? 'Pobierz' : 'Zobacz' }}<span class="sr-only">: {{ $item->title }}</span></a>
                            @else
                                –
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->created_at->timezone('Europe/Warsaw')->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-4">
                                <a href="{{ route('cmp.media.edit', $item) }}" data-form-dialog class="text-primary hover:underline">Edytuj<span class="sr-only">: {{ $item->title }}</span></a>
                                @can('guide:delete')
                                    <x-delete-button
                                        :action="route('cmp.media.destroy', $item)"
                                        :name="$item->title"
                                        title="Usunąć materiał?"
                                        :confirm="'Materiał „'.$item->title.'” zostanie usunięty. Tej operacji nie można cofnąć.'"
                                    />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-muted">Nie ma jeszcze żadnych materiałów.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-card>

    {{ $items->links() }}

    <x-form-dialog />
</x-layouts.app>
