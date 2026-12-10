@extends('layouts.main_admin')
@section('title', __('Selector de Pagos - Admin Panel'))
@php 
    $activeRoute = 'crm.pagos'; 
    
    // Calculate payment plan using the helper
    $paymentBreakdown = \App\Helpers\PaymentPlanHelper::calculatePaymentBreakdown($reservation);
    
    // Create payment plan structure
    $paymentPlan = [];
    
    // Initial payment — sólo el % del precio; los legales van aparte.
    if ($paymentBreakdown['pago_inicial_sin_legales'] > 0) {
        $paymentPlan[] = [
            'type' => 'initial',
            'label' => 'Pago Inicial',
            'amount' => $paymentBreakdown['pago_inicial_sin_legales'],
            'percentage' => $paymentBreakdown['porcentaje_inicial'],
            'description' => 'Porcentaje inicial del precio de la unidad',
            'installment_number' => null,
            'due_date' => $reservation->created_at->addDays(7)->format('Y-m-d'),
            'order' => 1
        ];
    }

    // Costos legales — concepto independiente que vence con el pago inicial.
    if ($paymentBreakdown['costos_legales'] > 0) {
        $paymentPlan[] = [
            'type' => 'legal',
            'label' => 'Costos legales',
            'amount' => $paymentBreakdown['costos_legales'],
            'percentage' => null,
            'description' => 'Cargo independiente del precio de la unidad',
            'installment_number' => null,
            'due_date' => $reservation->created_at->addDays(7)->format('Y-m-d'),
            'order' => 2
        ];
    }
    
    // Construction installments
    if ($paymentBreakdown['cantidad_cuotas'] > 0) {
        for ($i = 1; $i <= $paymentBreakdown['cantidad_cuotas']; $i++) {
            $paymentPlan[] = [
                'type' => 'installment',
                'label' => "Cuota {$i} de Construcción",
                'amount' => $paymentBreakdown['cuota'],
                'percentage' => round($paymentBreakdown['porcentaje_construccion'] / $paymentBreakdown['cantidad_cuotas'], 2),
                'description' => "Cuota mensual de construcción",
                'installment_number' => $i,
                'due_date' => $reservation->created_at->addMonths($i)->format('Y-m-d'),
                'order' => 10 + $i
            ];
        }
    }
    
    // Delivery payment
    if ($paymentBreakdown['pago_entrega'] > 0) {
        $paymentPlan[] = [
            'type' => 'delivery',
            'label' => 'Pago de Entrega',
            'amount' => $paymentBreakdown['pago_entrega'],
            'percentage' => $paymentBreakdown['porcentaje_entrega'],
            'description' => 'Pago final de entrega',
            'installment_number' => null,
            'due_date' => $reservation->created_at->addMonths($paymentBreakdown['cantidad_cuotas'] + 6)->format('Y-m-d'),
            'order' => 100
        ];
    }
    
    // Sort by order
    usort($paymentPlan, function($a, $b) {
        return $a['order'] <=> $b['order'];
    });
    
    // Get existing payments and map them to plan
    $existingPayments = $payments->keyBy(function($payment) {
        return $payment->payment_type . '_' . ($payment->installment_number ?? '0');
    });
    
    // Calculate statistics
    $totalPlanAmount = array_sum(array_column($paymentPlan, 'amount'));
    $paidAmount = $payments->where('status', 'paid')->sum('amount');
    $pendingAmount = $totalPlanAmount - $paidAmount;
    $paidCount = $payments->where('status', 'paid')->count();
    $pendingCount = $payments->where('status', 'pending')->count();
    $overdueCount = $payments->where('status', 'overdue')->count() +
                   $payments->where('status', 'pending')->filter(function($p) {
                       return $p->due_date < now();
                   })->count();

    // ── Reserva (seña) como hito propio del timeline ──
    // La seña pagada (registrada con type 'initial' y label "Reserva (seña)…") se
    // mostraba absorbida dentro de "Pago Inicial". La separamos en su propia fila.
    $senaPayment = $payments->first(function($p) {
        return $p->status === 'paid' && \Illuminate\Support\Str::startsWith($p->label ?? '', 'Reserva (seña)');
    });
    if (! $senaPayment && $reservation->paid_at) {
        $senaPayment = $payments->first(function($p) use ($reservation) {
            return $p->status === 'paid'
                && $p->payment_type === 'initial'
                && (float) $p->amount === (float) ($reservation->reservation_fee ?? 0);
        });
    }
    // Evitar que la seña marque "Pago Inicial" como pagado
    if ($senaPayment) {
        $existingPayments = $existingPayments->reject(fn($p) => $p->id === $senaPayment->id);
    }
    // Anteponer el hito "Reserva (seña)" al plan
    array_unshift($paymentPlan, [
        'type'               => 'reservation',
        'is_reservation'     => true,
        'payment'            => $senaPayment,
        'label'              => 'Reserva',
        'amount'             => (float) ($senaPayment->amount ?? $reservation->reservation_fee ?? 0),
        'percentage'         => $totalPlanAmount > 0
            ? round(((float) ($senaPayment->amount ?? $reservation->reservation_fee ?? 0) / $totalPlanAmount) * 100, 2)
            : 0,
        'description'        => 'Pago de reserva para asegurar la unidad',
        'installment_number' => null,
        'due_date'           => optional($senaPayment->paid_at ?? $reservation->created_at)->format('Y-m-d'),
        'order'              => 0,
    ]);
@endphp

@section('content')
<div class="w-full bg-[#f9f8f6] px-2 py-4 sm:p-10 overflow-auto min-h-screen">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-4xl font-semibold text-[#625441]">{{ __('Selector de Pagos') }}</h1>
                <p class="text-[#625441] mt-1">{{ __('Administración de pagos según plan de financiamiento') }}</p>
            </div>
            <div class="flex gap-3">
                <a href="/admin/crm/expedientes" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Volver
                </a>
            </div>
        </div>
        
        <!-- Expediente Info -->
        <div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div>
                        <span class="text-xs text-[#9b9b9b]" style="font-family:monospace;">EXP-{{ str_pad($reservation->id, 4, '0', STR_PAD_LEFT) }}</span>
                        <h2 class="text-xl font-semibold text-[#625441]">{{ $reservation->first_name }} {{ $reservation->last_name }}</h2>
                        <div class="text-sm text-[#806f56]" style="font-family:monospace;">
                            {{ $reservation->unit_name ?? optional($reservation->unit)->name ?? 'Sin unidad' }}
                            @if($reservation->reservation_code) · Código: {{ $reservation->reservation_code }} @endif
                            · Precio: ${{ number_format($reservation->unit_price ?? 0, 2, '.', ',') }}
                        </div>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button onclick="openImportPlanModal()" class="bg-[#625441] text-white rounded px-3 py-1.5 text-xs font-semibold hover:bg-[#4f4435] flex items-center gap-1.5"><i class="pi pi-sparkles text-[11px]"></i> {{ __('Subir plan de pagos') }}</button>
                    <button onclick="openWireTransferModal()" class="border border-[#667b6a] text-[#667b6a] rounded px-3 py-1.5 text-xs font-semibold hover:bg-[#667b6a]/10">{{ __('Datos transferencia') }}</button>
                    <a href="/dashboard?reservation={{ $reservation->id }}" class="bg-[#667b6a] text-white rounded px-3 py-1.5 text-xs font-semibold hover:bg-[#5a6d5e]">{{ __('Ver Expediente') }}</a>
                </div>
            </div>
        </div>
        
        <!-- Payment Plan Summary -->
        <div class="bg-white rounded-lg p-6 border border-gray-200 mb-6">
            <h3 class="text-lg font-semibold text-[#625441] mb-4">{{ __('Resumen del Plan de Pagos') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#667b6a]">{{ $paymentBreakdown['porcentaje_inicial'] }}%</div>
                    <div class="text-sm text-[#806f56]">{{ __('Inicial') }}</div>
                    <div class="text-xs text-gray-500">${{ number_format($paymentBreakdown['pago_inicial'], 2, '.', ',') }}</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#667b6a]">{{ $paymentBreakdown['cantidad_cuotas'] }}</div>
                    <div class="text-sm text-[#806f56]">{{ __('Cuotas') }}</div>
                    <div class="text-xs text-gray-500">${{ number_format($paymentBreakdown['cuota'], 2, '.', ',') }} c/u</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-[#667b6a]">{{ $paymentBreakdown['porcentaje_entrega'] }}%</div>
                    <div class="text-sm text-[#806f56]">{{ __('Entrega') }}</div>
                    <div class="text-xs text-gray-500">${{ number_format($paymentBreakdown['pago_entrega'], 2, '.', ',') }}</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-purple-600">{{ round(($paidAmount / $totalPlanAmount) * 100, 1) }}%</div>
                    <div class="text-sm text-[#806f56]">{{ __('Progreso') }}</div>
                    <div class="text-xs text-gray-500">${{ number_format($paidAmount, 2, '.', ',') }} pagados</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-600">{{ __('Pagados') }}</p>
                    <p class="text-lg font-semibold text-green-900">{{ $paidCount }}</p>
                </div>
            </div>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-600">{{ __('Pendientes') }}</p>
                    <p class="text-lg font-semibold text-blue-900">{{ $pendingCount }}</p>
                </div>
            </div>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-red-500 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-600">{{ __('Vencidos') }}</p>
                    <p class="text-lg font-semibold text-red-900">{{ $overdueCount }}</p>
                </div>
            </div>
        </div>
        <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-purple-500 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-purple-600">{{ __('Total Recaudado') }}</p>
                    <p class="text-lg font-semibold text-purple-900">${{ number_format($paidAmount, 2, '.', ',') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Timeline -->
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="bg-gray-50 px-6 py-3 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800">{{ __('Plan de Pagos') }}</h3>
                <div class="flex gap-2">
                    <button onclick="expandAllPayments()" class="text-sm bg-gray-200 text-gray-700 px-3 py-1 rounded hover:bg-gray-300">{{ __('Expandir Todos') }}</button>
                    <button onclick="collapseAllPayments()" class="text-sm bg-gray-200 text-gray-700 px-3 py-1 rounded hover:bg-gray-300">{{ __('Contraer Todos') }}</button>
                    <button onclick="exportPayments()" class="bg-purple-600 text-white px-3 py-1 rounded text-sm hover:bg-purple-700">{{ __('Exportar') }}</button>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <!-- Progress Bar -->
            <div class="mb-8">
                <div class="flex justify-between text-sm text-gray-600 mb-2">
                    <span>{{ __('Progreso del Plan') }}</span>
                    <span>{{ round(($paidAmount / $totalPlanAmount) * 100, 1) }}% Completado</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-3">
                    <div class="bg-gradient-to-r from-green-400 to-green-600 h-3 rounded-full transition-all duration-500" style="width: {{ round(($paidAmount / $totalPlanAmount) * 100, 1) }}%"></div>
                </div>
            </div>
            
            <!-- Payment Items -->
            <div class="space-y-4">
                @foreach($paymentPlan as $index => $paymentItem)
                    @php
                        $paymentKey = $paymentItem['type'] . '_' . ($paymentItem['installment_number'] ?? '0');
                        $existingPayment = ($paymentItem['is_reservation'] ?? false)
                            ? ($paymentItem['payment'] ?? null)
                            : $existingPayments->get($paymentKey);
                        $isPaid = $existingPayment && $existingPayment->status === 'paid';
                        $isPending = $existingPayment && $existingPayment->status === 'pending';
                        $isOverdue = $existingPayment && ($existingPayment->status === 'overdue' || ($existingPayment->status === 'pending' && $existingPayment->due_date < now()));
                        $statusColor = $isPaid ? 'green' : ($isOverdue ? 'red' : 'blue');
                        $statusIcon = $isPaid ? 'check-circle' : ($isOverdue ? 'exclamation-circle' : 'clock');
                    @endphp
                    
                    <div class="payment-item border border-gray-200 rounded-lg overflow-hidden {{ $isPaid ? 'bg-green-50' : ($isOverdue ? 'bg-red-50' : 'bg-white') }}" data-payment-id="{{ $existingPayment->id ?? 0 }}">
                        <div class="p-4">
                            <div class="flex items-center justify-between cursor-pointer" onclick="togglePaymentDetails({{ $index }})">
                                <div class="flex items-center gap-4">
                                    <!-- Status Icon -->
                                    <div class="w-10 h-10 bg-{{ $statusColor }}-100 rounded-full flex items-center justify-center">
                                        <svg class="w-5 h-5 text-{{ $statusColor }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                    
                                    <!-- Payment Info -->
                                    <div>
                                        <div class="flex items-center gap-3">
                                            <h4 class="font-semibold text-gray-800">{{ $paymentItem['label'] }}</h4>
                                            <span class="px-2 py-1 text-xs bg-{{ $statusColor }}-100 text-{{ $statusColor }}-800 rounded-full">
                                                {{ $isPaid ? 'Pagado' : ($isOverdue ? 'Vencido' : 'Pendiente') }}
                                            </span>
                                        </div>
                                        <div class="text-sm text-gray-600 mt-1">
                                            {{ $paymentItem['description'] }}@if($paymentItem['percentage'] !== null) · {{ $paymentItem['percentage'] }}% del total @endif
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Amount and Actions -->
                                <div class="flex items-center gap-4">
                                    <div class="text-right">
                                        <div class="text-lg font-bold text-gray-800">${{ number_format($paymentItem['amount'], 2, '.', ',') }}</div>
                                        <div class="text-sm text-gray-500">Vence: {{ \Carbon\Carbon::parse($paymentItem['due_date'])->format('d/m/Y') }}</div>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <div class="flex gap-2">
                                        @if($isPaid && $existingPayment)
                                            <a href="{{ route('payments.receipt', $existingPayment) }}" target="_blank" class="bg-[#667b6a] text-white px-3 py-1 rounded text-sm hover:bg-[#5a6d5e]">
                                                Comprobante
                                            </a>
                                        @endif
                                        @if(!$isPaid)
                                            <button onclick="markAsPaid({{ $existingPayment->id ?? 0 }}, '{{ $paymentItem['type'] }}', '{{ $paymentItem['installment_number'] ?? '' }}', {{ $paymentItem['amount'] }}, '{{ $paymentItem['due_date'] }}')" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                                Marcar Pagado
                                            </button>
                                        @endif
                                        
                                        <button onclick="editPayment({{ $existingPayment->id ?? 0 }})" class="bg-yellow-600 text-white px-3 py-1 rounded text-sm hover:bg-yellow-700">
                                            Editar
                                        </button>
                                        
                                        <button class="text-gray-400 hover:text-gray-600">
                                            <svg class="w-5 h-5 transform transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Expandable Details -->
                            <div id="payment-details-{{ $index }}" class="hidden mt-4 pt-4 border-t border-gray-200">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <h5 class="font-semibold text-gray-700 mb-2">{{ __('Detalles del Pago') }}</h5>
                                        <div class="space-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Tipo:</span>
                                                <span class="font-medium">{{ ucfirst($paymentItem['type']) }}</span>
                                            </div>
                                            @if($paymentItem['installment_number'])
                                                <div class="flex justify-between">
                                                    <span class="text-gray-600">{{ __('Cuota N°:') }}</span>
                                                    <span class="font-medium">{{ $paymentItem['installment_number'] }}</span>
                                                </div>
                                            @endif
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Monto:</span>
                                                <span class="font-medium">${{ number_format($paymentItem['amount'], 2, '.', ',') }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Porcentaje:</span>
                                                <span class="font-medium">{{ $paymentItem['percentage'] !== null ? $paymentItem['percentage'].'%' : '—' }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Vencimiento:</span>
                                                <span class="font-medium">{{ \Carbon\Carbon::parse($paymentItem['due_date'])->format('d/m/Y') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    @if($existingPayment)
                                        <div>
                                            <h5 class="font-semibold text-gray-700 mb-2">{{ __('Estado del Pago') }}</h5>
                                            <div class="space-y-2 text-sm">
                                                <div class="flex justify-between">
                                                    <span class="text-gray-600">Estado:</span>
                                                    <span class="font-medium">{!! $existingPayment->status_label !!}</span>
                                                </div>
                                                @if($existingPayment->payment_method)
                                                    <div class="flex justify-between">
                                                        <span class="text-gray-600">{{ __('Método:') }}</span>
                                                        <span class="font-medium">{{ $existingPayment->payment_method_label }}</span>
                                                    </div>
                                                @endif
                                                @if($existingPayment->paid_at)
                                                    <div class="flex justify-between">
                                                        <span class="text-gray-600">{{ __('Fecha Pago:') }}</span>
                                                        <span class="font-medium">{{ \Carbon\Carbon::parse($existingPayment->paid_at)->format('d/m/Y H:i') }}</span>
                                                    </div>
                                                @endif
                                                @if($existingPayment->receipt_path)
                                                    <div class="flex justify-between">
                                                        <span class="text-gray-600">Comprobante:</span>
                                                        <a href="{{ $existingPayment->receipt_path }}" target="_blank" class="text-blue-600 hover:underline">{{ __('Ver Comprobante') }}</a>
                                                    </div>
                                                @endif
                                                @if($existingPayment->notes)
                                                    <div>
                                                        <span class="text-gray-600">Notas:</span>
                                                        <p class="mt-1 text-gray-700">{{ $existingPayment->notes }}</p>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-4xl w-full max-h-[90vh] overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4 flex justify-between items-center">
                <h3 class="text-xl font-bold text-white" id="modalTitle">{{ __('Registrar Pago') }}</h3>
                <button onclick="closePaymentModal()" class="text-white hover:text-gray-200">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="flex items-stretch">
            <div class="flex-1 min-w-0 p-6">
                <form id="paymentForm" class="space-y-4">
                    <input type="hidden" name="payment_id" id="paymentId">
                    <input type="hidden" name="payment_type" id="paymentType">
                    <input type="hidden" name="installment_number" id="installmentNumber">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Descripción') }}</label>
                            <input type="text" name="label" id="paymentLabel" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Monto') }}</label>
                            <input type="number" name="amount" id="paymentAmount" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Fecha de Vencimiento') }}</label>
                            <input type="date" name="due_date" id="paymentDueDate" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Estado') }}</label>
                            <select name="status" id="paymentStatus" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="pending">{{ __('Pendiente') }}</option>
                                <option value="paid">{{ __('Pagado') }}</option>
                                <option value="overdue">{{ __('Vencido') }}</option>
                                <option value="cancelled">{{ __('Cancelado') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Método de Pago') }}</label>
                            <select name="payment_method" id="paymentMethod" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Seleccionar...</option>
                                <option value="cash">{{ __('Efectivo') }}</option>
                                <option value="transfer">{{ __('Transferencia') }}</option>
                                <option value="check">{{ __('Cheque') }}</option>
                                <option value="card">{{ __('Tarjeta') }}</option>
                                <option value="other">{{ __('Otro') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Fecha de Pago') }}</label>
                            <input type="datetime-local" name="paid_at" id="paymentPaidAt" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Notas') }}</label>
                        <textarea name="notes" id="paymentNotes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="{{ __('Notas adicionales...') }}"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Boleta/Comprobante de Pago') }}</label>
                        {{-- El archivo no viaja en el POST del pago (es JSON):
                             se sube aparte al confirmar. --}}
                        <div id="paymentReceiptMorph"></div>
                        <input type="file" name="payment_receipt" id="paymentReceipt" accept=".pdf,.jpg,.jpeg,.png" class="hidden">
                    </div>
                    
                    @if(isset($existingPayment) && $existingPayment->receipt_path)
                    <div class="bg-gray-50 p-3 rounded-md">
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Comprobante Actual') }}</label>
                        <div class="flex items-center gap-3">
                            <a href="{{ asset($existingPayment->receipt_path) }}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm underline">
                                Ver comprobante
                            </a>
                            <button type="button" onclick="removeReceipt()" class="text-red-600 hover:text-red-800 text-sm">
                                Eliminar
                            </button>
                        </div>
                    </div>
                    @endif
                    
                    <div class="flex gap-3">
                        <button type="button" onclick="openWireTransferModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            Datos Transferencia
                        </button>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">{{ __('Guardar Pago') }}</button>
                        <button type="button" onclick="closePaymentModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400">{{ __('Cancelar') }}</button>
                    </div>
                </form>
            </div>
            @include('_partials.bank_panel')
            </div>
        </div>
    </div>
</div>

<!-- Wire Transfer Modal -->
<div id="wireTransferModal" class="fixed inset-0 bg-black bg-opacity-40 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#f2f5f8] flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg border border-[#eaecf0] flex items-center justify-center text-[#525866]"><i class="pi pi-building-columns"></i></div>
                <div class="text-[15px] font-bold text-[#222530] flex-1">{{ __('Datos para transferencia en USD') }}</div>
                <button type="button" onclick="closeWireTransferModal()" class="text-[#99a0ae] hover:text-[#2b303b] p-1"><i class="pi pi-times text-[12px]"></i></button>
            </div>
            <div id="wireTransferContent" style="width:794px;max-width:90vw;background:#f0efec">
                <div class="text-center py-8">
                    <i class="pi pi-spin pi-spinner text-[#99a0ae] text-[24px]"></i>
                    <div class="text-[13px] text-[#717784] mt-2">{{ __('Cargando datos...') }}</div>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-[#f2f5f8] flex items-center gap-2 justify-end bg-[#f5f7fa]">
                <button type="button" onclick="downloadWireTransferPDF()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg text-[13px] font-semibold text-white bg-[#5c7c68] border border-[#5c7c68] hover:bg-[#4a6354] hover:border-[#4a6354] transition-colors"><i class="pi pi-download"></i> {{ __('Descargar PDF') }}</button>
                <button type="button" onclick="closeWireTransferModal()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg text-[13px] font-semibold text-[#525866] bg-white border border-[#eaecf0] hover:bg-[#f5f7fa] transition-colors">{{ __('Cerrar') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Subir plan de pagos (IA) -->
<div id="importPlanModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200">
            <h3 class="text-lg font-bold text-[#625441] flex items-center gap-2"><i class="pi pi-sparkles"></i> {{ __('Subir plan de pagos') }}</h3>
            <button type="button" onclick="closeImportPlanModal()" class="text-gray-400 hover:text-gray-600"><i class="pi pi-times"></i></button>
        </div>
        <form id="importPlanForm" class="p-5 space-y-4">
            <p class="text-sm text-gray-600">{{ __('Sube el documento del plan de pagos (PDF o imagen). Lo leemos con IA y creamos las cuotas automáticamente.') }}</p>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">{{ __('Documento') }}</label>
                <input type="file" id="importPlanFile" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp" required
                       class="block w-full text-sm text-gray-700 border border-gray-300 rounded-lg cursor-pointer focus:outline-none file:mr-3 file:py-2 file:px-4 file:border-0 file:text-sm file:font-semibold file:bg-[#667b6a] file:text-white hover:file:bg-[#5a6d5e]">
                <p class="text-xs text-gray-400 mt-1">{{ __('PDF, JPG, PNG o WEBP · hasta 15 MB') }}</p>
            </div>
            <div>
                <span class="block text-sm font-semibold text-gray-700 mb-1">{{ __('¿Qué hago con las cuotas pendientes?') }}</span>
                <label class="flex items-start gap-2 text-sm text-gray-700 mb-1">
                    <input type="radio" name="mode" value="replace" checked class="mt-1">
                    <span>{{ __('Reemplazar las pendientes') }} <span class="text-gray-400">— {{ __('conserva las pagadas y con comprobante') }}</span></span>
                </label>
                <label class="flex items-start gap-2 text-sm text-gray-700">
                    <input type="radio" name="mode" value="append" class="mt-1">
                    <span>{{ __('Añadir a las que ya hay') }}</span>
                </label>
            </div>
            <div id="importPlanStatus" class="hidden text-sm rounded-lg px-3 py-2"></div>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeImportPlanModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-300">{{ __('Cancelar') }}</button>
                <button type="submit" id="importPlanSubmit" class="bg-[#625441] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#4f4435] flex items-center gap-2">
                    <span id="importPlanSpinner" class="hidden"><i class="pi pi-spin pi-spinner"></i></span>
                    <span id="importPlanBtnText">{{ __('Leer y crear cuotas') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@section('scripts')
<script>
let currentReservationId = {{ $reservation->id }};
let paymentPlan = @json($paymentPlan);
let existingPayments = @json($existingPayments);
let wireTransferUrl = "{{ route('reservations.wire', $reservation) }}";

// Open wire transfer modal — render the print sheet inside an iframe so its own
// CSS (defined in the document <head>) is preserved and the design shows correctly.
function openWireTransferModal() {
    const modal = document.getElementById('wireTransferModal');
    const content = document.getElementById('wireTransferContent');

    modal.classList.remove('hidden');
    content.innerHTML = `<iframe id="wire-iframe" src="${wireTransferUrl}" title="Datos para transferencia en USD" style="width:794px;max-width:90vw;height:72vh;border:0;display:block;background:#fff"></iframe>`;
}

// Close wire transfer modal
function closeWireTransferModal() {
    document.getElementById('wireTransferModal').classList.add('hidden');
}

// Download wire transfer PDF — print the already-loaded iframe.
function downloadWireTransferPDF() {
    const frame = document.getElementById('wire-iframe');
    if (frame && frame.contentWindow) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    } else {
        window.open(wireTransferUrl, '_blank');
    }
}

// Toggle payment details
function togglePaymentDetails(index) {
    const details = document.getElementById(`payment-details-${index}`);
    const arrow = event.currentTarget.querySelector('svg');
    
    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        arrow.classList.add('rotate-180');
    } else {
        details.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
}

// Expand/collapse all
function expandAllPayments() {
    document.querySelectorAll('[id^="payment-details-"]').forEach(el => {
        el.classList.remove('hidden');
    });
    document.querySelectorAll('.payment-item svg').forEach(el => {
        el.classList.add('rotate-180');
    });
}

function collapseAllPayments() {
    document.querySelectorAll('[id^="payment-details-"]').forEach(el => {
        el.classList.add('hidden');
    });
    document.querySelectorAll('.payment-item svg').forEach(el => {
        el.classList.remove('rotate-180');
    });
}

// Payment modal functions
function markAsPaid(paymentId, type, installmentNumber, amount, dueDate) {
    if (paymentId === 0) {
        // Create new payment
        document.getElementById('modalTitle').textContent = 'Registrar Pago';
        document.getElementById('paymentId').value = '';
        document.getElementById('paymentType').value = type;
        document.getElementById('installmentNumber').value = installmentNumber || '';
        document.getElementById('paymentLabel').value = paymentPlan.find(p => p.type === type && (p.installment_number || 0) == (installmentNumber || 0))?.label || '';
        document.getElementById('paymentAmount').value = amount;
        document.getElementById('paymentDueDate').value = dueDate;
        document.getElementById('paymentStatus').value = 'paid';
        document.getElementById('paymentPaidAt').value = new Date().toISOString().slice(0, 16);
    } else {
        // Update existing payment
        document.getElementById('modalTitle').textContent = 'Actualizar Pago';
        const payment = existingPayments.find(p => p.id == paymentId);
        if (payment) {
            document.getElementById('paymentId').value = paymentId;
            document.getElementById('paymentType').value = payment.payment_type;
            document.getElementById('installmentNumber').value = payment.installment_number || '';
            document.getElementById('paymentLabel').value = payment.label;
            document.getElementById('paymentAmount').value = payment.amount;
            document.getElementById('paymentDueDate').value = payment.due_date;
            document.getElementById('paymentStatus').value = payment.status;
            document.getElementById('paymentMethod').value = payment.payment_method || '';
            document.getElementById('paymentPaidAt').value = payment.paid_at ? new Date(payment.paid_at).toISOString().slice(0, 16) : '';
            document.getElementById('paymentNotes').value = payment.notes || '';
        }
    }
    
    document.getElementById('paymentModal').classList.remove('hidden');
}

function editPayment(paymentId) {
    markAsPaid(paymentId, '', '', 0, '');
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    document.getElementById('paymentForm').reset();
    // form.reset() no toca el componente de subida: hay que limpiarlo aparte
    var m = window.UploadMorph ? UploadMorph.of(document.getElementById('paymentReceipt')) : null;
    if (m) m.clear();
}

function removeReceipt() {
    if (confirm('{{ __("¿Está seguro de eliminar el comprobante de pago?") }}')) {
        // Add logic to remove receipt via AJAX
        fetch('/payments/remove-receipt', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                payment_id: document.getElementById('paymentId').value
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(@json(__('Error al eliminar comprobante: ')) + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('{{ __("Error al eliminar comprobante") }}');
        });
    }
}

(function () {
    var input = document.getElementById('paymentReceipt');
    if (!input || !window.UploadMorph) return;
    UploadMorph.mount(input, {
        into: document.getElementById('paymentReceiptMorph'),
        cancelable: false,
        label: @json(__('Cambiar')),
        emptyName: @json(__('Seleccionar comprobante')),
        emptySub: @json(__('o arrástralo aquí · PDF, JPG o PNG · máx. 5 MB')),
        // la subida arranca al confirmar el pago, no al elegir el archivo
        onSubmit: function () { input.click(); }
    });
})();

// El endpoint de pagos habla JSON, así que el archivo no puede viajar en el
// mismo request: primero se sube por chunks (que es lo que evita el 413 de
// nginx) y después se le asocia la ruta al pago ya creado.
async function uploadPaymentReceipt(paymentId, file) {
    if (!paymentId) throw new Error('No se pudo identificar el pago');

    const morph = window.UploadMorph ? UploadMorph.of(document.getElementById('paymentReceipt')) : null;
    const csrf  = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const uploaded = morph
        ? await UploadMorph.chunked(morph, file, '{{ route('admin.crm.payment.receipt') }}', {}, csrf)
        : await (async () => {
            const fd = new FormData();
            fd.append('chunk', file);
            fd.append('upload_id', Date.now().toString(36));
            fd.append('index', 0);
            fd.append('total', 1);
            fd.append('name', file.name);
            fd.append('_token', csrf);
            const r = await fetch('{{ route('admin.crm.payment.receipt') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
                credentials: 'same-origin',
            });
            const d = await r.json().catch(() => ({}));
            if (!r.ok || d.success === false) throw new Error(d.message || 'No se pudo subir el comprobante');
            return d;
        })();

    const attach = await fetch(`/admin/api/payments/${paymentId}/receipt`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify({ receipt_path: uploaded.path }),
        credentials: 'same-origin',
    });
    if (!attach.ok) throw new Error('No se pudo asociar el comprobante al pago');

    if (morph) morph.done(@json(__('Comprobante subido')));
    return attach.json();
}

// Form submission
document.getElementById('paymentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    const paymentId = data.payment_id;
    delete data.payment_id;
    // Object.fromEntries deja el File tal cual y JSON.stringify lo serializa
    // como {}: el comprobante se perdía en silencio. Se saca del JSON y se sube
    // aparte, igual que en el modal de registrar pago.
    delete data.payment_receipt;
    const receiptFile = document.getElementById('paymentReceipt')?.files?.[0] || null;

    try {
        const url = paymentId ? `/admin/api/payments/${paymentId}` : `/admin/api/reservations/${currentReservationId}/payments`;
        const method = paymentId ? 'PUT' : 'POST';
        
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(data)
        });
        
        if (response.ok) {
            // El pago ya existe: recién ahora se le puede colgar el comprobante.
            if (receiptFile) {
                try {
                    const saved = await response.json();
                    await uploadPaymentReceipt(paymentId || saved.id, receiptFile);
                } catch (err) {
                    showNotification('El pago se guardó, pero el comprobante no: ' + err.message, 'error');
                }
            }
            closePaymentModal();
            location.reload();
            showNotification('Pago guardado exitosamente', 'success');
        } else {
            const error = await response.json();
            showNotification('Error: ' + error.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error al guardar pago', 'error');
    }
});

// Export function
function exportPayments() {
    const payments = [];
    
    paymentPlan.forEach(item => {
        const key = item.type + '_' + (item.installment_number || '0');
        const existing = existingPayments[key];
        
        payments.push({
            'Tipo': item.label,
            'Descripción': item.description,
            'Monto': item.amount,
            'Porcentaje': item.percentage + '%',
            'Vencimiento': item.due_date,
            'Estado': existing ? (existing.status === 'paid' ? 'Pagado' : 'Pendiente') : 'No registrado',
            'Fecha Pago': existing?.paid_at || '',
            'Método': existing?.payment_method || ''
        });
    });
    
    let csv = 'Tipo,Descripción,Monto,Porcentaje,Vencimiento,Estado,Fecha Pago,Método\n';
    payments.forEach(p => {
        csv += `"${p.Tipo}","${p.Descripción}","${p.Monto}","${p.Porcentaje}","${p.Vencimiento}","${p.Estado}","${p['Fecha Pago']}","${p.Método}"\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `plan_pagos_${currentReservationId}.csv`;
    a.click();
    window.URL.revokeObjectURL(url);
    
    showNotification('Plan de pagos exportado', 'success');
}

// Notification function
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' :
        type === 'error' ? 'bg-red-500 text-white' :
        'bg-blue-500 text-white'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Close modal on escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePaymentModal();
    }
});

// ───── Subir plan de pagos (IA) ─────
function openImportPlanModal(){ document.getElementById('importPlanModal').classList.remove('hidden'); }
function closeImportPlanModal(){ document.getElementById('importPlanModal').classList.add('hidden'); }
document.getElementById('importPlanForm')?.addEventListener('submit', async function(e){
    e.preventDefault();
    const fileEl  = document.getElementById('importPlanFile');
    const statusEl= document.getElementById('importPlanStatus');
    const btn     = document.getElementById('importPlanSubmit');
    const spin    = document.getElementById('importPlanSpinner');
    const btnText = document.getElementById('importPlanBtnText');
    if(!fileEl.files.length){ return; }
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const fd = new FormData();
    fd.append('document', fileEl.files[0]);
    fd.append('mode', this.querySelector('input[name="mode"]:checked').value);
    fd.append('_token', csrf);
    btn.disabled = true; spin.classList.remove('hidden');
    btnText.textContent = @json(__('Leyendo documento…'));
    statusEl.className = 'text-sm rounded-lg px-3 py-2 bg-blue-50 text-blue-700';
    statusEl.textContent = @json(__('Subiendo y analizando con IA. Puede tardar unos segundos…'));
    statusEl.classList.remove('hidden');
    const reset = () => { btn.disabled=false; spin.classList.add('hidden'); btnText.textContent=@json(__('Leer y crear cuotas')); };
    try{
        const res = await fetch(@json(route('admin.crm.payment-plan.import', $reservation)), {
            method:'POST',
            headers:{ 'X-CSRF-TOKEN': csrf, 'Accept':'application/json' },
            body: fd,
        });
        const data = await res.json().catch(()=>({}));
        if(res.ok && data.ok){
            statusEl.className = 'text-sm rounded-lg px-3 py-2 bg-green-50 text-green-700';
            statusEl.textContent = (data.message || '') + ' ' + @json(__('Actualizando…'));
            setTimeout(()=>window.location.reload(), 900);
        } else {
            statusEl.className = 'text-sm rounded-lg px-3 py-2 bg-red-50 text-red-700';
            statusEl.textContent = data.message || @json(__('No se pudo procesar el documento.'));
            reset();
        }
    } catch(err){
        statusEl.className = 'text-sm rounded-lg px-3 py-2 bg-red-50 text-red-700';
        statusEl.textContent = @json(__('Error de red al subir el documento.'));
        reset();
    }
});

</script>
@stop
