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
    @auth
        <header class="topbar">
            <div class="container topbar-inner">
                <a class="brand" href="{{ route('home') }}">
                    <img src="{{ asset('img/logo.svg') }}" alt=""> TatamiHub
                </a>
                <nav class="nav" aria-label="Principal">
                    <a href="{{ route('classes.index') }}" @class(['active' => request()->routeIs('classes.*')])>Clases</a>
                    <a href="{{ route('bookings.index') }}" @class(['active' => request()->routeIs('bookings.*')])>Mis reservas</a>
                    @can('admin')
                        <a href="{{ route('users.index') }}" @class(['active' => request()->routeIs('users.*')])>Usuarios</a>
                        <a href="{{ route('messages.index') }}" @class(['active' => request()->routeIs('messages.*')])>
                            Mensajes
                            @if ($unreadMessages > 0)
                                <span class="nav-count" aria-label="{{ $unreadMessages }} sin leer">{{ $unreadMessages }}</span>
                            @endif
                        </a>
                    @endcan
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

    <main class="container page">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
