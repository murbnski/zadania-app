@props(['route', 'active' => null])

@php($isActive = request()->routeIs($active ?? $route))

<a
    href="{{ route($route) }}"
    @if ($isActive) aria-current="page" @endif
    @class([
        'whitespace-nowrap border-b-2 py-4 text-sm transition-colors hover:text-primary',
        'border-primary font-bold text-primary' => $isActive,
        'border-transparent' => ! $isActive,
    ])
>{{ $slot }}</a>
