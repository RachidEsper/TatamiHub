{{-- Plantilla de las páginas de error en español. No depende de la sesión. --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · TatamiHub</title>
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tatamihub.css') }}">
</head>
<body>
    <main id="main" class="container page">
        <div class="auth-card card error-card">
            <div class="card-body stack">
                <a class="brand brand-center" href="{{ url('/') }}">
                    <img src="{{ asset('img/logo.svg') }}" alt=""> TatamiHub
                </a>
                <p class="eyebrow">Error @yield('code')</p>
                <h1 class="page-title">@yield('title')</h1>
                <p>@yield('message')</p>
                <a class="btn btn-primary btn-block" href="{{ url('/') }}">Volver al inicio</a>
            </div>
        </div>
    </main>
</body>
</html>
