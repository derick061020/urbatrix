@extends('layouts.admin_crm')
@section('title', __('Formación').' — CRM '.config('company.brand'))
@section('page_title', __('Formación'))
@section('page_breadcrumb', __('Equipo · Primeros pasos de brokers y personal'))

@section('content')
@php
    $brokers   = $rows->where('state.role', 'broker');
    $equipo    = $rows->where('state.role', 'owner');
    $certCount = $rows->filter(fn ($r) => $r['state']['pct'] === 100)->count();
@endphp
<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach([
            [__('Brokers'), $brokers->count()],
            [__('Personal'), $equipo->count()],
            [__('Certificados'), $certCount],
            [__('Progreso medio'), ($rows->count() ? round($rows->avg('state.pct')) : 0).'%'],
        ] as [$lbl, $val])
            <div class="crm-card px-4 py-3">
                <div class="text-[11px] uppercase tracking-[0.1em] text-ink-500 font-semibold">{{ $lbl }}</div>
                <div class="font-display text-[24px] font-bold text-ink-950 mt-1">{{ $val }}</div>
            </div>
        @endforeach
    </div>

    @foreach([[__('Brokers'), $brokers], [__('Personal de la desarrolladora'), $equipo]] as [$titulo, $lista])
    <div class="crm-card overflow-hidden">
        <div class="px-5 py-3 border-b border-ink-100 text-[14px] font-semibold text-ink-900">{{ $titulo }} <span class="text-ink-400 font-normal">· {{ $lista->count() }}</span></div>
        <div class="table-scroll">
            <table class="crm-table w-full text-[12.5px]">
                <thead><tr>
                    <th class="text-left">{{ __('Nombre') }}</th>
                    <th class="text-left">{{ __('Pasos') }}</th>
                    <th class="w-1/3 text-left">{{ __('Progreso') }}</th>
                    <th class="text-left">{{ __('Pendiente') }}</th>
                    <th class="text-left">{{ __('Estado') }}</th>
                </tr></thead>
                <tbody>
                @forelse($lista as $r)
                    @php $u = $r['user']; $s = $r['state']; $next = collect($s['steps'])->firstWhere('done', false); @endphp
                    <tr>
                        <td>
                            <div class="font-semibold text-ink-900">{{ $u->name }}</div>
                            <div class="text-[11.5px] text-ink-500">{{ $u->email }}</div>
                        </td>
                        <td class="whitespace-nowrap">{{ $s['done'] }} / {{ $s['total'] }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="crm-progress flex-1"><span class="{{ $s['pct'] === 100 ? 'bg-ok' : 'bg-brand' }}" style="width:{{ $s['pct'] }}%"></span></div>
                                <span class="text-[12px] font-semibold text-ink-900 w-10 text-right">{{ $s['pct'] }}%</span>
                            </div>
                        </td>
                        <td class="text-ink-600">{{ $next['h'] ?? '—' }}</td>
                        <td class="whitespace-nowrap">
                            @if($s['pct'] === 100)
                                <span class="crm-pill" style="background:#FBF1DC;color:#8A5E13">🏅 {{ __('Certificado') }}@if($s['certified']) · {{ \Illuminate\Support\Carbon::parse($s['certified'])->format('d/m/Y') }}@endif</span>
                            @elseif($s['done'] === 0)
                                <span class="crm-pill">{{ __('Sin empezar') }}</span>
                            @else
                                <span class="crm-pill">{{ __('En curso') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-ink-500 py-8">{{ __('Nadie todavía.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endforeach
</div>
@endsection
