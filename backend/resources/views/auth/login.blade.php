@extends('layouts.app')

@section('title', 'Ingresar')

@section('content')
    <div class="auth-card card">
        <div class="card-body stack">
            <a class="brand brand-center" href="{{ route('home') }}">
                <img src="{{ asset('img/logo.svg') }}" alt=""> TatamiHub
            </a>
            <div>
                <p class="eyebrow">Academia Norte</p>
                <h1 class="page-title">Ingresá a tu cuenta</h1>
                <p>Consultá los horarios y reservá tus clases.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="stack" novalidate>
                @csrf
                <div class="field">
                    <label for="email">Correo</label>
                    <input id="email" name="email" type="email" class="input" value="{{ old('email') }}"
                           autocomplete="email" required autofocus
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <span class="field-error" id="email-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" class="input"
                           autocomplete="current-password" required
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password') <span class="field-error" id="password-error">{{ $message }}</span> @enderror
                </div>
                <label class="checkbox">
                    <input type="checkbox" name="remember" value="1"> Recordarme
                </label>
                <button type="submit" class="btn btn-primary btn-block">Ingresar</button>
            </form>
        </div>
    </div>
    <div class="auth-wrap">
        <a class="text-link auth-back" href="{{ route('home') }}">← Volver al inicio</a>
    </div>
@endsection
