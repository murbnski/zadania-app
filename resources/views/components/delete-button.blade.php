@props(['action', 'title', 'confirm', 'name'])

<form method="POST" action="{{ $action }}" data-confirm-title="{{ $title }}" data-confirm="{{ $confirm }}" data-confirm-button="Usuń">
    @csrf
    @method('DELETE')
    <button class="text-primary hover:underline">Usuń<span class="sr-only">: {{ $name }}</span></button>
</form>
