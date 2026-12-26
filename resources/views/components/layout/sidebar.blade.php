{{--
    Contenedor de la barra lateral.
    ≥ 1024px: columna fija de 240px. < 1024px: panel deslizable (se abre con ☰).
    Estilos: resources/css/layout.css · Comportamiento: resources/js/app.js
--}}
<aside id="ff-sidebar" class="ff-sidebar" aria-label="Menú">

    {{-- Cabecera del panel móvil: logo + cerrar --}}
    <div class="ff-sidebar-head">
        <a href="/" class="ff-logo"><span>{{ config('app.name', 'FestiFondo') }}</span></a>
        <button type="button" class="ff-menu-btn" data-ff-menu-close aria-label="Cerrar menú">
            <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </button>
    </div>

    {{ $slot }}
</aside>
