<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin'  => \App\Http\Middleware\AdminMiddleware::class,
            'broker' => \App\Http\Middleware\BrokerMiddleware::class,
        ]);
        // SetLocale corre en todas las rutas web (resuelve sesión/cookie -> App::setLocale).
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            // El salvavidas (botón de tickets) en todas las páginas HTML.
            \App\Http\Middleware\InjectSalvavidas::class,
            // Cliente que llegó por el enlace de un vendedor (/r/{código}).
            \App\Http\Middleware\AttributeReferral::class,
            // Rol «viewer»: solo lectura en todo el sitio.
            \App\Http\Middleware\ReadOnlyViewer::class,
        ]);
        // Y también en la pila global, que es la única que corre cuando NINGUNA
        // ruta coincide: sin esto el 404 lo pintaba el manejador de excepciones
        // con el idioma por defecto, y salía en inglés a un visitante que venía
        // navegando en español. Ahí no hay sesión todavía; el middleware lo
        // contempla y se queda con la cookie o el Accept-Language.
        $middleware->prepend(\App\Http\Middleware\SetLocale::class);
        // CSP y demás cabeceras de seguridad en todas las respuestas (también 404/500).
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // SignNow posts to this webhook with its own signature; exempt from CSRF.
        // Apple posts the Sign In callback as a cross-site form_post; exempt it.
        $middleware->validateCsrfTokens(except: [
            'webhooks/signnow',
            'auth/apple/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
