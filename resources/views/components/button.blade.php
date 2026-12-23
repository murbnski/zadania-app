@props(['variant' => 'primary'])

<button {{ $attributes->merge(['type' => 'submit'])->class([
    'whitespace-nowrap rounded border px-4 py-2 text-sm font-bold transition-colors',
    'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
    'border-primary bg-primary text-white hover:border-primary-hover hover:bg-primary-hover' => $variant === 'primary',
    'border-line bg-white text-ink hover:bg-page' => $variant === 'secondary',
]) }}>{{ $slot }}</button>
