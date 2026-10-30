<?php

namespace App\Http\Middleware;

use App\Support\Referral;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el navegador llegó por el enlace de un vendedor (cookie de /r/{código}),
 * el cliente con sesión queda atribuido a ese vendedor: justo después de
 * registrarse (email o Google) o al volver otro día. Ver App\Support\Referral.
 */
class AttributeReferral
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->cookies->has(Referral::REF) && ($u = $request->user()) && ! $u->referred_by) {
            try { Referral::fromRequest($request, $u); } catch (\Throwable $e) { report($e); }
        }

        return $next($request);
    }
}
