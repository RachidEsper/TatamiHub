<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Ingreso y salida con la sesión de Laravel (sin paquetes de autenticación).
 * El POST /login tiene un límite de 5 intentos por minuto (ver routes/web.php).
 */
class AuthController extends Controller
{
    /** Muestra el formulario de ingreso. Solo accesible para invitados. */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Valida las credenciales e inicia la sesión.
     * Ante un error se muestra el mismo mensaje para correo y contraseña,
     * así no se revela qué correos están registrados. Al ingresar se
     * regenera el id de sesión (evita la fijación de sesión).
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Ingresá tu correo.',
            'email.email' => 'Ingresá un correo válido.',
            'password.required' => 'Ingresá tu contraseña.',
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('classes.index'));
    }

    /** Cierra la sesión, la invalida y renueva el token CSRF. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
