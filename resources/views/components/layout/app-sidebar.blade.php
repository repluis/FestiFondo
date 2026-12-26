{{--
    Contenido de la barra lateral. Menú: config/navigation.php

    - Escritorio (≥ 1024px): solo la sección de la página actual; si la página no
      pertenece a ninguna (Inicio, etc.), todas las secciones con 'sidebar' => true.
    - Celular/tablet (< 1024px): menú completo (Inicio + todas las secciones),
      porque el menú desplegable del header no se muestra.
--}}
@use('Src\Shared\Infrastructure\Navigation\Menu')
@php
    $sections = Menu::sections();

    $sidebarSections = array_values(array_filter($sections, fn ($s) => $s['sidebar']));
    $activeSection   = collect($sidebarSections)->firstWhere('active', true);
    $desktopSections = $activeSection ? [$activeSection] : $sidebarSections;
@endphp

<x-layout.sidebar>

    {{-- Escritorio --}}
    <nav class="ff-sidebar-desktop">
        @foreach ($desktopSections as $section)
            <div class="ff-side-label"><span>{{ $section['label'] }}</span></div>
            @foreach ($section['items'] as $link)
                <a href="{{ $link['url'] }}" class="ff-side-link {{ $link['active'] ? 'active' : '' }}">
                    <span>{{ $link['icon'] }}</span>
                    <span>{{ $link['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>

    {{-- Celular / tablet --}}
    <nav class="ff-sidebar-mobile">
        <a href="/" class="ff-side-link {{ Menu::isHome() ? 'active' : '' }}">
            <span>🏠</span>
            <span>Inicio</span>
        </a>
        @foreach ($sections as $section)
            <div class="ff-side-label"><span>{{ $section['label'] }}</span></div>
            @foreach ($section['items'] as $link)
                <a href="{{ $link['url'] }}" class="ff-side-link {{ $link['active'] ? 'active' : '' }}">
                    <span>{{ $link['icon'] }}</span>
                    <span>{{ $link['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>

</x-layout.sidebar>
