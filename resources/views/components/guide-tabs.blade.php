@can('guide:edit')
    <nav aria-label="Poradnik CMP" class="mb-6 flex gap-6 overflow-x-auto border-b border-line">
        <x-nav-link route="cmp.media.index" active="cmp.media.*">Zarządzanie mediami</x-nav-link>
        <x-nav-link route="cmp.categories.index" active="cmp.categories.*">Zarządzanie kategoriami</x-nav-link>
        <x-nav-link route="cmp.index">Poradnik CMP</x-nav-link>
    </nav>
@endcan
