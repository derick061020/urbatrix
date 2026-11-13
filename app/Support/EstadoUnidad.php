<?php

namespace App\Support;

use App\Helpers\PaymentPlanHelper;
use App\Models\Reservation;
use App\Models\Unit;

/**
 * Estado comercial de la unidad según lo pagado (Derick, 13 nov):
 *   VENDIDA   — ya pagó el down payment: lo cobrado (reserva + inicial + lo
 *               que haya, sin los costos legales) llega al % inicial pactado.
 *   RESERVADA — sólo pagó la reserva (o algo, sin llegar al inicial).
 * Sin nada pagado no se toca: la unidad sigue como esté (disponible,
 * bloqueada, o reservada con el temporizador de 48 h).
 */
class EstadoUnidad
{
    /** Reservas que ya no cuentan. */
    private const MUERTAS = ['cancelled', 'canceled', 'expired', 'rejected', 'void'];

    /** ['estado' => 'SOLD'|'RESERVED'|null, 'pagado', 'objetivo', 'reserva'] de la mejor reserva viva de la unidad. */
    public static function calcular(Unit $unit): array
    {
        $mejor = ['estado' => null, 'pagado' => 0.0, 'objetivo' => 0.0, 'reserva' => null];

        $reservas = Reservation::with('payments')->where('unit_id', $unit->id)
            ->whereNotIn('status', self::MUERTAS)->get();

        foreach ($reservas as $r) {
            $pagado = (float) $r->payments
                ->reject(fn ($p) => in_array($p->payment_type, ['legal', 'credit'], true))
                ->sum(fn ($p) => (float) $p->paid_amount > 0 ? (float) $p->paid_amount : ($p->status === 'paid' ? (float) $p->amount : 0));
            if ($pagado <= 0) continue;

            $objetivo = (float) (PaymentPlanHelper::calculatePaymentBreakdown($r)['pago_inicial_sin_legales'] ?? 0);
            $estado = $objetivo > 0 && $pagado >= $objetivo - 1 ? 'SOLD' : 'RESERVED';

            if ($mejor['estado'] === null || ($estado === 'SOLD' && $mejor['estado'] !== 'SOLD') || ($estado === $mejor['estado'] && $pagado > $mejor['pagado'])) {
                $mejor = ['estado' => $estado, 'pagado' => $pagado, 'objetivo' => $objetivo, 'reserva' => $r];
            }
        }

        return $mejor;
    }

    /** Aplica el estado calculado. Devuelve [antes, después] si cambió, o null. */
    public static function sincronizar(?Unit $unit, bool $guardar = true): ?array
    {
        if (! $unit) return null;
        $c = self::calcular($unit);
        if (! $c['estado']) return null;

        $antes = (string) $unit->status;
        // Se respeta la grafía de cada proyecto (Makai en mayúsculas, Bahía Mar en minúsculas).
        $nuevo = $antes !== '' && $antes === strtolower($antes) ? strtolower($c['estado']) : $c['estado'];
        if (strtoupper($antes) === $c['estado'] && ! $unit->reserved_until) return null;

        if ($guardar) {
            // Con dinero pagado ya no hay temporizador de 48 h que la libere.
            $unit->forceFill(['status' => $nuevo, 'reserved_until' => null])->saveQuietly();
        }

        return [$antes, $nuevo];
    }
}
