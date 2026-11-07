@extends('layouts.admin_crm')
@section('title', __('Expedientes — CRM Duna Makai'))
@section('page_title', __('Expedientes'))
@section('page_breadcrumb', __('Gestión · Expedientes de clientes'))
@php $activeRoute = 'crm.expedientes'; @endphp

@push('styles')
<style>
    .dot-tip { position: relative; display: inline-flex; align-items: center; justify-content: center; padding: 3px; cursor: default; outline: none; }
    /* Floating tooltip is appended to <body> so it never gets clipped by the
       table's / cell's overflow-x-auto (which also clips overflow-y). */
    #dot-tip-float {
        position: fixed; z-index: 1000; transform: translate(-50%, -100%);
        background: #222530; color: #fff; font-size: 11px; font-weight: 500; line-height: 1.2;
        padding: 5px 8px; border-radius: 6px; white-space: nowrap; pointer-events: none;
        opacity: 0; visibility: hidden; transition: opacity .12s;
        box-shadow: 0 4px 12px -2px rgba(0,0,0,.25);
    }
    #dot-tip-float.show { opacity: 1; visibility: visible; }
    #dot-tip-float::after {
        content: ""; position: absolute; top: 100%; left: 50%; transform: translateX(-50%);
        border: 4px solid transparent; border-top-color: #222530;
    }
    .dot-tip__done { color: #4ade80; font-weight: 700; margin-left: 2px; }
    .dot-tip__pending { color: #99a0ae; font-weight: 500; margin-left: 2px; }
</style>
@endpush

@section('content')
@php
    $currentTab  = $tab ?? request('tab', 'todos');
    $currentTipo = $tipo ?? request('tipo', 'reserva');
    $hasFilters = filled($search ?? null) || filled($unitId ?? null) || filled($dateFrom ?? null) || filled($dateTo ?? null);
@endphp
<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    @if(session('success'))
        <div class="px-4 py-2 rounded-lg bg-ok-soft text-ok-dark text-[12px]">{{ session('success') }}</div>
    @endif

    {{-- Header counter + actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-[14px] font-semibold text-ink-700">
            @if($currentTipo === 'registro')
                {{ __(':count registros de clientes', ['count' => $reservations->total()]) }}
            @elseif($currentTipo === 'todos')
                {{ __(':count fichas en total', ['count' => $reservations->total()]) }}
            @else
                {{ __(':count expedientes con reserva', ['count' => $reservations->total()]) }}
            @endif
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('modal-exportar-expedientes').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-upload"></i> {{ __('Exportar') }}</button>
            <button type="button" onclick="document.getElementById('modal-nueva-reserva').showModal()" class="crm-btn crm-btn-primary"><i class="pi pi-plus"></i> {{ __('Nuevo Expediente') }}</button>
        </div>
    </div>

    <div class="crm-card">
        {{-- Expedientes y registros van separados: antes salían mezclados y el
             equipo veía las altas del día entre los clientes que ya reservaron
             y están pagando. Lo que los distingue es tener unidad asignada. --}}
        <div class="px-4 pt-4 flex flex-wrap items-center gap-2">
            @php
                $tipos = [
                    'reserva'  => [__('Con reserva'), $totalReservas ?? 0,  'pi-folder'],
                    'registro' => [__('Registros'),   $totalRegistros ?? 0, 'pi-user-plus'],
                    'todos'    => [__('Todos'),       ($totalReservas ?? 0) + ($totalRegistros ?? 0), 'pi-list'],
                ];
            @endphp
            @foreach($tipos as $slug => [$label, $n, $icono])
                <a href="{{ route('admin.crm.expedientes', array_merge(request()->except(['page', 'tipo']), ['tipo' => $slug])) }}"
                   class="crm-tab {{ $currentTipo === $slug ? 'active' : '' }}">
                    <i class="pi {{ $icono }}"></i> {{ $label }}
                    <span class="ml-1 opacity-60">{{ $n }}</span>
                </a>
            @endforeach
        </div>

        <div class="p-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-3">
            <div class="flex items-center gap-1 overflow-x-auto -mx-1 px-1">
                @foreach (['todos' => 'Todos','kyc' => 'KYC Pendiente','firma' => 'Firma requerida','vencido' => 'Pago Vencido','al-dia' => 'Al día'] as $slug => $label)
                    <a href="{{ route('admin.crm.expedientes', array_merge(request()->except(['page', 'tab']), ['tab' => $slug])) }}" class="crm-tab {{ $currentTab === $slug ? 'active' : '' }}">{{ __($label) }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.crm.expedientes') }}" class="flex flex-wrap items-center gap-2 sm:ml-auto w-full sm:w-auto m-0">
                <div class="relative w-full sm:w-64">
                    <input type="hidden" name="tab" value="{{ $currentTab }}">
                    <input type="hidden" name="tipo" value="{{ $currentTipo }}">
                    <i class="pi pi-search absolute top-1/2 -translate-y-1/2 left-3 text-ink-400"></i>
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="{{ __('Buscar expediente…') }}" class="crm-input pr-3">
                </div>
                <select name="unit_id" class="crm-input pl-3 w-full sm:w-44">
                    <option value="">{{ __('Todas las unidades') }}</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" @selected((string)($unitId ?? '') === (string)$u->id)>{{ $u->custom_id ?? $u->name }} {{ $u->name && $u->custom_id ? '· '.$u->name : '' }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="crm-input pl-3 w-full sm:w-36" title="{{ __('Desde') }}">
                <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="crm-input pl-3 w-full sm:w-36" title="{{ __('Hasta') }}">
                <button type="submit" class="crm-btn crm-btn-ghost"><i class="pi pi-filter"></i> {{ __('Filtros') }}</button>
                @if($hasFilters)
                    <a href="{{ route('admin.crm.expedientes', ['tab' => $currentTab]) }}" class="crm-btn crm-btn-ghost"><i class="pi pi-times"></i> {{ __('Limpiar') }}</a>
                @endif
                <button type="button" id="exp-bulk-delete" class="crm-btn crm-btn-ghost text-err disabled:opacity-40 disabled:cursor-not-allowed" disabled><i class="pi pi-trash"></i> {{ __('Eliminar') }} (<span id="exp-selected-count">0</span>)</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full crm-table">
                <thead class="bg-ink-50">
                    <tr>
                        <th class="w-6"><input type="checkbox" class="w-4 h-4 accent-brand" id="exp-select-all" title="{{ __('Seleccionar todo') }}"></th>
                        <th>{{ __('Cliente') }}</th>
                        <th>{{ __('Unidad') }}</th>
                        <th>{{ __('Paso') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th>{{ __('Asesor') }}</th>
                        <th>{{ __('Pagado') }}</th>
                        <th>{{ __('Últ. actividad') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @php $avBg = ['#7cb8e7','#f3b04f','#a5b0c5','#d6a3c6','#d56a6a','#cdd6df','#a6c5b3','#5c7c68']; @endphp
                    @forelse($reservations as $r)
                        @php
                            $init = strtoupper(substr($r->first_name ?? 'C', 0, 1) . substr($r->last_name ?? '', 0, 1));
                            [$estado, $color, $step] = $r->pipelineStage();
                            $stepName = $estado;
                            $total  = (float)($r->unit?->netPrice() ?? 0);
                            // Lo cobrado de verdad: abonos parciales incluidos (paid_amount).
                            $paidSum= (float) ($r->payments?->sum(fn ($p) => (float) $p->paid_amount > 0 ? (float) $p->paid_amount : ($p->status === 'paid' ? (float) $p->amount : 0)) ?? 0);
                            $pctRaw = $total > 0 ? $paidSum / $total * 100 : 0;
                            $pct    = $pctRaw > 0 && $pctRaw < 1 ? round($pctRaw, 1) : round($pctRaw);
                            $bg = $avBg[$r->id % count($avBg)];
                        @endphp
                        <tr>
                            <td><input type="checkbox" class="w-4 h-4 accent-brand exp-select" value="{{ $r->id }}"></td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="crm-avatar crm-avatar-sm" style="background:{{ $bg }}">{{ $init }}</div>
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold text-ink-900">{{ $r->first_name }} {{ $r->last_name }}</div>
                                        <div class="text-[11px] text-ink-500">{{ $r->country ?? '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="text-[13px] font-semibold text-ink-900">{{ $r->unit->name ?? $r->unit->custom_id ?? '—' }}</div>
                                <div class="text-[11px] text-ink-500">{{ __('Makai Residences') }}</div>
                            </td>
                            <td>
                                @php $phaseNames = [1 => 'Reserva', 2 => 'KYC', 3 => 'Presupuesto', 4 => 'Plan de pagos / Documentos', 5 => 'Contrato firmado']; @endphp
                                <div class="flex items-center gap-1 overflow-x-auto -mx-1 px-1">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <span class="dot-tip" tabindex="0" data-tip-label="{{ __($phaseNames[$s]) }}" data-tip-state="{{ $s <= $step ? 'done' : 'pending' }}">
                                            <span class="dot" style="background: {{ $s <= $step ? '#5c7c68' : '#eaecf0' }}"></span>
                                        </span>
                                    @endfor
                                    <span class="text-[11px] text-ink-500 ml-2">{{ __($stepName) }}</span>
                                </div>
                            </td>
                            <td><span class="crm-pill bg-{{ $color }}-soft text-{{ $color }}">● {{ __($estado) }}</span></td>
                            <td><span class="text-[13px] text-ink-700">{{ $advisors[$r->user_id ?? 0] ?? __('Sin asignar') }}</span></td>
                            <td>
                                {{-- Sin nada cobrado no es un 0 % del plan: aún no entró la reserva. --}}
                                @if($paidSum <= 0)
                                    <span class="crm-pill bg-warn-soft text-warn">{{ __('Reserva sin pagar') }}</span>
                                    @if($total > 0)<div class="text-[11px] text-ink-500 mt-0.5">{{ __('Total :total', ['total' => '$'.number_format($total)]) }}</div>@endif
                                @else
                                    <div class="text-[13px] font-bold text-ok-dark">${{ number_format($paidSum) }}</div>
                                    <div class="text-[11px] text-ink-500">{{ $total > 0 ? __(':pct% de :total', ['pct' => $pct, 'total' => '$'.number_format($total)]) : __('Sin unidad asignada') }}</div>
                                @endif
                            </td>
                            <td><span class="text-[12px] text-ink-500">{{ $r->updated_at?->diffForHumans() }}</span></td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.crm.expediente.detalle', $r->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ink-200 bg-white text-ink-500 hover:text-brand hover:border-brand hover:bg-brand-tint transition-colors" title="{{ __('Ver') }}" aria-label="{{ __('Ver') }}"><i class="pi pi-eye text-[14px]"></i></a>
                                <form method="POST" action="{{ route('admin.crm.expediente.delete', $r->id) }}" class="inline js-confirm-delete" data-confirm="{{ __('¿Eliminar el expediente de :name? Esta acción no se puede deshacer.', ['name' => trim($r->first_name.' '.$r->last_name) ?: 'este cliente']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ink-200 bg-white text-ink-500 hover:text-err hover:border-err hover:bg-err-soft transition-colors" title="{{ __('Eliminar') }}" aria-label="{{ __('Eliminar') }}"><i class="pi pi-trash text-[14px]"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-left sm:text-center text-[12px] text-ink-500 py-8 px-5">{{ __('No hay expedientes. Crea uno con') }} <button type="button" onclick="document.getElementById('modal-nueva-reserva').showModal()" class="text-brand font-semibold hover:underline">{{ __('Nueva reserva') }}</button>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-ink-100">
            {{ $reservations->withQueryString()->links('pagination::crm') }}
        </div>
    </div>
</div>

{{-- Formulario oculto para el borrado en lote de expedientes --}}
<form id="exp-bulk-delete-form" method="POST" action="{{ route('admin.crm.expedientes.bulk-delete') }}" class="hidden">
    @csrf
</form>

@include('admin.crm._partials.modal_nueva_reserva', ['units' => $units, 'clients' => $clients])
@include('admin.crm._partials.modal_exportar', ['name' => 'Expedientes', 'id' => 'modal-exportar-expedientes'])
@endsection

@push('scripts')
<script>
(function () {
    var tip = document.createElement('div');
    tip.id = 'dot-tip-float';
    document.body.appendChild(tip);

    function show(el) {
        var label = el.dataset.tipLabel || '';
        var badge = el.dataset.tipState === 'done'
            ? '<span class="dot-tip__done">✓</span>'
            : '<span class="dot-tip__pending">' + @json(__('pendiente')) + '</span>';
        tip.innerHTML = label + ' ' + badge;
        var r = el.getBoundingClientRect();
        tip.style.left = (r.left + r.width / 2) + 'px';
        tip.style.top  = (r.top - 6) + 'px';
        tip.classList.add('show');
    }
    function hide() { tip.classList.remove('show'); }

    document.querySelectorAll('.dot-tip').forEach(function (el) {
        el.addEventListener('mouseenter', function () { show(el); });
        el.addEventListener('mouseleave', hide);
        el.addEventListener('focus', function () { show(el); });
        el.addEventListener('blur', hide);
    });
    // Hide while scrolling so the fixed tooltip doesn't float over stale spots.
    window.addEventListener('scroll', hide, true);
})();
</script>

{{-- Selección + borrado (individual y en lote) de expedientes --}}
<script>
(function () {
    // Confirmación para los borrados individuales
    document.querySelectorAll('form.js-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm(form.dataset.confirm || @json(__('¿Eliminar este registro?')))) e.preventDefault();
        });
    });

    // Borrado en lote
    const selectAll = document.getElementById('exp-select-all');
    const countEl   = document.getElementById('exp-selected-count');
    const bulkBtn   = document.getElementById('exp-bulk-delete');
    const bulkForm  = document.getElementById('exp-bulk-delete-form');
    const rowBoxes  = () => Array.from(document.querySelectorAll('.exp-select'));

    function selectedIds() { return rowBoxes().filter(c => c.checked).map(c => c.value); }
    function refresh() {
        const n = selectedIds().length;
        if (countEl) countEl.textContent = n;
        if (bulkBtn) bulkBtn.disabled = n === 0;
    }

    selectAll?.addEventListener('change', function () {
        rowBoxes().forEach(c => { c.checked = selectAll.checked; });
        refresh();
    });
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('exp-select')) refresh();
    });

    bulkBtn?.addEventListener('click', function () {
        const ids = selectedIds();
        if (ids.length === 0) return;
        if (!confirm(@json(__('¿Eliminar :count expediente(s) seleccionado(s)? Esta acción no se puede deshacer.')).replace(':count', ids.length))) return;
        bulkForm.querySelectorAll('input[name="ids[]"]').forEach(n => n.remove());
        ids.forEach(id => {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'ids[]'; h.value = id;
            bulkForm.appendChild(h);
        });
        bulkForm.submit();
    });

    refresh();
})();
</script>
@endpush
