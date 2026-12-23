@props(['item'])

@php
    $isVideo = $item->type === App\Enums\GuideItemType::Video;
    $newTab = $item->type->isExternal() || $item->type === App\Enums\GuideItemType::Pdf;
@endphp

<a
    @if ($item->url) href="{{ $item->url }}" @endif
    @if ($newTab) target="_blank" rel="noopener noreferrer" @endif
    @if ($isVideo) data-video data-title="{{ $item->title }}" data-description="{{ $item->description }}" @endif
    class="group relative block h-full overflow-hidden rounded border border-line bg-white shadow-card focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
>
    @if ($item->thumbnail_url)
        <img src="{{ $item->thumbnail_url }}" alt="" width="287" height="186" loading="lazy" class="h-[186px] w-full object-cover">
    @else
        <span class="flex h-[186px] w-full items-center justify-center bg-line text-muted">
            <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                @switch($item->type)
                    @case(App\Enums\GuideItemType::Video)
                    @case(App\Enums\GuideItemType::Youtube)
                        <rect x="3" y="5" width="18" height="14" rx="3" /><path d="M10 9l5 3-5 3z" />
                        @break
                    @case(App\Enums\GuideItemType::Link)
                        <path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1" />
                        @break
                    @default
                        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6" />
                @endswitch
            </svg>
        </span>
    @endif

    <span class="block p-5">
        <span class="line-clamp-2 min-h-[3rem] group-hover:text-primary" title="{{ $item->title }}">{{ $item->title }}</span>
        <span class="mt-2 block text-sm text-muted">{{ $item->type->label() }}@if ($newTab)<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</span>
    </span>
</a>
