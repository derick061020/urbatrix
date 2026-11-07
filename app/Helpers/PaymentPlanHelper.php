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
        ];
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
