{{--
    Barra superior: [☰] Logo ......... {{ $slot }} (menú y botones de sesión).
    El botón ☰ solo se ve bajo 1024px y abre el menú lateral (resources/js/app.js).
--}}
<header class="ff-header">
    <div class="ff-header-inner">

        <div class="ff-header-brand">
            <button type="button" class="ff-menu-btn" data-ff-menu-toggle
                    aria-controls="ff-sidebar" aria-expanded="false" aria-label="Abrir menú">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M3 5h14M3 10h14M3 15h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </button>

            <a href="/" class="ff-logo">
                <span>{{ config('app.name', 'FestiFondo') }}</span>
            </a>
        </div>

        {{ $slot }}

    </div>
</header>
