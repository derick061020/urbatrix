<?php

namespace App\Support;

use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Downpayments: el dinero de entrada (reserva + pago inicial) que se cobra en
 * un mes. Tarjeta del Escritorio y pestaña propia (reunión del 5 nov, Miguel).
 */
class Downpayments
{
    /** Tipos que cuentan como entrada: la reserva/seña y el pago inicial. */
    public const TYPES = ['reservation', 'initial'];

    /** Pagos de entrada cobrados (todo o en parte) dentro del mes de $mes. */
    public static function pagos(Carbon $mes): Collection
    {
        return Payment::with('reservation.unit')
            ->whereIn('payment_type', self::TYPES)
            ->where(fn ($q) => $q->where('status', 'paid')->orWhere('paid_amount', '>', 0))
            ->whereBetween('paid_at', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])
            ->orderByDesc('paid_at')
            ->get();
    }

    public static function cobrado(Payment $p): float
    {
        return (float) $p->paid_amount > 0 ? (float) $p->paid_amount : (float) $p->amount;
    }

    /**
     * total, pagos, unidades nuevas (expedientes cuya primera entrada cae en
     * el mes) y variación frente al mes anterior (null si el anterior fue 0).
     */
    public static function resumen(Carbon $mes): array
    {
        $pagos = self::pagos($mes);
        $total = round($pagos->sum(fn ($p) => self::cobrado($p)), 2);
        $anterior = round(self::pagos($mes->copy()->subMonthNoOverflow())->sum(fn ($p) => self::cobrado($p)), 2);

        $ids = $pagos->pluck('reservation_id')->unique();
        $conEntradaAntes = Payment::whereIn('reservation_id', $ids)
            ->whereIn('payment_type', self::TYPES)
            ->where(fn ($q) => $q->where('status', 'paid')->orWhere('paid_amount', '>', 0))
            ->where('paid_at', '<', $mes->copy()->startOfMonth())
            ->distinct()->pluck('reservation_id');

        return [
            'mes'      => $mes->copy()->startOfMonth(),
            'total'    => $total,
            'pagos'    => $pagos->count(),
            'nuevas'   => $ids->diff($conEntradaAntes)->count(),
            'anterior' => $anterior,
            'variacion' => $anterior > 0 ? round(($total - $anterior) / $anterior * 100) : null,
            'detalle'  => $pagos,
        ];
    }

    /** Total y número de pagos de entrada de los últimos $n meses (el actual incluido). */
    public static function historico(int $n = 12): Collection
    {
        return collect(range($n - 1, 0))->map(function ($i) {
            $mes = now()->startOfMonth()->subMonthsNoOverflow($i);
            $pagos = self::pagos($mes);

            return ['mes' => $mes, 'total' => round($pagos->sum(fn ($p) => self::cobrado($p)), 2), 'pagos' => $pagos->count()];
        });
    }
}
