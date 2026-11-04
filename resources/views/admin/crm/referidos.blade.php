@extends('layouts.admin_crm')
@section('title', __('Enlaces de referido').' — CRM '.config('company.brand'))
@section('page_title', __('Enlaces de referido'))
@section('page_breadcrumb', __('Equipo · Enlaces de referido'))
@php $activeRoute = 'crm.referidos'; @endphp

@section('content')
<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    <div class="text-[13px] text-ink-500">{{ __('Cada broker y cada vendedor tiene su enlace. Quien entra por él queda atribuido a ese vendedor: al registrarse, o si ya tenía cuenta y aún no tenía vendedor. El broker y la agencia se ven después en Usuarios y en sus reservas.') }}</div>

    @if(\App\Support\Referral::canRefer($me))
        <div class="crm-card p-5">
            <div class="text-[14px] font-semibold text-ink-900 mb-1">{{ __('Tu enlace') }}</div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 mt-2">
                <input readonly value="{{ route('referral.go', $me->referralCode()) }}" class="crm-input pl-3 font-mono text-[12.5px] flex-1" data-ref-link>
                <button type="button" class="crm-btn crm-btn-primary" data-copy><i class="pi pi-copy"></i> {{ __('Copiar') }}</button>
            </div>
        </div>
    @endif

    {{-- El broker nuevo tiene que registrarse como broker para tener enlace:
         si entra por /login con Google queda como cliente (Ernesto, 2 nov). --}}
    <div class="crm-card p-5">
        <div class="text-[14px] font-semibold text-ink-900 mb-1">{{ __('Enlace de alta para brokers') }}</div>
        <div class="text-[12.5px] text-ink-500">{{ __('Mándaselo al broker que aún no tiene cuenta: se registra ya como broker y su enlace aparece aquí. Si alguno se registró como cliente, cámbiale el rol a Broker en Usuarios → Editar usuario.') }}</div>
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 mt-3">
            <input readonly value="{{ route('register', ['perfil' => 'broker']) }}" class="crm-input pl-3 font-mono text-[12.5px] flex-1">
            <button type="button" class="crm-btn crm-btn-primary" data-copy="{{ route('register', ['perfil' => 'broker']) }}"><i class="pi pi-copy"></i> {{ __('Copiar') }}</button>
        </div>
    </div>

    <div class="crm-card overflow-hidden">
        <div class="px-5 py-3 border-b border-ink-100 text-[14px] font-semibold text-ink-900">{{ __('Enlaces del equipo') }}</div>
        <div class="table-scroll">
            <table class="crm-table w-full text-[12.5px]">
                <thead><tr>
                    <th class="text-left">{{ __('Vendedor') }}</th>
                    <th class="text-left">{{ __('Enlace') }}</th>
                    <th class="text-right">{{ __('Personas') }}</th>
                    <th class="text-right">{{ __('Entradas') }}</th>
                    <th class="text-right">{{ __('Clientes') }}</th>
                    <th></th>
                </tr></thead>
                <tbody>
                @foreach($sellers as $s)
                    @php $st = $stats[$s->id] ?? null; @endphp
                    <tr>
                        <td><div class="font-semibold text-ink-900">{{ $s->name }}</div><div class="text-[11px] text-ink-400">{{ $s->role === 'admin' ? __('Equipo') : __('Broker') }} · {{ $s->email }}</div></td>
                        <td class="font-mono text-[11.5px] text-ink-600 break-all">{{ route('referral.go', $s->referral_code) }}</td>
                        <td class="text-right">{{ $st->personas ?? 0 }}</td>
                        <td class="text-right">{{ $st->entradas ?? 0 }}</td>
                        <td class="text-right font-semibold text-ink-900">{{ $clientes[$s->id] ?? 0 }}</td>
                        <td class="text-right whitespace-nowrap">
                            <button type="button" class="crm-btn crm-btn-ghost !py-1 !px-2" data-copy="{{ route('referral.go', $s->referral_code) }}" title="{{ __('Copiar') }}"><i class="pi pi-copy"></i></button>
                            <a href="?vendedor={{ $s->id }}#entradas" class="crm-btn crm-btn-ghost !py-1 !px-2" title="{{ __('Ver entradas') }}"><i class="pi pi-list"></i></a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="crm-card overflow-hidden" id="entradas">
        <div class="px-5 py-3 border-b border-ink-100 flex items-center gap-2">
            <div class="text-[14px] font-semibold text-ink-900 flex-1">{{ __('Quién ha entrado') }}@if($quien) · {{ $sellers->firstWhere('id', $quien)?->name }}@endif</div>
            @if($quien)<a href="{{ route('admin.crm.referidos') }}#entradas" class="text-[12px] text-ink-500 underline">{{ __('Ver todos') }}</a>@endif
        </div>
        <div class="table-scroll">
            <table class="crm-table w-full text-[12.5px]">
                <thead><tr>
                    <th class="text-left">{{ __('Cliente') }}</th>
                    <th class="text-left">{{ __('Vendedor') }}</th>
                    <th class="text-right">{{ __('Entradas') }}</th>
                    <th class="text-left">{{ __('Primera vez') }}</th>
                    <th class="text-left">{{ __('Última vez') }}</th>
                </tr></thead>
                <tbody>
                @forelse($visitas as $v)
                    <tr>
                        <td>
                            @if($v->user)
                                <button type="button" onclick="window.location='{{ route('admin.profiles') }}?q={{ urlencode($v->user->email) }}'" class="text-left"><span class="font-semibold text-ink-900">{{ $v->user->name }}</span> <span class="text-ink-400">· {{ $v->user->email }}</span></button>
                            @else
                                <span class="text-ink-500">{{ __('Visitante sin cuenta todavía') }}</span>
                            @endif
                        </td>
                        <td>{{ $v->referrer?->name ?? '—' }}</td>
                        <td class="text-right">{{ $v->visits }}</td>
                        <td>{{ $v->first_seen_at?->translatedFormat('j M Y, H:i') }}</td>
                        <td>{{ $v->last_seen_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-ink-500 py-8">{{ __('Todavía no ha entrado nadie por ningún enlace.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $visitas->links() }}</div>
    </div>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
        var t = b.dataset.copy || document.querySelector('[data-ref-link]').value;
        if (navigator.clipboard) navigator.clipboard.writeText(t);
        var old = b.innerHTML; b.innerHTML = '<i class="pi pi-check"></i>';
        setTimeout(function () { b.innerHTML = old; }, 1400);
    });
});
</script>
@endsection
