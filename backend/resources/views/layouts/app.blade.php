<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111318">
    <title>@yield('title') · TatamiHub</title>
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tatamihub.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#main">Saltar al contenido</a>
    @auth
        @php
            // Secciones del menú: [ruta, patrón de ruta activa, texto, solo admin].
            $navItems = [
                ['classes.index', 'classes.*', 'Clases', false],
                ['bookings.index', 'bookings.*', 'Mis reservas', false],
                ['users.index', 'users.*', 'Usuarios', true],
                ['messages.index', 'messages.*', 'Mensajes', true],
            ];
        @endphp
        <header class="topbar">
            <div class="container topbar-inner">
                <a class="brand" href="{{ route('home') }}">
                    <img src="{{ asset('img/logo.svg') }}" alt=""> TatamiHub
                </a>
                <nav class="nav" aria-label="Principal">
                    @foreach ($navItems as [$route, $pattern, $label, $adminOnly])
                        @continue($adminOnly && ! auth()->user()->can('admin'))
                        @php($active = request()->routeIs($pattern))
                        <a href="{{ route($route) }}" @class(['active' => $active]) @if ($active) aria-current="page" @endif>
                            {{ $label }}
                            @if ($route === 'messages.index' && $unreadMessages > 0)
                                <span class="nav-count" aria-hidden="true">{{ $unreadMessages }}</span>
                                <span class="sr-only">({{ $unreadMessages }} sin leer)</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
                <div class="user-menu">
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <span class="badge {{ auth()->user()->isAdmin() ? 'red' : 'blue' }}">{{ auth()->user()->roleLabel() }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-small">Salir</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main id="main" class="container page" tabindex="-1">
        @if (session('status'))
            <div class="alert alert-success" role="status" tabindex="-1" data-flash>{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error" role="alert" tabindex="-1" data-flash>{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
