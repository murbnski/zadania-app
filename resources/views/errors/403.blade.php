<x-layouts.base title="Brak dostępu">
    <main class="flex min-h-screen items-center justify-center px-4 py-8">
        <x-card class="max-w-sm text-center">
            <h1 class="mb-2 text-xl font-bold">Brak dostępu</h1>
            <p class="mb-6 text-muted">Nie masz uprawnień do tej strony lub operacji.</p>
            <x-link-button :href="url('/')">Wróć na stronę startową</x-link-button>
        </x-card>
    </main>
</x-layouts.base>
