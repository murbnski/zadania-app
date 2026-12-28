@php
    $source = old('source', $item->file_path ? 'file' : 'link');
    $fileTypes = array_keys(App\Http\Requests\SaveGuideItemRequest::FILE_TYPES);
    $dotted = fn (array $extensions) => implode(',', array_map(fn ($extension) => ".{$extension}", $extensions));
@endphp

<x-layouts.app :title="$item->exists ? 'Edytuj materiał' : 'Dodaj materiał'">
    <x-guide-tabs />

    <x-card class="max-w-3xl">
        @if ($categories->isEmpty())
            <p class="mb-4">Najpierw dodaj kategorię, do której trafi materiał.</p>
            <x-link-button :href="route('cmp.categories.create')">Dodaj kategorię</x-link-button>
        @else
            <form method="POST" action="{{ $item->exists ? route('cmp.media.update', $item) : route('cmp.media.store') }}" enctype="multipart/form-data" class="grid gap-6" novalidate data-guide-form>
                @csrf
                @if ($item->exists)
                    @method('PUT')
                @endif

                <x-input name="title" label="Tytuł" :value="old('title', $item->title)" maxlength="150" autocomplete="off" />
                <x-textarea name="description" label="Opis (opcjonalnie)" :value="old('description', $item->description)" />
                <x-select name="category_id" label="Kategoria" :value="old('category_id', $item->category_id)" :options="['' => 'Wybierz kategorię'] + $categories->all()" />

                <fieldset>
                    <legend class="mb-2 text-sm font-bold">Materiał</legend>
                    <div class="flex flex-wrap gap-6">
                        @foreach (['link' => 'Link lub YouTube', 'file' => 'Plik'] as $value => $label)
                            <label class="flex items-center gap-2">
                                <input type="radio" name="source" value="{{ $value }}" class="h-4 w-4 accent-primary" @checked($source === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('source')
                        <p class="mt-1 text-sm text-primary">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div data-source="link">
                    <x-input name="link" type="url" label="Adres" :value="old('link', $item->link)" placeholder="https://" autocomplete="off" />
                    <p class="mt-1 text-sm text-muted">Film z YouTube podaj w formacie https://www.youtube.com/embed/VIDEO_ID.</p>
                </div>

                <div data-source="file">
                    <x-input name="file" type="file" :label="$item->file_path ? 'Nowy plik (opcjonalnie)' : 'Plik'" :accept="$dotted($fileTypes)" />
                    <p class="mt-1 text-sm text-muted">
                        PDF, film MP4 lub WebM albo dokument ({{ implode(', ', array_slice($fileTypes, 3)) }}), do 200 MB.
                        @if ($item->file_path) Zostaw puste, aby zachować <a href="{{ $item->url }}" target="_blank" class="text-primary hover:underline">obecny plik</a>. @endif
                    </p>
                </div>

                <div>
                    @if ($item->exists && $item->thumbnail_url)
                        <img src="{{ $item->thumbnail_url }}" alt="Obecna miniaturka" class="mb-3 h-[93px] w-36 rounded border border-line object-cover">
                    @endif
                    <x-input name="thumbnail" type="file" :label="$item->thumbnail ? 'Nowa miniaturka (opcjonalnie)' : 'Miniaturka (opcjonalnie)'" :accept="$dotted(App\Http\Requests\SaveGuideItemRequest::THUMBNAIL_TYPES)" />
                    <p class="mt-1 text-sm text-muted">JPG, PNG, GIF lub WebP, do 5 MB. Film z YouTube bez miniaturki dostanie ją z YouTube.</p>
                </div>

                <div class="flex gap-3">
                    <x-button data-sending="Wysyłanie…">{{ $item->exists ? 'Zapisz zmiany' : 'Dodaj materiał' }}</x-button>
                    <x-link-button variant="secondary" data-close :href="route('cmp.media.index')">Anuluj</x-link-button>
                </div>
            </form>
        @endif
    </x-card>
</x-layouts.app>
