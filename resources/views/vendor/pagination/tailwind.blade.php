@if ($paginator->hasPages())
    <nav aria-label="Strony" class="mt-6 flex items-center justify-between gap-4 text-sm">
        <span class="w-28">
            @unless ($paginator->onFirstPage())
                <x-link-button variant="secondary" :href="$paginator->previousPageUrl()" rel="prev">Poprzednia</x-link-button>
            @endunless
        </span>
        <span class="text-muted">Strona {{ $paginator->currentPage() }} z {{ $paginator->lastPage() }}</span>
        <span class="w-28 text-right">
            @if ($paginator->hasMorePages())
                <x-link-button variant="secondary" :href="$paginator->nextPageUrl()" rel="next">Następna</x-link-button>
            @endif
        </span>
    </nav>
@endif
