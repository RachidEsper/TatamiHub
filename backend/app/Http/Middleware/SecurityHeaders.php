<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Agrega cabeceras de seguridad a todas las respuestas:
 * - CSP estricta: solo recursos propios (las vistas no usan estilos ni scripts en línea).
 * - frame-ancestors / X-Frame-Options: impide incrustar el sitio (clickjacking).
 * - nosniff, Referrer-Policy y Permissions-Policy.
 * - HSTS solo cuando la petición llegó por HTTPS (en local, con HTTP, no aplica).
 * También oculta la versión de PHP (X-Powered-By).
 */
class SecurityHeaders
{
    private const CSP = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
        ."font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; "
        ."base-uri 'self'; object-src 'none'";

    /** Un año: el navegador recuerda que este sitio solo se usa por HTTPS. */
    private const HSTS = 'max-age=31536000; includeSubDomains';

    /**
     * Deja que la aplicación genere la respuesta y después le agrega las cabeceras.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', self::HSTS);
        }

        // La página de error detallada de Laravel (solo con APP_DEBUG) usa estilos en línea.
        $isDebugErrorPage = config('app.debug') && $response->getStatusCode() >= 500;
        if (! $isDebugErrorPage) {
            $response->headers->set('Content-Security-Policy', self::CSP);
        }

        return $response;
    }
}
