{{--
    Menú desplegable del header (solo escritorio, ≥ 1024px).
    Contenido: config/navigation.php · Estilos: resources/css/navigation.css
    Comportamiento (abrir/cerrar): resources/js/app.js
--}}
@use('Src\Shared\Infrastructure\Navigation\Menu')
@php($menus = Menu::sections())

<nav class="ff-nav" aria-label="Menú principal">

    <a href="/" class="ff-nav-home {{ Menu::isHome() ? 'active' : '' }}">
        Inicio
    </a>

    @foreach ($menus as $menu)
        <div class="ff-dropdown {{ $menu['active'] ? 'active' : '' }}">
            <button type="button" class="ff-dropdown-btn {{ $menu['active'] ? 'active' : '' }}"
                    data-ff-dropdown aria-expanded="false">
                {{ $menu['label'] }}
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2 4L6 8L10 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <div class="ff-dropdown-menu">
                @foreach ($menu['items'] as $item)
                    <a href="{{ $item['url'] }}" class="ff-dropdown-item {{ $item['active'] ? 'active' : '' }}">
                        <span>{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach

</nav>
