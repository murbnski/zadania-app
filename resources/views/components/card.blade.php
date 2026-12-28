{{-- "relative" keeps sr-only texts of a scrolled table inside the card, otherwise they widen the page. --}}
<div {{ $attributes->class('relative rounded border border-line bg-white p-6 shadow-card') }}>
    {{ $slot }}
</div>
