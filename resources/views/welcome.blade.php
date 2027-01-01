<x-layout.app>
    <x-slot:title>{{ config('app.name', 'FestiFondo') }}</x-slot:title>
    <x-slot:head>
    <style>
        .welcome-hero {
            background: linear-gradient(135deg, var(--color-primary-subtle) 0%, var(--color-bg-elevated) 100%);
            border: 1px solid var(--color-border-subtle);
            border-radius: var(--radius-xl);
            padding: 2rem 1.25rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        .welcome-hero h1 { font-size: 1.5rem; font-weight: 700; color: var(--color-text-primary); margin: 0 0 0.75rem; }
        .welcome-cta {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 44px; padding: 0.65rem 1.5rem; border-radius: var(--radius-md);
            text-decoration: none; font-size: 0.9rem;
        }
        .welcome-cta--primary { background: var(--color-primary); color: var(--color-text-on-color); font-weight: 600; }
        .welcome-cta--ghost   { border: 1px solid var(--color-border-subtle); color: var(--color-text-secondary); font-weight: 500; }
        .feature {
            background: var(--color-bg-surface);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
        }
        .feature h3 { font-size: .95rem; font-weight: 600; color: var(--color-text-primary); margin: .75rem 0 .4rem; }
        .feature p  { font-size: .825rem; color: var(--color-text-secondary); margin: 0; line-height: 1.55; }
        @media (min-width: 640px) {
            .welcome-hero { padding: 3rem 2rem; }
            .welcome-hero h1 { font-size: 2rem; }
            .welcome-cta { min-height: 0; }
        }
    </style>
    </x-slot:head>

            <div class="welcome-hero">
                <div style="font-size: 3rem; margin-bottom: 0.75rem;">🎉</div>
                <h1>
                    Bienvenido a <span style="color: var(--color-primary-light);">FestiFondo</span>
                </h1>
                <p style="font-size: 1rem; color: var(--color-text-secondary); max-width: 540px; margin: 0 auto 1.75rem; line-height: 1.65;">
                    Gestión de fondos para campañas y eventos: cuotas mensuales, mora, pagos y reportes en un solo lugar.
                </p>
                <div class="ff-btn-group" style="justify-content: center; gap: 0.75rem;">
                    <a href="{{ route('auth.login') }}" class="welcome-cta welcome-cta--primary">
                        Iniciar sesión
                    </a>
                    <a href="{{ route('games.secret-santa') }}" class="welcome-cta welcome-cta--ghost">
                        🎁 Amigo Secreto
                    </a>
                </div>
            </div>

            <h2 style="font-size: 1.125rem; font-weight: 600; color: var(--color-text-primary); margin: 0 0 1rem;">
                ¿Qué incluye?
            </h2>
            <div class="ff-grid-cards">
                @foreach ([
                    ['icon' => '📣', 'title' => 'Campañas',       'desc' => 'Metas de recaudación con cuota mensual, día de vencimiento y mora diaria.'],
                    ['icon' => '💳', 'title' => 'Pagos',          'desc' => 'Cada pago cubre primero la mora y luego las cuotas más antiguas.'],
                    ['icon' => '📊', 'title' => 'Dashboard',      'desc' => 'Quién pagó más, quién debe más, recaudación por mes y estado de cada miembro.'],
                    ['icon' => '🎁', 'title' => 'Amigo Secreto',  'desc' => 'Sorteo entre los integrantes de una campaña con enlaces privados de un solo uso.'],
                ] as $feat)
                    <div class="feature">
                        <div style="font-size: 1.75rem;">{{ $feat['icon'] }}</div>
                        <h3>{{ $feat['title'] }}</h3>
                        <p>{{ $feat['desc'] }}</p>
                    </div>
                @endforeach
            </div>

</x-layout.app>
