@extends('layouts.admin_crm')
@section('title', __('Expediente — CRM Duna Makai'))
@section('page_title', __('Expedientes'))
@section('page_breadcrumb', __('Gestión · Expedientes de clientes · Detalle'))
@php $activeRoute = 'crm.expedientes'; @endphp

@section('content')
@php
    $tab = $tab ?? 'resumen';
    $initial = strtoupper(substr($reservation->first_name ?? 'C', 0, 1) . substr($reservation->last_name ?? 'M', 0, 1));
    $fullName = trim(($reservation->first_name ?? '') . ' ' . ($reservation->last_name ?? ''));
    $email   = $reservation->email ?? '';
    $phone   = $reservation->phone ?? '';
    $unidad  = $reservation->unit?->custom_id ?? $reservation->unit?->name ?? '—';
    $proyecto= 'Makai Residences';
    // Con el descuento de la unidad ya restado (fly & buy…).
    $precio  = (float)($reservation->unit?->netPrice() ?? 0);
    $descuento = (float)($reservation->unit?->discount ?? 0);
    $paid    = (float)($reservation->payments?->sum('paid_amount') ?? 0);
    $pct     = $precio > 0 ? round(($paid / $precio) * 100) : 0;

    [$estado, $estadoColor, $stage] = $reservation->pipelineStage();
@endphp

<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    @if(session('success'))<div class="px-4 py-2 rounded-lg bg-ok-soft text-ok-dark text-[12px]">{{ session('success') }}</div>@endif

    {{-- Corregir lo que se cargó mal: datos del cliente, unidad, fecha y origen. --}}
    @php
        $exUnits = \App\Models\Unit::orderBy('custom_id')->get(['id', 'custom_id', 'name', 'status', 'price']);
        $exTaken = \App\Models\Reservation::whereNotNull('unit_id')->where('id', '!=', $reservation->id)->pluck('unit_id')->flip();
        $exFecha = optional($reservation->payment_start_date ?? $reservation->created_at)->toDateString();
        $exStatus = ['AVAILABLE' => __('Disponible'), 'RESERVED' => __('Reservada'), 'SOLD' => __('Vendida'), 'HELD' => __('Bloqueada'), 'PENDING' => __('Pendiente')];
    @endphp
    <dialog id="modal-editar-expediente" class="rounded-2xl p-0 backdrop:bg-black/40 m-auto">
        <form method="POST" action="{{ route('admin.crm.expediente.update', $reservation->id) }}" class="w-[560px] max-w-[95vw] bg-white rounded-2xl overflow-hidden">
            @csrf
            <div class="px-6 py-4 border-b border-ink-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg border border-ink-200 flex items-center justify-center text-ink-600"><i class="pi pi-pencil"></i></div>
                <div class="text-[15px] font-bold text-ink-900 flex-1">{{ __('Editar expediente') }}</div>
                <button type="button" onclick="this.closest('dialog').close()" class="text-ink-400 hover:text-ink-700 p-1"><i class="pi pi-times text-[12px]"></i></button>
            </div>
            <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                @if($errors->any())
                    <div class="px-4 py-3 rounded-lg bg-err-soft border border-err/30 text-err text-[12px]" data-ex-err>{{ $errors->first() }}</div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('Nombre') }}</label><input name="first_name" required value="{{ old('first_name', $reservation->first_name) }}" class="crm-input pl-3 mt-1"></div>
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('Apellido') }}</label><input name="last_name" value="{{ old('last_name', $reservation->last_name) }}" class="crm-input pl-3 mt-1"></div>
                    <div class="sm:col-span-2"><label class="text-[12px] font-semibold text-ink-700">{{ __('Correo electrónico') }}</label><input type="email" name="email" required value="{{ old('email', $reservation->email) }}" class="crm-input pl-3 mt-1"></div>
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('Teléfono') }}</label><input name="phone" value="{{ old('phone', $reservation->phone) }}" class="crm-input pl-3 mt-1"></div>
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('País') }}</label><input name="country" value="{{ old('country', $reservation->country) }}" class="crm-input pl-3 mt-1"></div>
                    <div class="sm:col-span-2">
                        <label class="text-[12px] font-semibold text-ink-700">{{ __('Unidad') }}</label>
                        <select name="unit_id" class="crm-input pl-3 mt-1">
                            <option value="">{{ __('Sin unidad') }}</option>
                            @foreach($exUnits as $u)
                                @php $taken = isset($exTaken[$u->id]); @endphp
                                <option value="{{ $u->id }}" @selected((string) old('unit_id', $reservation->unit_id) === (string) $u->id) @disabled($taken)>{{ $u->custom_id ?? $u->name }} · ${{ number_format((float) $u->price) }} · {{ $taken ? __('en otro expediente') : ($exStatus[strtoupper((string) $u->status)] ?? $u->status) }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-ink-500 mt-1.5">{{ __('Al cambiarla, la nueva toma el estado de la anterior y la anterior vuelve a estar disponible.') }}</p>
                    </div>
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('Fecha de la reserva') }}</label><input type="date" name="fecha" required value="{{ old('fecha', $exFecha) }}" class="crm-input pl-3 mt-1"></div>
                    <div></div>
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('Broker') }}</label><input name="broker_name" value="{{ old('broker_name', $reservation->broker_name) }}" class="crm-input pl-3 mt-1"></div>
                    <div><label class="text-[12px] font-semibold text-ink-700">{{ __('Agencia') }}</label><input name="agency" value="{{ old('agency', $reservation->agency) }}" class="crm-input pl-3 mt-1"></div>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-ink-100 flex items-center gap-2 justify-end bg-ink-50">
                <button type="button" onclick="this.closest('dialog').close()" class="crm-btn crm-btn-ghost">{{ __('Cancelar') }}</button>
                <button type="submit" class="crm-btn crm-btn-primary"><i class="pi pi-check"></i> {{ __('Guardar cambios') }}</button>
            </div>
        </form>
    </dialog>
    @if($errors->any() && old('fecha'))
        <script>document.addEventListener('DOMContentLoaded', () => document.getElementById('modal-editar-expediente').showModal());</script>
    @endif

    {{-- Client header --}}
    <div class="crm-card p-5">
        <div class="flex flex-wrap items-start gap-3 sm:gap-4">
            <a href="{{ route('admin.crm.expedientes') }}" class="shrink-0 w-10 h-10 rounded-full border border-ink-200 flex items-center justify-center text-ink-600 hover:bg-ink-50"><i class="pi pi-arrow-left text-[12px]"></i></a>
            <div class="crm-avatar shrink-0" style="width:64px;height:64px;font-size:22px;background:#7cb8e7">{{ $initial }}</div>
            <div class="flex-1 min-w-[180px]">
                <div class="text-[22px] font-bold text-ink-900 leading-tight">{{ $fullName }}</div>
                <div class="text-[12px] text-ink-500 mt-1 break-words">
                    {{ $reservation->country ?: '—' }} &nbsp;·&nbsp; {{ $email }} &nbsp;·&nbsp; {{ $phone }}
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                {{-- El asesor es el agente de la unidad; aquí salía el propio cliente ($reservation->user). --}}
                <span class="crm-pill bg-ink-100 text-ink-600">{{ __('Asesor') }}: <span class="font-bold ml-1 text-ink-900">{{ $reservation->unit?->agent?->name ?? __('Sin asignar') }}</span></span>
                <span class="crm-pill bg-{{ $estadoColor }}-soft text-{{ $estadoColor }}">● {{ $estado }}</span>
                <button type="button" onclick="document.getElementById('modal-editar-expediente').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-pencil"></i> {{ __('Editar expediente') }}</button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5">
            @php $info = [
                ['UNIDAD',      $unidad],
                ['PROYECTO',    $proyecto],
                ['PRECIO TOTAL','$'.number_format($precio).($descuento > 0 ? ' · '.__('desc.').' $'.number_format($descuento) : '')],
                ['PAGADO',      '$'.number_format($paid).' ('.$pct.'%)'],
            ]; @endphp
            @foreach($info as $idx => $i)
                <div class="border border-ink-200 rounded-lg px-4 py-3">
                    <div class="text-[10px] uppercase font-semibold text-ink-400 tracking-wide">{{ $i[0] }}</div>
                    <div class="text-[15px] font-bold mt-1 {{ $idx === 3 ? 'text-ok-dark' : 'text-ink-900' }}">{{ $i[1] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tabs --}}
    <div class="crm-card">
        <div class="px-6 border-b border-ink-200 flex items-center gap-8 overflow-x-auto">
            @php
                $tabs = [
                    ['resumen','Resumen'],
                    ['documentos','Documentos'],
                    ['pagos','Plan de Pagos'],
                    ['historial','Historial'],
                    ['comunicaciones','Comunicaciones'],
                ];
            @endphp
            @foreach($tabs as $tdata)
                <a href="?tab={{ $tdata[0] }}" class="crm-tab-line {{ $tab === $tdata[0] ? 'active' : '' }}">{{ $tdata[1] }}</a>
            @endforeach
        </div>

        <div class="p-6 bg-ink-50">

            {{-- ============ RESUMEN ============ --}}
            @if($tab === 'resumen')
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="crm-card overflow-hidden">
                        <div class="px-4 py-3 bg-ink-50 border-b border-ink-100 text-[13px] font-bold text-ink-700">{{ __('Datos de contacto') }}</div>
                        <div class="divide-y divide-ink-100">
                            @php $data = [
                                ['Nombre completo',  $fullName],
                                ['Email',            $email],
                                ['Teléfono',         $phone],
                                ['País / Origen',    $reservation->country ?? '—'],
                                ['Ciudad / Provincia', trim(($reservation->city ?? '') . ' ' . ($reservation->province ?? '')) ?: '—'],
                                ['Fecha de registro',optional($reservation->created_at)->format('Y-m-d')],
                                ['Última actividad', optional($reservation->updated_at)->diffForHumans()],
                            ]; @endphp
                            @foreach($data as $d)
                                <div class="px-4 py-3 flex items-center justify-between">
                                    <span class="text-[12px] text-ink-500">{{ $d[0] }}</span>
                                    <span class="text-[13px] font-semibold text-ink-900">{{ $d[1] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="crm-card overflow-hidden">
                        <div class="px-4 py-3 bg-ink-50 border-b border-ink-100 flex items-center justify-between">
                            <div class="text-[13px] font-bold text-ink-700">{{ __('Contrato activo') }}</div>
                            <a href="{{ route('admin.crm.contract.generate', $reservation->id) }}" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3">{{ __('Ver contrato') }}</a>
                        </div>
                        <div class="divide-y divide-ink-100">
                            @php $contract = [
                                ['Tipo',   ['RESERVA','info']],
                                ['Unidad', $unidad],
                                ['Total',  '$'.number_format($precio)],
                                ['Pagado', '$'.number_format($paid)],
                                ['Saldo',  '$'.number_format($precio - $paid)],
                                ['Estado', [$estado, $estadoColor]],
                                ['Firma',  optional($reservation->created_at)->format('Y-m-d')],
                            ]; @endphp
                            @foreach($contract as $c)
                                <div class="px-4 py-3 flex items-center justify-between">
                                    <span class="text-[12px] text-ink-500">{{ $c[0] }}</span>
                                    @if(is_array($c[1]))
                                        <span class="crm-pill bg-{{ $c[1][1] }}-soft text-{{ $c[1][1] }}">{{ $c[1][0] }}</span>
                                    @else
                                        <span class="text-[13px] font-semibold text-ink-900">{{ $c[1] }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            {{-- ============ DOCUMENTOS ============ --}}
            @elseif($tab === 'documentos')

                @php
                    $planDoc = $reservation->documents->firstWhere('document_type', 'payment_plan');
                    $planSignedAdmin = $planDoc && in_array($planDoc->status, ['signed', 'approved']);
                    $promesaDocAdmin = $reservation->documents->firstWhere('document_type', 'purchase_promise');
                @endphp
                @if($planSignedAdmin && $promesaDocAdmin)
                    <div class="mb-4">
                        @include('admin.crm._partials.contrato_admin', ['document' => $promesaDocAdmin, 'reservation' => $reservation])
                    </div>
                @endif

                {{-- ===== Acuerdos firmados: firma, IP, hora y dispositivo ===== --}}
                @php
                    $firmados = $reservation->documents
                        ->whereIn('document_type', ['payment_plan', 'purchase_promise', 'contract'])
                        ->filter(fn($d) => in_array($d->status, ['signed', 'approved']))
                        ->sortByDesc('signed_at');
                @endphp
                @if($firmados->isNotEmpty())
                    <div class="mb-4 space-y-3">
                        <div class="text-[12px] font-bold text-ink-600 uppercase tracking-wide flex items-center gap-2">
                            <i class="pi pi-shield text-ink-400"></i> Acuerdos firmados
                        </div>
                        @foreach($firmados as $fd)
                            @include('admin.crm._partials.firma_detalle', ['document' => $fd])
                        @endforeach
                    </div>
                @endif

                @php
                    $statusLabel = ['pending' => ['Pendiente','warn'],'generated' => ['Generado','info'],'signed' => ['Firmado','ok'],'approved' => ['Aprobado','ok'],'rejected' => ['Rechazado','err']];
                @endphp

                <div class="crm-card overflow-hidden">
                    <div class="px-4 py-3 bg-ink-50 border-b border-ink-100 flex items-center justify-between">
                        <div class="text-[13px] font-bold text-ink-700"><i class="pi pi-file"></i> {{ __('Documentos del expediente') }}</div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="document.getElementById('modal-solicitar-documento').showModal()" class="crm-btn crm-btn-ghost text-[11px] py-1.5 px-3"><i class="pi pi-inbox text-[10px]"></i> {{ __('Solicitar documento') }}</button>
                            <button type="button" onclick="document.getElementById('modal-subir-documento').showModal()" class="crm-btn crm-btn-primary text-[11px] py-1.5 px-3"><i class="pi pi-plus text-[10px]"></i> {{ __('Subir documento') }}</button>
                        </div>
                    </div>
                    <table class="w-full crm-table">
                        <thead class="bg-white">
                            <tr><th>{{ __('Documento') }}</th><th>{{ __('Tipo') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Fecha') }}</th><th>{{ __('Archivo') }}</th><th></th></tr>
                        </thead>
                        <tbody>
                            @php
                                // Include KYC docs uploaded at register (reservation_id=null, metadata.user_id) so admin can review them here too
                                $kycDocs = $reservation->user_id
                                    ? \App\Models\Document::whereNull('reservation_id')
                                        ->where('metadata->user_id', $reservation->user_id)
                                        ->get()
                                    : collect();
                                $allDocs = $reservation->documents
                                    ->merge($kycDocs)->unique('id')->sortByDesc('created_at');
                            @endphp
                            @forelse($allDocs as $d)
                                @php
                                    $isRequested = data_get($d->metadata, 'requested') === true;
                                    $hasFile     = $d->file_path && $d->file_path !== 'pending';
                                    if ($isRequested && ! $hasFile) {
                                        $st = ['Solicitado','ink-500'];
                                    } else {
                                        $st = $statusLabel[$d->status] ?? ['—','ink-500'];
                                    }
                                    $previewPayload = [
                                        'url' => route('documents.preview', $d->id),
                                        'title' => $d->display_title,
                                        'filename' => $d->filename ?: basename((string) $d->file_path),
                                    ];
                                @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-9 rounded bg-ink-100 flex items-center justify-center text-ink-500"><i class="pi pi-file"></i></div>
                                            <div>
                                                <div class="text-[13px] font-semibold text-ink-900">{{ $d->display_title }}</div>
                                                @if($isRequested && ! $hasFile)
                                                    <div class="text-[11px] text-ink-500">{{ data_get($d->metadata, 'description') ?: 'Solicitado al cliente' }}</div>
                                                @else
                                                    <div class="text-[11px] text-ink-500">Subido {{ optional($d->generated_at ?? $d->created_at)->format('Y-m-d') }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="crm-pill bg-ink-100 text-ink-600">{{ $isRequested ? 'Requerido' : ucfirst($d->document_type ?? '—') }}</span></td>
                                    <td><span class="crm-pill bg-{{ $st[1] }}-soft text-{{ $st[1] }}">{{ $st[0] }}</span></td>
                                    <td class="text-[12px] text-ink-700">{{ optional($d->updated_at)->format('Y-m-d') }}</td>
                                    <td class="text-[12px] text-ink-500">
                                        @if($hasFile)
                                            <button type="button" onclick="openDocumentPreview(@js($previewPayload))" class="text-brand hover:underline text-left">{{ $d->filename }}</button>
                                        @elseif($isRequested)
                                            <span class="text-ink-400">{{ __('Pendiente de subir') }}</span>
                                        @else
                                            {{ $d->filename }}
                                        @endif
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        @php
                                            $isAutoGen   = in_array($d->document_type, ['payment_plan', 'purchase_promise', 'contract']);
                                            $hasSignNow  = (bool) data_get($d->metadata, 'signnow.document_id');
                                        @endphp
                                        @if($d->document_type === 'kyc')
                                            <button type="button" onclick="document.getElementById('modal-kyc-{{ $d->id }}').showModal()" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 mr-1"><i class="pi pi-eye text-[10px]"></i> {{ __('Ver') }}</button>
                                        @endif
                                        @if($hasSignNow && ! $d->isSigned())
                                            <button type="button" onclick="syncSignNow({{ $d->id }}, this)" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 mr-1" title="{{ __('Verificar si el cliente ya firmó en SignNow') }}"><i class="pi pi-refresh text-[10px]"></i> {{ __('Sincronizar firma') }}</button>
                                        @endif
                                        @if($d->status === 'pending' && ! $isAutoGen && $hasFile)
                                            <form method="POST" action="{{ route('documents.approve', $d->id) }}" class="inline m-0">@csrf<button type="submit" class="crm-btn crm-btn-primary text-[11px] py-1 px-3 mr-1">{{ __('Aprobar') }}</button></form>
                                            <form method="POST" action="{{ route('documents.reject', $d->id) }}" class="inline m-0">@csrf<button type="submit" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 mr-1">{{ __('Rechazar') }}</button></form>
                                        @endif
                                        @if($d->document_type !== 'kyc' && $hasFile)
                                            <button type="button" onclick="openDocumentPreview(@js($previewPayload))" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 mr-1"><i class="pi pi-eye text-[10px]"></i> {{ __('Ver') }}</button>
                                            <a href="{{ route('documents.download', $d->id) }}" class="crm-btn crm-btn-primary text-[11px] py-1 px-3 mr-1"><i class="pi pi-download text-[10px]"></i> {{ __('Descargar') }}</a>
                                        @endif
                                        @if($d->document_type !== 'kyc')
                                            @php
                                                // Un plan/promesa firmado bloquea la tarjeta del plan y el
                                                // estado del expediente: avisar que al borrarlo se destraban.
                                                $locksFlow = in_array($d->document_type, ['payment_plan', 'purchase_promise', 'contract'])
                                                    && in_array($d->status, ['signed', 'approved']);
                                                $editPayload = [
                                                    'url'      => route('admin.crm.document.update', $d->id),
                                                    'title'    => $d->title,
                                                    'type'     => $d->document_type,
                                                    'status'   => $d->status,
                                                    'date'     => optional($d->generated_at ?? $d->created_at)->format('Y-m-d'),
                                                    'filename' => $hasFile ? $d->filename : null,
                                                ];
                                                $deleteMsg = $isRequested
                                                    ? __('¿Eliminar esta solicitud de documento?')
                                                    : ($locksFlow
                                                        ? __('Se eliminará el archivo. El plan de pagos / contrato volverá a quedar editable y el expediente dejará de estar "contrato firmado". ¿Continuar?')
                                                        : __('¿Eliminar este documento? Se borrará también el archivo.'));
                                            @endphp
                                            @unless($isRequested)
                                                <button type="button" onclick="openEditDocument(@js($editPayload))" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 mr-1" title="{{ __('Editar') }}"><i class="pi pi-pencil text-[10px]"></i> {{ __('Editar') }}</button>
                                            @endunless
                                            <form method="POST" action="{{ route('admin.crm.document.delete', $d->id) }}" class="inline m-0" data-confirm="{{ $deleteMsg }}" onsubmit="return confirmDeleteDocument(event, this)">@csrf<button type="submit" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 text-err" title="{{ $isRequested ? __('Eliminar solicitud') : __('Borrar documento') }}"><i class="pi pi-trash text-[10px]"></i></button></form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-[12px] text-ink-500 py-6">{{ __('Sin documentos.') }} <button type="button" onclick="document.getElementById('modal-subir-documento').showModal()" class="text-brand font-semibold hover:underline">{{ __('Subir el primero') }}</button></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            {{-- ============ PAGOS ============ --}}
            @elseif($tab === 'pagos')
                @include('admin.crm._partials.plan_de_pagos', ['reservation' => $reservation])

                @php
                    $pendingApprovals = $reservation->payments
                        ->where('approval_status', 'pending')
                        ->whereNotNull('receipt_path')
                        ->sortByDesc('created_at');
                @endphp
                @if($pendingApprovals->isNotEmpty())
                <div class="crm-card overflow-hidden mt-5">
                    <div class="px-4 py-3 bg-warn-soft/40 border-b border-warn/20 flex items-center gap-2">
                        <i class="pi pi-clock text-warn"></i>
                        <div class="text-[13px] font-bold text-ink-700">{{ __('Pagos pendientes de aprobación') }}</div>
                        <span class="crm-pill bg-warn-soft text-warn ml-1">{{ $pendingApprovals->count() }}</span>
                    </div>
                    <div class="divide-y divide-ink-100">
                        @foreach($pendingApprovals as $p)
                            <div class="px-5 py-4 flex items-center gap-4">
                                <div class="flex-1 min-w-0">
                                    <div class="text-[13px] font-semibold text-ink-900">{{ $p->display_label }} · ${{ number_format((float) $p->amount, 2) }}</div>
                                    <div class="text-[11px] text-ink-500 mt-0.5 truncate">
                                        {{ __('Subido') }} {{ $p->created_at?->diffForHumans() }}
                                        @if($p->payment_method) · {{ $p->payment_method_label }} @endif
                                        @if($p->receipt_path) · <i class="pi pi-paperclip"></i> {{ __('comprobante') }} @endif
                                    </div>
                                </div>
                                <span class="crm-pill bg-warn-soft text-warn">{{ __('PENDIENTE') }}</span>
                                <div class="flex items-center gap-1">
                                    @if($p->receipt_path)
                                        @php
                                            $receiptPreviewPayload = [
                                                'url' => asset('storage/'.$p->receipt_path),
                                                'title' => __('Comprobante de pago'),
                                                'filename' => basename((string) $p->receipt_path),
                                            ];
                                        @endphp
                                        <button type="button" onclick="openDocumentPreview(@js($receiptPreviewPayload))" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3" title="{{ __('Ver comprobante') }}"><i class="pi pi-eye text-[10px]"></i> {{ __('Ver') }}</button>
                                    @endif
                                    <form method="POST" action="{{ route('admin.payments.approve', $p->id) }}" class="flex items-center gap-1 m-0">@csrf
                                        <button type="submit" name="decision" value="approved" class="crm-btn crm-btn-primary text-[11px] py-1 px-3" title="{{ __('Aprobar pago') }}"><i class="pi pi-check text-[10px]"></i> {{ __('Aprobar') }}</button>
                                        <button type="submit" name="decision" value="rejected" class="crm-btn crm-btn-ghost text-err text-[11px] py-1 px-3" title="{{ __('Rechazar pago') }}" onclick="return confirm({{ Js::from(__('¿Rechazar este pago?')) }});"><i class="pi pi-times text-[10px]"></i> {{ __('Rechazar') }}</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                @php
                    $planDocPagos = $reservation->documents->firstWhere('document_type', 'payment_plan');
                    $planSignedPagos = $planDocPagos && in_array($planDocPagos->status, ['signed', 'approved']);
                    $showPaymentSchedule = $planSignedPagos
                        || in_array($reservation->status, ['contract_signed', 'signed'])
                        || $reservation->budget_status === 'approved';
                @endphp

                @if($showPaymentSchedule)
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-5 mt-5">
                    <div class="crm-card p-4">
                        <div class="text-[10px] uppercase font-semibold text-ink-400">{{ __('Total contrato') }}</div>
                        <div class="text-[22px] font-bold text-ink-900 mt-1">${{ number_format($precio) }}</div>
                    </div>
                    <div class="crm-card p-4">
                        <div class="text-[10px] uppercase font-semibold text-ink-400">{{ __('Total pagado') }}</div>
                        <div class="text-[22px] font-bold text-ok-dark mt-1">${{ number_format($paid) }}</div>
                    </div>
                    <div class="crm-card p-4">
                        <div class="text-[10px] uppercase font-semibold text-ink-400">{{ __('Saldo') }}</div>
                        <div class="text-[22px] font-bold text-ink-900 mt-1">${{ number_format($precio - $paid) }}</div>
                    </div>
                    <div class="crm-card p-4">
                        <div class="text-[10px] uppercase font-semibold text-ink-400">{{ __('Próximo pago') }}</div>
                        @php $nextPay = $reservation->payments->where('status', 'pending')->sortBy('due_date')->first(); @endphp
                        <div class="text-[22px] font-bold text-warn mt-1">${{ number_format($nextPay->amount ?? 0) }}</div>
                    </div>
                </div>

                <div class="crm-card mb-5 p-4">
                    <div class="flex items-center justify-between text-[12px] text-ink-700 mb-2">
                        <span class="font-semibold">{{ __('Progreso del plan de pagos') }}</span><span class="font-bold">{{ $pct }}%</span>
                    </div>
                    <div class="crm-progress"><span class="bg-brand" style="width:{{ $pct }}%"></span></div>
                </div>

                <div class="crm-card overflow-hidden">
                    <div class="px-4 py-3 bg-ink-50 border-b border-ink-100 flex items-center justify-between">
                        <div class="text-[13px] font-bold text-ink-700">{{ __('Calendario de pagos') }}</div>
                        <button type="button" onclick="var t=document.getElementById('rp-target'); if(t)t.value=''; document.getElementById('modal-registrar-pago').showModal()" class="crm-btn crm-btn-primary text-[11px] py-1.5 px-3"><i class="pi pi-plus text-[10px]"></i> {{ __('Registrar pago') }}</button>
                    </div>
                    <table class="w-full crm-table">
                        <thead class="bg-white">
                            <tr><th>{{ __('Cuota') }}</th><th>{{ __('Fecha') }}</th><th>{{ __('Monto programado') }}</th><th>{{ __('Pagado') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Método') }}</th><th class="text-right">{{ __('Acción') }}</th></tr>
                        </thead>
                        <tbody>
                            @php $statusPay = ['paid' => ['Pagado','ok'],'pending' => ['Pendiente','warn'],'overdue' => ['Vencido','err']]; @endphp
                            @forelse($reservation->payments->sortBy('due_date') as $p)
                                @php
                                    $st = $p->isPartial() ? ['Parcial','warn'] : ($statusPay[$p->status] ?? ['—','ink-500']);
                                    // Datos que alimentan el modal de corrección de la cuota.
                                    $editPayload = [
                                        'id'             => $p->id,
                                        'subtitle'       => $p->display_label.' · '.(optional($p->due_date)->format('Y-m-d') ?? '—'),
                                        'label'          => $p->label,
                                        'amount'         => number_format((float) $p->amount, 2, '.', ''),
                                        'paid_amount'    => number_format((float) $p->paid_amount, 2, '.', ''),
                                        'due_date'       => optional($p->due_date)->format('Y-m-d'),
                                        'paid_at'        => optional($p->paid_at)->format('Y-m-d'),
                                        'payment_method' => $p->payment_method,
                                        'notes'          => $p->notes,
                                    ];
                                @endphp
                                <tr>
                                    <td class="text-[13px] font-semibold text-ink-900">{{ $p->display_label }}</td>
                                    <td class="text-[12px] text-ink-700">{{ optional($p->due_date)->format('Y-m-d') }}</td>
                                    <td class="text-[13px] text-ink-700">${{ number_format($p->amount) }}</td>
                                    <td class="text-[13px] font-bold {{ $p->paid_amount > 0 ? 'text-ok-dark' : 'text-ink-400' }}">
                                        ${{ number_format($p->paid_amount) }}
                                        @if($p->isPartial())
                                            <span class="block text-[11px] font-normal text-err">{{ __('Saldo') }}: ${{ number_format($p->remaining) }}</span>
                                        @endif
                                    </td>
                                    <td><span class="crm-pill bg-{{ $st[1] }}-soft text-{{ $st[1] }}">{{ $st[0] }}</span></td>
                                    <td class="text-[12px] text-ink-500">{{ $p->payment_method ?? '—' }}</td>
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-1 justify-end">
                                            @if($p->receipt_path)
                                                <button type="button"
                                                        onclick="openDocumentPreview(@js(['url' => asset('storage/'.$p->receipt_path), 'title' => __('Comprobante de pago'), 'filename' => basename((string) $p->receipt_path)]))"
                                                        class="crm-btn crm-btn-ghost text-[11px] py-1 px-3" title="{{ __('Ver comprobante') }}"><i class="pi pi-eye text-[10px]"></i> {{ __('Ver') }}</button>
                                            @endif
                                            @if($p->status !== 'paid')
                                                <button type="button"
                                                        onclick="abrirModalPago({{ $p->id }}, '{{ number_format($p->remaining, 2, '.', '') }}', @js($p->display_label))"
                                                        class="crm-btn crm-btn-primary text-[11px] py-1 px-3"><i class="pi pi-check text-[10px]"></i> {{ __('Pagar') }}</button>
                                            @endif
                                            {{-- Corregir la cuota: sirve también para pagos ya realizados
                                                 (montos mal cargados, fecha o método equivocados). --}}
                                            <button type="button" onclick="abrirModalEditarPago(@js($editPayload))"
                                                    class="crm-btn crm-btn-ghost text-[11px] py-1 px-3" title="{{ __('Editar / corregir el pago') }}">
                                                <i class="pi pi-pencil text-[10px]"></i> {{ __('Editar') }}
                                            </button>
                                            {{-- Pago ya registrado: adjuntar o reemplazar el recibo firmado/sellado --}}
                                            <input type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png" id="rcpt-file-{{ $p->id }}" onchange="attachReceiptToPayment({{ $p->id }}, this)">
                                            <button type="button" onclick="document.getElementById('rcpt-file-{{ $p->id }}').click()"
                                                    class="crm-btn crm-btn-ghost text-[11px] py-1 px-3" title="{{ __('Subir comprobante') }}">
                                                <i class="pi pi-paperclip text-[10px]"></i> {{ $p->receipt_path ? __('Reemplazar') : __('Adjuntar') }}
                                            </button>
                                            {{-- Borrar la fila entera: para cuotas que no deberían existir
                                                 (fechas o conceptos cargados mal). Editar no alcanza ahí. --}}
                                            @php
                                                $delMsg = $p->paid_amount > 0
                                                    ? __('Esta cuota tiene $:monto ya registrados como pagados y se borrará junto con su comprobante. ¿Eliminarla igual?', ['monto' => number_format((float) $p->paid_amount, 2)])
                                                    : __('¿Eliminar esta cuota del calendario?');
                                            @endphp
                                            <form method="POST" action="{{ route('admin.crm.payment.delete', $p->id) }}" class="inline m-0"
                                                  data-confirm="{{ $delMsg }}" data-label="{{ $p->display_label }}"
                                                  onsubmit="return confirmDeletePayment(event, this)">@csrf
                                                <button type="submit" class="crm-btn crm-btn-ghost text-[11px] py-1 px-3 text-err" title="{{ __('Eliminar cuota') }}">
                                                    <i class="pi pi-trash text-[10px]"></i> {{ __('Eliminar') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-[12px] text-ink-500 py-6">{{ __('Sin cuotas registradas.') }} <button type="button" onclick="var t=document.getElementById('rp-target'); if(t)t.value=''; document.getElementById('modal-registrar-pago').showModal()" class="text-brand font-semibold hover:underline">{{ __('Registrar pago') }}</button></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Adjunta/reemplaza el comprobante de un pago ya registrado.
                     Sube por chunks (evita 413) y luego lo vincula al pago. --}}
                <script>
                async function attachReceiptToPayment(paymentId, input) {
                    var file = input.files && input.files[0];
                    if (!file) return;

                    var csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
                    var chunkSize = 512 * 1024;
                    var total    = Math.ceil(file.size / chunkSize) || 1;
                    var uploadId = Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
                    var receiptPath = '';

                    try {
                        for (var i = 0; i < total; i++) {
                            var fd = new FormData();
                            fd.append('chunk', file.slice(i * chunkSize, (i + 1) * chunkSize));
                            fd.append('upload_id', uploadId);
                            fd.append('index', i);
                            fd.append('total', total);
                            fd.append('name', file.name);
                            fd.append('_token', csrf);

                            var res = await fetch('{{ route('admin.crm.payment.receipt') }}', {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                body: fd,
                                credentials: 'same-origin',
                            });
                            if (res.status === 413) throw new Error('El servidor rechazó el envío por tamaño (413).');
                            var d = await res.json().catch(function () { return {}; });
                            if (!res.ok || d.success === false) throw new Error(d.message || 'No se pudo subir el comprobante.');
                            if (d.done) receiptPath = d.path || '';
                        }

                        if (!receiptPath) throw new Error('No se pudo subir el comprobante.');

                        var link = await fetch('{{ url('admin/api/payments') }}/' + paymentId + '/receipt', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                            body: (function () { var f = new FormData(); f.append('receipt_path', receiptPath); return f; })(),
                            credentials: 'same-origin',
                        });
                        var ld = await link.json().catch(function () { return {}; });
                        if (!link.ok || ld.success === false) throw new Error(ld.message || 'No se pudo adjuntar el comprobante.');

                        if (window.crmToast) crmToast('Comprobante adjuntado.', 'ok');
                        window.location.reload();
                    } catch (e) {
                        alert(e.message || 'No se pudo adjuntar el comprobante.');
                    }
                }
                </script>
                @endif

            {{-- ============ HISTORIAL ============ --}}
            @elseif($tab === 'historial')
                <div class="crm-card overflow-hidden">
                    <div class="px-4 py-3 bg-ink-50 border-b border-ink-100 text-[13px] font-bold text-ink-700">{{ __('Actividad reciente') }}</div>
                    <div class="divide-y divide-ink-100">
                        @php
                            $events = collect();
                            foreach ($reservation->documents as $d) {
                                $events->push(['ok', $fullName.' subió documento "'.$d->display_title.'"', $d->updated_at, $d->status === 'approved' ? 'ok' : ($d->status === 'rejected' ? 'err' : 'warn')]);
                            }
                            foreach ($reservation->payments as $p) {
                                $events->push(['info', 'Pago registrado: '.$p->label.' por $'.number_format($p->amount), $p->paid_at ?? $p->created_at, $p->status === 'paid' ? 'ok' : 'warn']);
                            }
                            $events->push(['ok', 'Expediente creado', $reservation->created_at, 'ok']);
                            $events = $events->sortByDesc(fn($e) => $e[2]);
                        @endphp
                        @forelse($events as $e)
                            <div class="px-5 py-3 flex items-start gap-3">
                                <span class="dot bg-{{ $e[3] }} mt-2"></span>
                                <div class="flex-1 text-[13px] text-ink-700">{{ $e[1] }}</div>
                                <div class="text-[10px] text-ink-400 whitespace-nowrap mt-0.5">{{ optional($e[2])->diffForHumans() }}</div>
                            </div>
                        @empty
                            <div class="px-5 py-8 text-center text-[12px] text-ink-500">{{ __('Sin actividad registrada.') }}</div>
                        @endforelse
                    </div>
                </div>

            {{-- ============ COMUNICACIONES ============ --}}
            @elseif($tab === 'comunicaciones')
                <div class="grid grid-cols-3 gap-5">
                    <div class="crm-card col-span-2 flex flex-col h-[520px]">
                        <div class="px-5 py-3 border-b border-ink-100 flex items-center gap-3">
                            <div class="crm-avatar crm-avatar-sm" style="background:#7cb8e7">{{ $initial }}</div>
                            <div class="flex-1">
                                <div class="text-[14px] font-semibold text-ink-900">{{ $fullName }}</div>
                                <div class="text-[11px] text-ink-500">{{ __('Conversación activa') }}</div>
                            </div>
                        </div>
                        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-ink-50" id="admin-msg-scroll">
                            @php
                                $threadMessages = $reservation->messages()->with('sender')->get();
                                // Mark client-sent messages as read by admin when this tab is open
                                $reservation->messages()
                                    ->where('sender_role', 'client')
                                    ->whereNull('read_at')
                                    ->update(['read_at' => now()]);
                            @endphp
                            @forelse($threadMessages as $msg)
                                @php
                                    $isAdmin = $msg->sender_role === 'admin';
                                    $senderName = $msg->sender?->name ?? ($isAdmin ? 'Asesor' : $fullName);
                                @endphp
                                @if($isAdmin)
                                    <div class="flex justify-end">
                                        <div class="max-w-[70%]">
                                            <div class="bg-brand text-white rounded-2xl rounded-br-md px-4 py-2 text-[12px] whitespace-pre-line">{{ $msg->body }}</div>
                                            <div class="text-[10px] text-ink-400 mt-1 text-right">{{ $senderName }} · {{ $msg->created_at->format('Y-m-d H:i') }}</div>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex justify-start">
                                        <div class="max-w-[70%]">
                                            <div class="bg-ink-200 text-ink-900 rounded-2xl rounded-bl-md px-4 py-2 text-[12px] whitespace-pre-line">{{ $msg->body }}</div>
                                            <div class="text-[10px] text-ink-400 mt-1">{{ $senderName }} · {{ $msg->created_at->format('Y-m-d H:i') }}</div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <div class="text-center text-[12px] text-ink-500 mt-12">{{ __('Sin mensajes. Envía el primero abajo.') }}</div>
                            @endforelse
                        </div>
                        <form method="POST" action="{{ route('admin.crm.message.send') }}" class="p-3 border-t border-ink-100 flex items-center gap-2 m-0">@csrf
                            <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                            <input type="hidden" name="channel" value="chat">
                            <input type="text" name="message" required placeholder="{{ __('Escribir mensaje al cliente…') }}" autocomplete="off" maxlength="5000" class="flex-1 h-9 border border-ink-200 rounded-lg px-3 text-[13px]">
                            <button type="submit" class="crm-btn crm-btn-primary">{{ __('Enviar') }}</button>
                        </form>
                    </div>
                    <div class="space-y-4">
                        <div class="crm-card p-4">
                            <div class="text-[11px] uppercase font-semibold text-ink-400 mb-2">{{ __('Enviar por canal') }}</div>
                            <div class="flex gap-2 mt-2">
                                <form method="POST" action="{{ route('admin.crm.message.send') }}" class="flex-1 m-0">@csrf
                                    <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                                    <input type="hidden" name="channel" value="email">
                                    <input type="hidden" name="message" value="{{ __('Email enviado al cliente desde acción rápida.') }}">
                                    <button class="crm-btn crm-btn-ghost text-[11px] w-full justify-center"><i class="pi pi-envelope"></i> {{ __('Email') }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.crm.message.send') }}" class="flex-1 m-0">@csrf
                                    <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                                    <input type="hidden" name="channel" value="whatsapp">
                                    <input type="hidden" name="message" value="{{ __('WhatsApp enviado al cliente desde acción rápida.') }}">
                                    <button class="crm-btn crm-btn-ghost text-[11px] w-full justify-center"><i class="pi pi-whatsapp"></i> WhatsApp</button>
                                </form>
                            </div>
                        </div>
                        <div class="crm-card p-4">
                            <div class="text-[11px] uppercase font-semibold text-ink-400 mb-2">{{ __('Datos rápidos') }}</div>
                            <div class="text-[12px] text-ink-700 space-y-1">
                                <div>• Email: <span class="font-semibold">{{ $email }}</span></div>
                                <div>• Tel: <span class="font-semibold">{{ $phone }}</span></div>
                                <div>{{ __('• País:') }} <span class="font-semibold">{{ $reservation->country ?? '—' }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@include('admin.crm._partials.modal_subir_documento', ['reservationId' => $reservation->id])
@include('admin.crm._partials.modal_editar_documento')
@include('admin.crm._partials.modal_solicitar_documento', ['reservation' => $reservation])
@include('admin.crm._partials.modal_registrar_pago', ['reservationId' => $reservation->id])
@include('admin.crm._partials.modal_editar_pago')
@include('admin.crm._partials.document_preview_modal')

{{-- Confirmación HTML reutilizable (subir versión firmada y aprobada, etc.) --}}
<dialog id="confirmSignedModal" class="rounded-2xl p-0 backdrop:bg-black/40 m-auto">
    <div class="w-[460px] max-w-[92vw] bg-white rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-ink-100 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg border border-ink-200 flex items-center justify-center text-brand"><i class="pi pi-verified"></i></div>
            <div id="confirmSignedTitle" class="text-[15px] font-bold text-ink-900 flex-1">{{ __('Confirmar acción') }}</div>
            <button type="button" onclick="this.closest('dialog').close()" class="text-ink-400 hover:text-ink-700 p-1"><i class="pi pi-times text-[12px]"></i></button>
        </div>
        <div class="p-6">
            <p id="confirmSignedBody" class="text-[13px] text-ink-600 leading-relaxed"></p>
        </div>
        <div class="px-6 py-4 border-t border-ink-100 flex items-center gap-2 justify-end bg-ink-50">
            <button type="button" id="confirmSignedCancel" class="crm-btn crm-btn-ghost">{{ __('Cancelar') }}</button>
            <button type="button" id="confirmSignedOk" class="crm-btn crm-btn-primary"><i class="pi pi-upload"></i> {{ __('Subir y aprobar') }}</button>
        </div>
    </div>
</dialog>

{{-- Toast HTML para avisos/errores (reemplaza alert) --}}
<div id="crmToast" class="fixed bottom-5 right-5 z-[60] hidden">
    <div class="flex items-start gap-3 bg-white border border-ink-200 shadow-lg rounded-xl px-4 py-3 max-w-[360px]">
        <i id="crmToastIcon" class="pi pi-info-circle text-brand mt-0.5"></i>
        <div id="crmToastMsg" class="text-[12px] text-ink-700 leading-snug"></div>
        <button type="button" onclick="document.getElementById('crmToast').classList.add('hidden')" class="text-ink-400 hover:text-ink-700 ml-1"><i class="pi pi-times text-[11px]"></i></button>
    </div>
</div>

{{-- Wire Transfer Modal --}}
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

{{-- KYC view modal(s) — one per kyc Document in the expediente --}}
@foreach($reservation->documents->where('document_type', 'kyc') as $kycDoc)
    @include('admin.crm._partials.modal_kyc', [
        'id'          => 'modal-kyc-'.$kycDoc->id,
        'reservation' => $reservation,
        'kycDoc'      => $kycDoc,
    ])
@endforeach

@push('scripts')
<script>
const wireTransferUrl = "{{ route('reservations.wire', $reservation) }}";

// Auto-scroll the Comunicaciones chat to the bottom on load
(function() {
    const el = document.getElementById('admin-msg-scroll');
    if (el) el.scrollTop = el.scrollHeight;
})();

// Open wire transfer modal — render the print sheet inside an iframe so its own
// CSS (defined in the document <head>) is preserved and the design shows correctly.
function openWireTransferModal() {
    const modal = document.getElementById('wireTransferModal');
    const content = document.getElementById('wireTransferContent');

    modal.classList.remove('hidden');
    content.innerHTML = `<iframe id="wire-iframe" src="${wireTransferUrl}" title="{{ __('Datos para transferencia en USD') }}" style="width:794px;max-width:90vw;height:72vh;border:0;display:block;background:#fff"></iframe>`;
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

function syncSignNow(docId, btn) {
    const csrf = document.querySelector('meta[name=csrf-token]')?.content;
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="pi pi-spin pi-spinner text-[10px]"></i> Verificando…';
    fetch('/documents/' + docId + '/signnow/sync', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
    })
    .then(r => r.json())
    .then(data => {
        if (data.signed) {
            btn.innerHTML = '<i class="pi pi-check text-[10px]"></i> Firmado';
            setTimeout(() => window.location.reload(), 600);
        } else if (data.success) {
            btn.innerHTML = '<i class="pi pi-clock text-[10px]"></i> Pendiente';
            setTimeout(() => { btn.innerHTML = original; btn.disabled = false; }, 1500);
        } else {
            alert(data.message || 'No se pudo sincronizar con SignNow.');
            btn.innerHTML = original;
            btn.disabled = false;
        }
    })
    .catch(err => {
        alert(@json(__('Error de red: ')) + err.message);
        btn.innerHTML = original;
        btn.disabled = false;
    });
}

// Borrar una cuota del calendario: confirma con el diálogo del CRM. Avisa
// aparte cuando la cuota ya tiene monto pagado, porque se pierde el comprobante.
window.confirmDeletePayment = function (ev, form) {
    ev.preventDefault();
    const go = () => { form.onsubmit = null; form.submit(); };
    if (!window.crmConfirm) { if (confirm(form.dataset.confirm)) go(); return false; }
    crmConfirm({ title: @json(__('Eliminar cuota')) + ' · ' + form.dataset.label, body: form.dataset.confirm, ok: @json(__('Eliminar')), icon: 'pi-trash' })
        .then(ok => { if (ok) go(); });
    return false;
};

// Borrar documento: confirma con el diálogo del CRM y recién ahí envía el form.
window.confirmDeleteDocument = function (ev, form) {
    ev.preventDefault();
    const go = () => { form.onsubmit = null; form.submit(); };
    if (!window.crmConfirm) { if (confirm(form.dataset.confirm)) go(); return false; }
    crmConfirm({ title: @json(__('Borrar documento')), body: form.dataset.confirm, ok: @json(__('Borrar')), icon: 'pi-trash' })
        .then(ok => { if (ok) go(); });
    return false;
};

// ── Confirmación HTML reutilizable (devuelve Promise<boolean>) ──
window.crmConfirm = function (opts) {
    opts = opts || {};
    const modal  = document.getElementById('confirmSignedModal');
    const okBtn  = document.getElementById('confirmSignedOk');
    const cancel = document.getElementById('confirmSignedCancel');
    document.getElementById('confirmSignedTitle').textContent = opts.title || 'Confirmar acción';
    document.getElementById('confirmSignedBody').textContent  = opts.body  || '¿Confirmas esta acción?';
    okBtn.innerHTML = (opts.icon ? '<i class="pi ' + opts.icon + '"></i> ' : '') + (opts.ok || 'Confirmar');

    return new Promise((resolve) => {
        const cleanup = (val) => {
            okBtn.removeEventListener('click', onOk);
            cancel.removeEventListener('click', onCancel);
            modal.removeEventListener('close', onClose);
            modal.close();
            resolve(val);
        };
        const onOk = () => cleanup(true);
        const onCancel = () => cleanup(false);
        const onClose = () => { okBtn.removeEventListener('click', onOk); cancel.removeEventListener('click', onCancel); resolve(false); };
        okBtn.addEventListener('click', onOk);
        cancel.addEventListener('click', onCancel);
        modal.addEventListener('close', onClose, { once: true });
        modal.showModal();
    });
};

// ── Toast HTML para avisos/errores (reemplaza alert) ──
window.crmToast = function (msg, type) {
    const box  = document.getElementById('crmToast');
    const icon = document.getElementById('crmToastIcon');
    document.getElementById('crmToastMsg').textContent = msg;
    icon.className = 'pi mt-0.5 ' + (type === 'err' ? 'pi-exclamation-triangle text-err' : (type === 'ok' ? 'pi-check-circle text-ok' : 'pi-info-circle text-brand'));
    box.classList.remove('hidden');
    clearTimeout(window._crmToastT);
    window._crmToastT = setTimeout(() => box.classList.add('hidden'), 5000);
};

// ── Subida por chunks de documentos firmados (plan de pagos / contrato) ──
// Evita el 413 ("Too Large") partiendo el archivo en trozos de 512 KB, igual
// que la subida del menú del cliente. El backend reensambla y finaliza.
// Monta el pill en cada form de firmado. Se re-ejecuta tras los swaps de
// innerHTML del tab de documentos, por eso es idempotente.
window.mountSignedMorphs = function (root) {
    if (!window.UploadMorph) return;
    (root || document).querySelectorAll('form[data-signed-upload]').forEach(function (form) {
        const slot  = form.querySelector('[data-signed-slot]');
        const input = form.querySelector('input[type=file]');
        if (!slot || !input || slot.dataset.mounted) return;
        slot.dataset.mounted = '1';
        UploadMorph.mount(input, {
            into: slot,
            cancelable: false,
            label: @json(__('Cambiar')),
            emptyName: @json(__('Seleccionar versión firmada')),
            emptySub: @json(__('o arrástralo aquí · PDF, DOC o imagen')),
            onSubmit: function () { input.click(); }
        });
    });
};
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { mountSignedMorphs(); });
} else { mountSignedMorphs(); }

document.addEventListener('submit', async function(ev) {
    const form = ev.target.closest('form[data-signed-upload]');
    if (!form) return;
    ev.preventDefault();

    const input    = form.querySelector('input[type=file]');
    const btn      = form.querySelector('button[type=submit]');
    const token    = form.querySelector('input[name=_token]')?.value
                     || document.querySelector('meta[name=csrf-token]')?.content;
    const url      = form.dataset.url;
    const file     = input?.files?.[0];
    const morph    = window.UploadMorph ? UploadMorph.of(input) : null;

    if (!file) { crmToast('Selecciona un archivo.', 'err'); return; }
    const okConfirm = await crmConfirm({
        title: 'Subir versión firmada',
        body: 'Se subirá la versión firmada y quedará aprobada sin esperar la confirmación del cliente. ¿Continuar?',
        ok: 'Subir y aprobar',
        icon: 'pi-upload',
    });
    if (!okConfirm) return;

    const original = btn.innerHTML;
    btn.disabled = true;

    try {
        await UploadMorph.chunked(morph, file, url, {}, token);
        morph.done(@json(__('Versión firmada y aprobada')));
        // deja correr la elevación antes de recargar
        setTimeout(function () { window.location.reload(); }, 1200);
    } catch (e) {
        const msg = e.message || 'No se pudo subir el archivo.';
        crmToast(msg, 'err');
        if (morph) morph.fail(msg);
        btn.disabled = false;
        btn.innerHTML = original;
    }
});
</script>
@endpush
@endsection
