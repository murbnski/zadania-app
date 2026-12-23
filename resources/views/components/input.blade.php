@props(['name', 'label', 'type' => 'text', 'value' => null])

<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-bold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class([
            'w-full rounded border bg-white px-3 py-2 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary',
            'border-primary' => $errors->has($name),
            'border-line' => ! $errors->has($name),
        ]) }}
    >
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-primary">{{ $message }}</p>
    @enderror
</div>
