{{--
    Layout principal de FestiFondo: header + sidebar + contenido + footer.

    Todas las páginas internas lo usan, así el esqueleto (y más adelante el menú
    móvil) se cambia en un solo lugar.

    Slots:
        title  → contenido de <title>
        head   → <style> propios de la página, <meta> extra
        (slot) → contenido principal (va dentro de <x-layout.main>)
        after  → modales, toasts, overlays y <script> de la página
                 (se renderizan al final del <body>, después del footer)

    Uso:
        <x-layout.app>
            <x-slot:title>Miembros — FestiFondo</x-slot:title>
            <x-slot:head><style>...</style></x-slot:head>

            ...contenido...

            <x-slot:after>
                <x-ui.modal id="..."> ... </x-ui.modal>
                <script> ... </script>
            </x-slot:after>
        </x-layout.app>
--}}
<x-layout.document {{ $attributes->class(['ff-app']) }}>
    <x-slot:title>{{ $title ?? config('app.name', 'FestiFondo') }}</x-slot:title>
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>

    <x-layout.app-header />

    <div class="ff-shell">
        <x-layout.app-sidebar />

        <x-layout.main>
            {{ $slot }}
        </x-layout.main>
    </div>

    {{-- Fondo oscuro del menú lateral en celular/tablet (tocarlo cierra el menú) --}}
    <div class="ff-backdrop" data-ff-menu-close aria-hidden="true"></div>

    <x-layout.footer />

    {{ $after ?? '' }}
</x-layout.document>
