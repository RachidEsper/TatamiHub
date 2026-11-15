<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Solo los administradores gestionan usuarios (rutas con middleware "can:admin").
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        // Nombres de días y meses en español en las vistas (translatedFormat).
        Carbon::setLocale('es');
    }
}
