<x-layouts.base title="Logowanie">
    <main class="flex min-h-screen items-center justify-center px-4 py-8">
        <div class="w-full max-w-sm">
            <p class="mb-6 text-center text-2xl font-bold text-primary">Intranet</p>

            <x-card>
                <h1 class="mb-6 text-xl font-bold">Zaloguj się</h1>

                <form method="POST" action="{{ route('login.store') }}" class="grid gap-4" novalidate>
                    @csrf
                    <x-input name="email" type="email" label="Adres e-mail" :value="old('email')" autocomplete="username" autofocus />
                    <x-input name="password" type="password" label="Hasło" autocomplete="current-password" />
                    <x-button class="w-full">Zaloguj się</x-button>
                </form>
            </x-card>
        </div>
    </main>
</x-layouts.base>
