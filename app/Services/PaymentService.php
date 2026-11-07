<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Payment;
use App\Helpers\PaymentPlanHelper;
use Carbon\Carbon;
use DateTime;
use DateInterval;

class PaymentService
{
    /**
     * Generate all payments for a reservation after contract approval
     */
    public static function generatePayments(Reservation $reservation)
    {
        // Se conservan los pagos con dinero o comprobante (la reserva/seña, cuotas
        // pagadas, abonos parciales y comprobantes en revisión) y se rehace el
        // resto. Borrar uno de ésos perdería su recibo y el progreso pagado.
        $kept = $reservation->payments()->get()->filter(fn (Payment $p) => self::mustKeep($p));
        $reservation->payments()->whereNotIn('id', $kept->pluck('id'))->delete();
        
        // Get payment breakdown
        $breakdown = PaymentPlanHelper::calculatePaymentBreakdown($reservation);
        
        $payments = [];
        
        // Use the configured plan start date (set by the admin in the budget form).
        // Fall back to the reservation creation date, then today.
        $startDate = $reservation->payment_start_date ?? $reservation->created_at ?? now();
        if (!($startDate instanceof \Carbon\Carbon)) {
            $startDate = \Carbon\Carbon::parse($startDate);
        }
        
        // 1. Pago Inicial — sólo el porcentaje del precio de la unidad.
        //    Los costos legales van como cuota aparte (ver 1b) para que el
        //    cliente vea con claridad qué corresponde al inmueble y qué no.
        $payments[] = [
            'payment_type' => 'initial',
            'installment_number' => null,
            'label' => __('Pago inicial').' ('.$breakdown['porcentaje_inicial'].'%)',
            'amount' => $breakdown['pago_inicial_sin_legales'],
            'due_date' => $startDate->format('Y-m-d'),
            'status' => 'pending',
        ];

        // 1b. Costos legales — concepto separado que vence junto al inicial.
        if ($breakdown['costos_legales'] > 0) {
            $payments[] = [
                'payment_type' => 'legal',
                'installment_number' => null,
                'label' => __('Costos legales'),
                'amount' => $breakdown['costos_legales'],
                'due_date' => $startDate->format('Y-m-d'),
                'status' => 'pending',
            ];
        }

        // 2. Pagos de Construcción (cuotas o pago único)
        if ($breakdown['cantidad_cuotas'] > 0) {
            // Generar cuotas individuales
            $fechaInicio = clone $startDate;
            for ($i = 1; $i <= $breakdown['cantidad_cuotas']; $i++) {
                $fecha = clone $fechaInicio;
                $fecha->add(new \DateInterval('P' . $i . 'M'));
                
                $payments[] = [
                    'payment_type' => 'installment',
                    'installment_number' => $i,
                    'label' => __('Cuota :n de :total', ['n' => $i, 'total' => $breakdown['cantidad_cuotas']]),
                    'amount' => $breakdown['cuota'],
                    'due_date' => $fecha->format('Y-m-d'),
                    'status' => 'pending',
                ];
            }
        } elseif ($breakdown['pago_construccion'] > 0) {
            // Pago único de construcción
            $dueDate = clone $startDate;
            $dueDate->addMonths(6);
            $payments[] = [
                'payment_type' => 'construction',
                'installment_number' => null,
                'label' => __('Pago en construcción').' ('.$breakdown['porcentaje_construccion'].'%)',
                'amount' => $breakdown['pago_construccion'],
                'due_date' => $dueDate->format('Y-m-d'),
                'status' => 'pending',
            ];
        }
        
        // 3. Pago de Entrega
        if ($breakdown['pago_entrega'] > 0) {
            $dueDate = clone $startDate;
            $dueDate->addYear();
            $payments[] = [
                'payment_type' => 'delivery',
                'installment_number' => null,
                'label' => __('Pago en entrega').' ('.$breakdown['porcentaje_entrega'].'%)',
                'amount' => $breakdown['pago_entrega'],
                'due_date' => $dueDate->format('Y-m-d'),
                'status' => 'pending',
            ];
        }
        
        // La reserva y el inicial son un solo pago (Miguel, 5 nov): lo ya
        // conservado se descuenta del calendario nuevo, empezando por el inicial.
        $payments = self::discountKept($payments, (float) $kept->sum('amount'));

        // Create all payments. approval_status stays null until the client
        // submits a receipt — otherwise every installment would show "en revisión".
        foreach ($payments as $paymentData) {
            $paymentData['approval_status'] = null;
            $reservation->payments()->create($paymentData);
        }
        
        return $reservation->payments()->count();
    }
    
    /**
     * Pagos que sobreviven a rehacer el calendario: pagados, con abono o con
     * un comprobante subido.
     */
    public static function mustKeep(Payment $p): bool
    {
        return $p->status === 'paid'
            || (float) $p->paid_amount > 0
            || ! empty($p->receipt_path)
            || $p->approval_status === 'pending';
    }

    /**
     * Resta $credit de los pagos nuevos en orden (inicial, legales, cuotas,
     * construcción, entrega). Los que quedan en 0 se quitan; el que se reduce
     * lo dice en la etiqueta. Así el calendario suma siempre el precio más
     * los legales, contando lo que ya se pagó (empezando por la reserva).
     */
    public static function discountKept(array $payments, float $credit): array
    {
        $credit = round($credit, 2);
        if ($credit <= 0) {
            return $payments;
        }

        $out = [];
        foreach ($payments as $p) {
            $amount = round((float) $p['amount'], 2);
            if ($credit > 0) {
                $take = min($credit, $amount);
                $credit = round($credit - $take, 2);
                $amount = round($amount - $take, 2);
                if ($amount <= 0) {
                    continue;
                }
                if ($take > 0) {
                    // Dentro del paréntesis final, que es lo que enseña display_label.
                    $nota = __('ya pagado').' $'.number_format($take, 2);
                    $p['label'] = preg_match('/\)\s*$/u', $p['label'])
                        ? preg_replace('/\)\s*$/u', ' − '.$nota.')', $p['label'])
                        : $p['label'].' ('.$nota.')';
                }
            }
            $p['amount'] = $amount;
            $out[] = $p;
        }

        return $out;
    }

    /**
     * Check if reservation can have payments (contract signed)
     */
    public static function canGeneratePayments(Reservation $reservation)
    {
        return in_array($reservation->status, ['contract_signed', 'signed']);
    }
    
    /**
     * Get payment status for display
     */
    public static function getPaymentStatus(Payment $payment)
    {
        if ($payment->isPaid()) {
            return 'paid';
        }
        
        if ($payment->isOverdue()) {
            return 'overdue';
        }
        
        if ($payment->due_date > now()) {
            return 'future';
        }
        
        return 'pending';
    }
    
    /**
     * Process payment upload
     */
    public static function processPayment(Payment $payment, $receiptFile, $paymentMethod = 'transfer')
    {
        if (!$receiptFile) {
            throw new \Exception(__('Debe adjuntar un comprobante de pago'));
        }
        
        // Upload receipt
        $filename = 'receipt_' . $payment->id . '_' . time() . '.' . $receiptFile->getClientOriginalExtension();
        $receiptFile->move(public_path('receipts'), $filename);
        $receiptPath = 'receipts/' . $filename;
        
        // Mark payment as paid
        $payment->markAsPaid($paymentMethod, $receiptPath);
        
        return $payment;
    }
    
    /**
     * Check if all payments are paid
     */
    public static function isFullyPaid(Reservation $reservation)
    {
        $totalPayments = $reservation->payments()->count();
        $paidPayments = $reservation->payments()->where('status', 'paid')->count();
        
        return $totalPayments > 0 && $totalPayments === $paidPayments;
    }
    
    /**
     * Get payment summary
     */
    public static function getPaymentSummary(Reservation $reservation)
    {
        $payments = $reservation->payments;
        
        return [
            'total' => $payments->count(),
            'paid' => $payments->where('status', 'paid')->count(),
            'pending' => $payments->where('status', 'pending')->count(),
            'overdue' => $payments->where('status', 'overdue')->count(),
            'total_amount' => $payments->sum('amount'),
            'paid_amount' => $payments->where('status', 'paid')->sum('amount'),
            'pending_amount' => $payments->where('status', 'pending')->sum('amount'),
        ];
    }
}
