@props(['action', 'confirm', 'name'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" onsubmit="return confirm(this.dataset.confirm)">
    @csrf
    @method('DELETE')
    <button class="text-primary hover:underline">Usuń<span class="sr-only">: {{ $name }}</span></button>
</form>
