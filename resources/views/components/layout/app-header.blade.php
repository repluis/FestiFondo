<x-layout.header>

    <x-layout.app-nav />

    <div class="ff-header-actions">
        @auth
            {{-- En celular, Dashboard está en el menú lateral (Reportes) --}}
            <a href="{{ url('/dashboard') }}" class="ff-header-btn ff-header-btn--primary ff-header-btn--optional">
                Dashboard
            </a>
            <form method="POST" action="{{ route('auth.logout') }}">
                @csrf
                <button type="submit" class="ff-header-btn">Salir</button>
            </form>
        @else
            <a href="{{ route('auth.login') }}" class="ff-header-btn">Iniciar sesión</a>
            @if (Route::has('auth.register'))
                <a href="{{ route('auth.register') }}" class="ff-header-btn ff-header-btn--primary ff-header-btn--optional">
                    Registrarse
                </a>
            @endif
        @endauth
    </div>

</x-layout.header>
