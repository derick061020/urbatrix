@extends('layouts.admin_crm')
@section('title', __('Downpayments').' — CRM '.config('company.brand'))
@section('page_title', __('Downpayments'))
@section('page_breadcrumb', __('Pagos de entrada · reserva + inicial'))
@php
    $activeRoute = 'crm.downpayments';
    $mes = $resumen['mes'];
    $max = max(1, $historico->max('total'));
@endphp

@section('content')
<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="text-[13px] text-ink-500 flex-1">{{ __('Lo que entró como reserva y pago inicial (el downpayment) en cada mes, según la fecha de cobro. Los abonos parciales cuentan por lo cobrado.') }}</div>
        <form method="GET" class="flex items-center gap-2">
            <input type="month" name="mes" value="{{ $mes->format('Y-m') }}" class="crm-input pl-3" onchange="this.form.submit()">
        </form>
    </div>

    @include('admin.crm._partials.downpayments_card', ['dp' => $resumen])

    {{-- Últimos 12 meses --}}
    <div class="crm-card overflow-hidden">
        <div class="px-5 py-3 border-b border-ink-100 text-[14px] font-semibold text-ink-900">{{ __('Últimos 12 meses') }}</div>
        <div class="table-scroll">
            <table class="crm-table w-full text-[12.5px]">
                <thead><tr>
                    <th class="text-left">{{ __('Mes') }}</th>
                    <th class="text-right">{{ __('Pagos de entrada') }}</th>
                    <th class="text-right">{{ __('Cobrado') }}</th>
                    <th class="w-1/3"></th>
                </tr></thead>
                <tbody>
                @foreach($historico->reverse() as $h)
                    <tr class="{{ $h['mes']->isSameMonth($mes) ? 'bg-brand-tint' : '' }}">
                        <td><a href="?mes={{ $h['mes']->format('Y-m') }}" class="font-semibold text-ink-900 hover:text-brand">{{ ucfirst($h['mes']->translatedFormat('F Y')) }}</a></td>
                        <td class="text-right">{{ $h['pagos'] }}</td>
                        <td class="text-right font-semibold text-ink-900">${{ number_format($h['total']) }}</td>
                        <td><div class="crm-progress"><span class="bg-brand" style="width:{{ round($h['total'] / $max * 100) }}%"></span></div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Detalle del mes --}}
    <div class="crm-card overflow-hidden">
        <div class="px-5 py-3 border-b border-ink-100 text-[14px] font-semibold text-ink-900">{{ __('Pagos de :mes', ['mes' => $mes->translatedFormat('F Y')]) }}</div>
        <div class="table-scroll">
            <table class="crm-table w-full text-[12.5px]">
                <thead><tr>
                    <th class="text-left">{{ __('Fecha') }}</th>
                    <th class="text-left">{{ __('Cliente') }}</th>
                    <th class="text-left">{{ __('Unidad') }}</th>
                    <th class="text-left">{{ __('Concepto') }}</th>
                    <th class="text-left">{{ __('Método') }}</th>
                    <th class="text-right">{{ __('Cobrado') }}</th>
                </tr></thead>
                <tbody>
                @forelse($resumen['detalle'] as $p)
                    @php $r = $p->reservation; @endphp
                    <tr>
                        <td class="whitespace-nowrap">{{ $p->paid_at?->format('d/m/Y') }}</td>
                        <td>
                            @if($r)
                                <a href="{{ route('admin.crm.expediente.detalle', $r->id) }}" class="font-semibold text-ink-900 hover:text-brand">{{ trim($r->first_name.' '.$r->last_name) ?: '—' }}</a>
                            @else — @endif
                        </td>
                        <td>{{ $r?->unit?->name ?? $r?->unit_name ?? '—' }}</td>
                        <td>{{ $p->display_label }}</td>
                        <td>{{ $p->payment_method ?? '—' }}</td>
                        <td class="text-right font-semibold text-ok-dark">${{ number_format(\App\Support\Downpayments::cobrado($p), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-ink-500 py-8">{{ __('Sin pagos de entrada este mes.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
