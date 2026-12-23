<x-layouts.app title="Poradnik CMP">
    <x-guide-tabs />

    @forelse ($categories as $category)
        <section class="mb-10" aria-labelledby="category-{{ $category->id }}" data-slider>
            <h2 id="category-{{ $category->id }}" class="mb-3 text-lg text-muted">{{ $category->name }} ({{ $category->items->count() }})</h2>

            <div class="relative">
                <ul data-track class="flex snap-x snap-mandatory gap-6 overflow-x-auto pb-6 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    @foreach ($category->items as $item)
                        <li class="w-full shrink-0 snap-start sm:w-[287px]">
                            <x-guide-card :item="$item" />
                        </li>
                    @endforeach
                </ul>

                @foreach (['prev' => ['Poprzednie', '-left-3 lg:-left-5', 'M15 5l-7 7 7 7'], 'next' => ['Następne', '-right-3 lg:-right-5', 'M9 5l7 7-7 7']] as $direction => [$label, $position, $path])
                    <button type="button" hidden data-{{ $direction }} aria-label="{{ $label }}: {{ $category->name }}" class="{{ $position }} absolute top-[93px] -translate-y-1/2 rounded-full border border-line bg-white p-2 text-ink shadow-card hover:text-primary disabled:opacity-40 disabled:hover:text-ink">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}" /></svg>
                    </button>
                @endforeach
            </div>

            <div data-dots class="flex flex-wrap justify-center"></div>
            <template>
                <button type="button" class="group p-1.5">
                    <span class="block h-3 w-3 rounded-full border border-muted bg-white group-hover:border-primary group-aria-[current=true]:border-primary group-aria-[current=true]:bg-primary"></span>
                </button>
            </template>
        </section>
    @empty
        <x-card>
            <p class="text-muted">Nie ma jeszcze żadnych materiałów.</p>
        </x-card>
    @endforelse

    <dialog id="guide-video" aria-labelledby="guide-video-title" class="w-[calc(100%-2rem)] max-w-4xl rounded border border-line bg-white p-6 text-ink shadow-card backdrop:bg-ink/60">
        <div class="mb-4 flex items-start justify-between gap-4">
            <h2 id="guide-video-title" class="text-xl font-bold"></h2>
            <button type="button" data-close class="px-2 text-2xl leading-none text-muted hover:text-primary" aria-label="Zamknij">&times;</button>
        </div>
        <video controls playsinline class="max-h-[70vh] w-full rounded bg-ink"></video>
        <p data-error hidden class="mt-4 text-sm text-primary">Nie udało się odtworzyć filmu.</p>
        <p data-description class="mt-4 text-sm"></p>
    </dialog>
</x-layouts.app>
