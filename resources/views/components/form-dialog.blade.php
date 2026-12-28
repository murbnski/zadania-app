{{-- Shows the form from the page a data-form-dialog link leads to, see resources/js/form-dialog.js. --}}
<dialog id="form-dialog" aria-labelledby="form-dialog-title" class="w-[calc(100%-2rem)] max-w-3xl rounded border border-line bg-white p-6 text-ink shadow-card backdrop:bg-ink/40">
    <div class="mb-6 flex items-start justify-between gap-4">
        <h2 id="form-dialog-title" class="text-xl font-bold"></h2>
        <button type="button" data-close class="px-2 text-2xl leading-none text-muted hover:text-primary" aria-label="Zamknij">&times;</button>
    </div>
    <div data-content></div>
</dialog>
