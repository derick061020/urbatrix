<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rol «viewer» (solo lectura): ve todo el panel como un admin, pero no puede
 * cambiar nada. Se bloquea en el servidor cualquier petición que no sea de
 * lectura, y también los GET que generan documentos (contrato, plan de pagos,
 * promesa), que guardan un archivo nuevo en el expediente.
 */
class ReadOnlyViewer
{
    /** Peticiones de escritura que sí se le permiten (no tocan datos del negocio). */
    private const ALLOWED_WRITES = [
        'logout',
        'locale.update',
        'admin.notifications.read',
    ];

    /** GET que escriben: generan y guardan documentos. */
    private const BLOCKED_READS = [
        'contract.generate',
        'contract.payment-plan',
        'contract.purchase-promise',
        'admin.crm.contract.generate',
        'admin.crm.contract.payment-plan',
        'admin.crm.contract.purchase-promise',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->role !== 'viewer') {
            return $next($request);
        }

        $route = $request->route()?->getName();
        $safe  = $request->isMethodSafe();

        if (($safe && ! in_array($route, self::BLOCKED_READS, true))
            || (! $safe && in_array($route, self::ALLOWED_WRITES, true))) {
            return $next($request);
        }

        $msg = __('Tu cuenta es de solo lectura: puedes consultar la información, pero no modificarla.');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $msg, 'error' => $msg], 403);
        }

        return redirect()->back(fallback: route('admin.crm.dashboard'))->with('error', $msg);
    }
}
