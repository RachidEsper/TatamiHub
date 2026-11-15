<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClassSessionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Landing pública: es lo primero que se ve al entrar al sitio.
Route::get('/', LandingController::class)->name('home');
Route::post('/contacto', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

// Ingreso y salida (autenticación manual con sesiones de Laravel).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Horarios y reservas: cualquier usuario autenticado.
    Route::get('/clases', [ClassSessionController::class, 'index'])->name('classes.index');
    Route::post('/clases/{classSession}/reservas', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/mis-reservas', [BookingController::class, 'index'])->name('bookings.index');
    Route::delete('/reservas/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');

    // CRUD de usuarios: solo administradores.
    Route::resource('usuarios', UserController::class)
        ->parameters(['usuarios' => 'user'])
        ->names('users')
        ->middleware('can:admin');

    // Mensajes del formulario de contacto: solo administradores.
    Route::resource('mensajes', ContactMessageController::class)
        ->only(['index', 'show', 'destroy'])
        ->parameters(['mensajes' => 'message'])
        ->names('messages')
        ->middleware('can:admin');
});
