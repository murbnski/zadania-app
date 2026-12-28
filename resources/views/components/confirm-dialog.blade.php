{{-- Shared by all forms with data-confirm, see resources/js/confirm-dialog.js. --}}
<dialog id="confirm-dialog" role="alertdialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-text" class="w-[calc(100%-2rem)] max-w-md rounded border border-line bg-white p-0 text-ink shadow-card backdrop:bg-ink/40">
    <div class="p-6">
        <h2 id="confirm-dialog-title" class="mb-2 text-xl font-bold [overflow-wrap:anywhere]"></h2>
        <p id="confirm-dialog-text" class="mb-6 text-sm [overflow-wrap:anywhere]"></p>
        <div class="flex justify-end gap-3">
            <x-button type="button" variant="secondary" data-close autofocus>Anuluj</x-button>
            <x-button type="button" data-accept></x-button>
        </div>
    </div>
</dialog>
