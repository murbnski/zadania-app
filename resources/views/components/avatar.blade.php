@props(['user'])

<span aria-hidden="true" {{ $attributes->class('flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary') }}>{{ $user->initials }}</span>
