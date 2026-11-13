<?php

namespace App\Helpers;

class PaymentPlanHelper
{
    /**
     * Get payment plan configuration based on plan type
     */
    public static function getPlanConfiguration($planType)
    {
        switch ($planType) {
            case 'A':
                return [
                    'payment_initial_percentage' => 30,
                    'payment_construction_percentage' => 40,
                    'payment_delivery_percentage' => 30,
                    'legal_costs' => 500,
                    'payment_installments' => 0,
                    'description' => 'Plan A: 30% al firmar + $500 legales, 40% durante construcción, 30% a la entrega'
                ];
                
            case 'B':
                return [
                    'payment_initial_percentage' => 40,
                    'payment_construction_percentage' => 30,
                    'payment_delivery_percentage' => 30,
                    'legal_costs' => 500,
                    'payment_installments' => 5,
                    'description' => 'Plan B: 40% al firmar + $500 legales, 30% en 5 cuotas, 30% a la entrega'
                ];
                
            case 'C':
                return [
                    'payment_initial_percentage' => 50,
                    'payment_construction_percentage' => 20,
                    'payment_delivery_percentage' => 30,
                    'legal_costs' => 500,
                    'payment_installments' => 8,
                    'description' => 'Plan C: 50% al firmar + $500 legales, 20% en 8 cuotas, 30% a la entrega'
                ];
                
            default:
                return [
                    'payment_initial_percentage' => 30,
                    'payment_construction_percentage' => 40,
                    'payment_delivery_percentage' => 30,
                    'legal_costs' => 500,
                    'payment_installments' => 0,
                    'description' => 'Plan Personalizado: Configuración flexible'
                ];
        }
    }
    
    /**
     * Calculate payment breakdown for a reservation
     */
    public static function calculatePaymentBreakdown($reservation)
    {
        $totalPrice = floatval($reservation->unit_price);
        
        if ($reservation->payment_initial_percentage > 0) {
            $initialPercentage = floatval($reservation->payment_initial_percentage);
            $constructionPercentage = floatval($reservation->payment_construction_percentage);
            $deliveryPercentage = floatval($reservation->payment_delivery_percentage);
            $legalCosts = floatval($reservation->legal_costs);
            $installments = intval($reservation->payment_installments);
        } else {
            $config = self::getPlanConfiguration($reservation->payment_method);
            $initialPercentage = $config['payment_initial_percentage'];
            $constructionPercentage = $config['payment_construction_percentage'];
            $deliveryPercentage = $config['payment_delivery_percentage'];
            $legalCosts = $config['legal_costs'];
            $installments = $config['payment_installments'];
        }
        
        // Dynamic calculations based on current price
        $pagoInicialSinLegales = $totalPrice * $initialPercentage / 100;
        $pagoConstruccion = $totalPrice * $constructionPercentage / 100;
        $pagoEntrega = $totalPrice * $deliveryPercentage / 100;
        
        // Total a desembolsar a la firma: el inicial más los costos legales.
        // Ojo: son dos conceptos separados del plan de pagos (dos cuotas
        // distintas); esta suma existe sólo para mostrar el desembolso total.
        $pagoInicialConLegales = $pagoInicialSinLegales + $legalCosts;

        // Calculate installment amount if there are installments
        $cuota = $installments > 0 ? $pagoConstruccion / $installments : 0;

        return [
            // Compatibilidad: 'pago_inicial' históricamente incluía los legales.
            'pago_inicial' => $pagoInicialConLegales,
            'pago_inicial_sin_legales' => $pagoInicialSinLegales,
            'total_al_firmar' => $pagoInicialConLegales,
            'pago_construccion' => $pagoConstruccion,
            'pago_entrega' => $pagoEntrega,
            'costos_legales' => $legalCosts,
            'cantidad_cuotas' => $installments,
            'cuota' => $cuota,
            'porcentaje_inicial' => $initialPercentage,
            'porcentaje_construccion' => $constructionPercentage,
            'porcentaje_entrega' => $deliveryPercentage,
            'total_sin_legales' => $totalPrice,
            'total_con_legales' => $totalPrice + $legalCosts,
            // La reserva y el inicial son un solo pago (Miguel, 5 nov): lo que
            // ya entró como reserva se descuenta de lo que se paga a la firma.
            'reserva_pagada' => $reservaPagada = self::reservaPagada($reservation),
            'pendiente_al_firmar' => max(0, $pagoInicialConLegales - $reservaPagada),
            // …y en porcentajes (Derick, 13 nov): la reserva es su % del precio
            // (5.000 de 405.000 = 1,23 %) y el inicial, lo que falta hasta el %
            // pactado (23,77 %). Juntos, el 25 % acordado con el cliente.
            'porcentaje_reserva' => $pctReserva = $totalPrice > 0 ? round($reservaPagada / $totalPrice * 100, 2) : 0,
            'porcentaje_inicial_neto' => max(0, round($initialPercentage - $pctReserva, 2)),
            'pago_inicial_neto' => max(0, $pagoInicialSinLegales - $reservaPagada),
            // Intervalo de las cuotas de construcción (mensual, trimestral, hitos…).
            'intervalo' => $intervalo = self::intervalo($reservation),
            'intervalo_texto' => self::intervaloTexto($intervalo),
        ];
    }

    /** Intervalos de las cuotas: clave => meses entre cuota y cuota (null = por hitos de obra). */
    public const INTERVALOS = [
        'mensual' => 1, 'bimestral' => 2, 'trimestral' => 3, 'cuatrimestral' => 4,
        'semestral' => 6, 'anual' => 12, 'hitos' => null,
    ];

    /** Opciones del selector «Intervalo de cuotas». */
    public static function intervaloOpciones(): array
    {
        return [
            'mensual'       => __('Mensual'),
            'bimestral'     => __('Bimestral (cada 2 meses)'),
            'trimestral'    => __('Trimestral (cada 3 meses)'),
            'cuatrimestral' => __('Cuatrimestral (cada 4 meses)'),
            'semestral'     => __('Semestral (cada 6 meses)'),
            'anual'         => __('Anual'),
            'hitos'         => __('Por hitos de obra'),
        ];
    }

    public static function intervalo($reservation): string
    {
        $k = (string) ($reservation->payment_interval ?? '');
        return array_key_exists($k, self::INTERVALOS) ? $k : 'mensual';
    }

    /** «mensuales», «trimestrales», «por hitos de obra»… para «8 cuotas trimestrales». */
    public static function intervaloTexto(string $k): string
    {
        return [
            'mensual' => __('mensuales'), 'bimestral' => __('bimestrales'), 'trimestral' => __('trimestrales'),
            'cuatrimestral' => __('cuatrimestrales'), 'semestral' => __('semestrales'), 'anual' => __('anuales'),
            'hitos' => __('por hitos de obra'),
        ][$k] ?? __('mensuales');
    }

    /** 23.77 → «23.77», 25.00 → «25». */
    public static function pct($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    }

    /**
     * Calendario de las cuotas de construcción: [n, fecha (Carbon), label, monto].
     * Cada cuota cae a «intervalo» meses de la anterior, contando desde la fecha
     * de inicio. Por hitos, cada una lleva el nombre y la fecha estimada del hito
     * (si falta la fecha, se reparte mensual).
     */
    public static function calendarioCuotas($reservation, ?array $breakdown = null): array
    {
        $breakdown ??= self::calculatePaymentBreakdown($reservation);
        $n = (int) $breakdown['cantidad_cuotas'];
        if ($n <= 0) return [];

        $inicio = $reservation->payment_start_date ?? $reservation->created_at ?? now();
        $inicio = \Carbon\Carbon::parse($inicio)->startOfDay();
        $intervalo = $breakdown['intervalo'] ?? self::intervalo($reservation);
        $paso = self::INTERVALOS[$intervalo] ?? 1;
        $hitos = array_values((array) ($reservation->payment_milestones ?? []));

        $out = [];
        $anterior = $inicio;
        for ($i = 1; $i <= $n; $i++) {
            $hito = $intervalo === 'hitos' ? ($hitos[$i - 1] ?? []) : [];
            if ($intervalo === 'hitos') {
                // Hito sin fecha: un mes después del hito anterior.
                $fecha = ! empty($hito['fecha']) ? \Carbon\Carbon::parse($hito['fecha']) : $anterior->copy()->addMonthsNoOverflow(1);
                $anterior = $fecha;
            } else {
                $fecha = $inicio->copy()->addMonthsNoOverflow($i * $paso);
            }
            $nombre = trim((string) ($hito['nombre'] ?? ''));
            $out[] = [
                'n'     => $i,
                'fecha' => $fecha,
                'label' => $intervalo === 'hitos'
                    ? ($nombre !== '' ? $nombre.' ('.__('hito :n de :total', ['n' => $i, 'total' => $n]).')' : __('Hito :n de :total', ['n' => $i, 'total' => $n]))
                    : __('Cuota :n de :total', ['n' => $i, 'total' => $n]),
                'hito'  => $nombre,
                'monto' => (float) $breakdown['cuota'],
            ];
        }

        return $out;
    }

    /** Hitos que llegan del formulario (array o JSON del envío por trozos), limpios. */
    public static function hitosDesdeRequest($input): ?array
    {
        if (is_string($input)) $input = json_decode($input, true);
        if (! is_array($input)) return null;
        $out = [];
        foreach (array_values($input) as $h) {
            if (! is_array($h)) continue;
            $fecha = trim((string) ($h['fecha'] ?? ''));
            $out[] = [
                'nombre' => mb_substr(trim((string) ($h['nombre'] ?? '')), 0, 120),
                'fecha'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null,
            ];
        }
        return $out ?: null;
    }

    /**
     * Lo pagado como reserva/seña: el pago `reservation` (alta desde el CRM) o
     * el `initial` «Reserva (seña)» que deja Stripe.
     */
    public static function reservaPagada($reservation): float
    {
        if (! $reservation instanceof \App\Models\Reservation || ! $reservation->exists) {
            return 0.0;
        }

        return (float) $reservation->payments
            ->filter(fn ($p) => $p->payment_type === 'reservation'
                || ($p->payment_type === 'initial' && str_starts_with((string) $p->label, 'Reserva')))
            ->sum(fn ($p) => (float) $p->paid_amount > 0 ? (float) $p->paid_amount : ($p->status === 'paid' ? (float) $p->amount : 0));
    }
    
    /**
     * Validate that percentages sum to 100%
     */
    public static function validatePercentages($initial, $construction, $delivery)
    {
        $total = $initial + $construction + $delivery;
        
        if (abs($total - 100) > 0.01) {
            throw new \Exception("Los porcentajes deben sumar 100%. Actual: {$total}%");
        }
        
        return true;
    }
}
