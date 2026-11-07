@extends('layouts.admin_crm')
@section('title', __('Unidades — CRM Duna Makai'))
@section('page_title', __('Unidades'))
@section('page_breadcrumb', __('Proyectos · Gestión de unidades'))
@php $activeRoute = 'units'; @endphp

@section('content')
@php
    // Filtros por estado (pestañas) y búsqueda de texto. Se resuelven del lado del
    // servidor para que funcionen junto con la paginación.
    $statusFilters = [
        'available' => ['AVAILABLE','available'],
        'reserved'  => ['RESERVED','reserved'],
        'sold'      => ['SOLD','sold'],
    ];
    $activeStatus = request('status');
    if (!array_key_exists($activeStatus, $statusFilters)) $activeStatus = '';
    $search = trim((string) request('q'));

    $unitsQuery = \App\Models\Unit::with('agent')
        ->when($activeStatus, fn ($q) => $q->whereIn('status', $statusFilters[$activeStatus]))
        ->when($search !== '', function ($q) use ($search) {
            $like = '%'.$search.'%';
            $q->where(function ($sub) use ($like) {
                $sub->where('custom_id', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('type', 'like', $like)
                    ->orWhere('layout', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like);
            });
        })
        ;

    // Filtro por cada columna (fila de filtros bajo la cabecera) y orden por
    // columna; por defecto Etapa 1 y luego Etapa 2, por número de unidad
    // (reunión del 5 nov).
    $f = array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) request('f', []));
    $num = fn ($k) => isset($f[$k]) && is_numeric($f[$k]) ? (float) $f[$k] : null;
    $unitsQuery
        ->when($f['unidad'] ?? '', fn ($q, $v) => $q->where(fn ($s) => $s->where('name', 'like', "%$v%")->orWhere('custom_id', 'like', "%$v%")))
        ->when($f['etapa'] ?? '', fn ($q, $v) => $q->where('custom_2', $v))
        ->when($f['tipo'] ?? '', fn ($q, $v) => $q->where('layout', $v))
        ->when($f['planta'] ?? '', fn ($q, $v) => $q->where('floor', $v))
        ->when($f['hab'] ?? '', fn ($q, $v) => $q->where('bedrooms', $v))
        ->when($num('int_min') !== null, fn ($q) => $q->where('internal_area', '>=', $num('int_min')))
        ->when($num('ter_min') !== null, fn ($q) => $q->where('external_area', '>=', $num('ter_min')))
        ->when($num('precio_min') !== null, fn ($q) => $q->where('price', '>=', $num('precio_min')))
        ->when($num('precio_max') !== null, fn ($q) => $q->where('price', '<=', $num('precio_max')))
        ->when($f['estado'] ?? '', fn ($q, $v) => $q->whereIn('status', [strtoupper($v), strtolower($v)]))
        ->when($f['cliente'] ?? '', fn ($q, $v) => $q->whereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", ["%$v%"]))
        ->when(($f['publico'] ?? '') !== '', fn ($q) => $q->where('public', $f['publico'] === '1'));

    $sortCols = [
        'etapa'  => 'custom_2', 'tipo' => 'layout', 'planta' => 'floor', 'hab' => 'bedrooms',
        'int' => 'internal_area', 'ter' => 'external_area', 'precio' => 'price', 'estado' => 'status',
        'cliente' => 'first_name', 'publico' => 'public',
    ];
    $sort = request('sort', 'etapa');
    $dir  = request('dir') === 'desc' ? 'desc' : 'asc';
    if ($sort === 'unidad') {
        $unitsQuery->orderByRaw('CAST(name AS UNSIGNED) '.$dir)->orderBy('name', $dir);
    } else {
        $sort = array_key_exists($sort, $sortCols) ? $sort : 'etapa';
        $unitsQuery->orderBy($sortCols[$sort], $dir)->orderByRaw('CAST(name AS UNSIGNED)');
    }
    $unitsQuery->orderBy('id');
    $sortLink = fn ($col) => request()->fullUrlWithQuery(['sort' => $col, 'dir' => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc', 'page' => null]);
    $sortIcon = fn ($col) => $sort === $col ? ($dir === 'asc' ? '▲' : '▼') : '';
    $opc = fn ($col) => \App\Models\Unit::whereNotNull($col)->where($col, '!=', '')->distinct()->orderBy($col)->pluck($col);

    $units = $unitsQuery->paginate(50)->withQueryString();
    $countAvailable = \App\Models\Unit::whereIn('status', ['AVAILABLE','available'])->count();
    $countReserved  = \App\Models\Unit::whereIn('status', ['RESERVED','reserved'])->count();
    $countSold      = \App\Models\Unit::whereIn('status', ['SOLD','sold'])->count();

    // Estadísticas de vistas por unidad (mismas métricas que el formulario), en una
    // sola consulta agrupada para las unidades de la página actual.
    $viewStatsByUnit = \App\Models\UnitView::query()
        ->selectRaw('unit_id, COUNT(*) as total')
        ->selectRaw('SUM(CASE WHEN viewed_at >= ? THEN 1 ELSE 0 END) as today', [today()])
        ->selectRaw('SUM(CASE WHEN viewed_at >= ? THEN 1 ELSE 0 END) as week', [now()->subDays(7)])
        ->selectRaw('SUM(CASE WHEN viewed_at >= ? THEN 1 ELSE 0 END) as month', [now()->subDays(30)])
        ->whereIn('unit_id', $units->pluck('id'))
        ->groupBy('unit_id')
        ->get()
        ->keyBy('unit_id');
@endphp

<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    @if(session('success'))<div class="px-4 py-2 rounded-lg bg-ok-soft text-ok-dark text-[12px]">{{ session('success') }}</div>@endif

    @if($errors->any())
        <div class="px-4 py-2 rounded-lg bg-err-soft text-err text-[12px]">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-[14px] font-semibold text-ink-700">{{ $units->total() }} unidades totales</div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="document.getElementById('modal-descuentos').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-tag"></i> {{ __('Descuentos') }}</button>
            <button type="button" onclick="document.getElementById('modal-exportar-unidades').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-upload"></i> {{ __('Exportar') }}</button>
            <button type="button" onclick="document.getElementById('modal-pisos').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-building"></i> {{ __('Pisos') }}</button>
            <button type="button" onclick="document.getElementById('modal-config-unidades').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-cog"></i> {{ __('Configuraciones') }}</button>
            <a href="{{ route('admin.units.create') }}" class="crm-btn crm-btn-primary"><i class="pi pi-plus"></i> {{ __('Nueva unidad') }}</a>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        <div class="crm-card p-3 sm:p-4 border-t-[3px]" style="border-top-color:#1fc16b">
            <div class="text-[9px] sm:text-[10px] uppercase tracking-normal sm:tracking-wide font-semibold text-ink-400">{{ __('Unidades disponibles') }}</div>
            <div class="text-[26px] font-bold text-ink-900 leading-tight mt-1">{{ $countAvailable }}</div>
        </div>
        <div class="crm-card p-3 sm:p-4 border-t-[3px]" style="border-top-color:#fa7319">
            <div class="text-[9px] sm:text-[10px] uppercase tracking-normal sm:tracking-wide font-semibold text-ink-400">{{ __('Unidades reservadas') }}</div>
            <div class="text-[26px] font-bold text-ink-900 leading-tight mt-1">{{ $countReserved }}</div>
        </div>
        <div class="crm-card p-3 sm:p-4 border-t-[3px]" style="border-top-color:#5c7c68">
            <div class="text-[9px] sm:text-[10px] uppercase tracking-normal sm:tracking-wide font-semibold text-ink-400">{{ __('Unidades vendidas') }}</div>
            <div class="text-[26px] font-bold text-ink-900 leading-tight mt-1">{{ $countSold }}</div>
        </div>
    </div>

    <div class="crm-card">
        <div class="p-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-3">
            <div class="flex items-center gap-1 overflow-x-auto -mx-1 px-1">
                @php
                    $unitTabs = ['' => 'Todos', 'available' => 'Disponibles', 'reserved' => 'Reservados', 'sold' => 'Vendidas'];
                @endphp
                @foreach ($unitTabs as $tabKey => $tabLabel)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $tabKey ?: null, 'page' => null]) }}"
                       class="crm-tab {{ $activeStatus === $tabKey ? 'active' : '' }}">{{ __($tabLabel) }}</a>
                @endforeach
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2 sm:ml-auto w-full sm:w-auto">
                @if($activeStatus)<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
                <div class="relative w-full sm:w-64">
                    <i class="pi pi-search absolute top-1/2 -translate-y-1/2 left-3 text-ink-400"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Buscar unidad…') }}" class="crm-input pr-3">
                </div>
                <button type="submit" class="crm-btn crm-btn-ghost"><i class="pi pi-filter"></i> {{ __('Filtros') }}</button>
                @if($search !== '' || $activeStatus)
                    <a href="{{ url()->current() }}" class="crm-btn crm-btn-ghost" title="{{ __('Limpiar filtros') }}"><i class="pi pi-times"></i></a>
                @endif
                <button type="button" id="units-bulk-delete" class="crm-btn crm-btn-ghost text-err disabled:opacity-40 disabled:cursor-not-allowed" disabled><i class="pi pi-trash"></i> {{ __('Eliminar') }} (<span id="units-selected-count">0</span>)</button>
            </form>
        </div>

        <form id="units-f" method="GET" class="hidden">
            @foreach(['status' => $activeStatus ?: null, 'q' => $search ?: null, 'sort' => request('sort'), 'dir' => request('dir')] as $k => $v)
                @if($v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
            @endforeach
        </form>
        <div class="overflow-x-auto">
            <table class="w-full crm-table">
                <thead class="bg-ink-50">
                    <tr>
                        <th class="w-6"><input type="checkbox" class="w-4 h-4 accent-brand" id="units-select-all" title="{{ __('Seleccionar todo') }}"></th>
                        @foreach(['unidad' => 'Unidad', 'etapa' => 'Etapa', 'tipo' => 'Tipo', 'planta' => 'Planta', 'hab' => 'Hab./Baños', 'int' => 'Int. m²', 'ter' => 'Terraza m²', 'precio' => 'Precio'] as $col => $lbl)
                            <th><a href="{{ $sortLink($col) }}" class="hover:text-brand whitespace-nowrap">{{ __($lbl) }} <span class="text-[9px]">{{ $sortIcon($col) }}</span></a></th>
                        @endforeach
                        <th>{{ __('Vistas') }}</th>
                        @foreach(['estado' => 'Estado', 'cliente' => 'Cliente', 'publico' => 'Público'] as $col => $lbl)
                            <th><a href="{{ $sortLink($col) }}" class="hover:text-brand whitespace-nowrap">{{ __($lbl) }} <span class="text-[9px]">{{ $sortIcon($col) }}</span></a></th>
                        @endforeach
                        <th></th>
                    </tr>
                    {{-- Un filtro por columna; se aplican al cambiar. --}}
                    <tr class="units-filtros">
                        <th></th>
                        <th><input form="units-f" name="f[unidad]" value="{{ $f['unidad'] ?? '' }}" placeholder="{{ __('Nº') }}" class="crm-input !h-8 !text-[12px] pl-2 w-16"></th>
                        <th><select form="units-f" name="f[etapa]" class="crm-input !h-8 !text-[12px] pl-2"><option value="">{{ __('Todas') }}</option>@foreach($opc('custom_2') as $o)<option @selected(($f['etapa'] ?? '') === $o)>{{ $o }}</option>@endforeach</select></th>
                        <th><select form="units-f" name="f[tipo]" class="crm-input !h-8 !text-[12px] pl-2"><option value="">{{ __('Todos') }}</option>@foreach($opc('layout') as $o)<option @selected(($f['tipo'] ?? '') === $o)>{{ $o }}</option>@endforeach</select></th>
                        <th><select form="units-f" name="f[planta]" class="crm-input !h-8 !text-[12px] pl-2"><option value="">{{ __('Todas') }}</option>@foreach($opc('floor') as $o)<option value="{{ $o }}" @selected(($f['planta'] ?? '') === $o)>{{ \App\Support\UnitOptions::floorShort($o) }}</option>@endforeach</select></th>
                        <th><select form="units-f" name="f[hab]" class="crm-input !h-8 !text-[12px] pl-2"><option value="">{{ __('Todas') }}</option>@foreach($opc('bedrooms') as $o)<option @selected((string) ($f['hab'] ?? '') === (string) $o)>{{ $o }}</option>@endforeach</select></th>
                        <th><input form="units-f" type="number" step="any" name="f[int_min]" value="{{ $f['int_min'] ?? '' }}" placeholder="{{ __('mín.') }}" class="crm-input !h-8 !text-[12px] pl-2 w-20"></th>
                        <th><input form="units-f" type="number" step="any" name="f[ter_min]" value="{{ $f['ter_min'] ?? '' }}" placeholder="{{ __('mín.') }}" class="crm-input !h-8 !text-[12px] pl-2 w-20"></th>
                        <th class="whitespace-nowrap">
                            <input form="units-f" type="number" name="f[precio_min]" value="{{ $f['precio_min'] ?? '' }}" placeholder="{{ __('desde') }}" class="crm-input !h-8 !text-[12px] pl-2 w-24">
                            <input form="units-f" type="number" name="f[precio_max]" value="{{ $f['precio_max'] ?? '' }}" placeholder="{{ __('hasta') }}" class="crm-input !h-8 !text-[12px] pl-2 w-24 mt-1">
                        </th>
                        <th></th>
                        <th><select form="units-f" name="f[estado]" class="crm-input !h-8 !text-[12px] pl-2"><option value="">{{ __('Todos') }}</option>@foreach(['available' => 'Disponible', 'reserved' => 'Reservada', 'held' => 'Bloqueada', 'sold' => 'Vendida'] as $k => $o)<option value="{{ $k }}" @selected(($f['estado'] ?? '') === $k)>{{ __($o) }}</option>@endforeach</select></th>
                        <th><input form="units-f" name="f[cliente]" value="{{ $f['cliente'] ?? '' }}" placeholder="{{ __('Nombre') }}" class="crm-input !h-8 !text-[12px] pl-2 w-28"></th>
                        <th><select form="units-f" name="f[publico]" class="crm-input !h-8 !text-[12px] pl-2"><option value="">{{ __('Todos') }}</option><option value="1" @selected(($f['publico'] ?? '') === '1')>{{ __('Sí') }}</option><option value="0" @selected(($f['publico'] ?? '') === '0')>{{ __('No') }}</option></select></th>
                        <th class="text-right">@if(array_filter($f, fn ($v) => $v !== '' && $v !== null))<a href="{{ request()->fullUrlWithQuery(['f' => null, 'page' => null]) }}" class="text-[11px] text-ink-500 underline">{{ __('Limpiar') }}</a>@endif</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $statusMap = [
                            'AVAILABLE' => ['DISPONIBLE','ok'], 'available' => ['DISPONIBLE','ok'],
                            'RESERVED'  => ['RESERVADA','warn'],  'reserved'  => ['RESERVADA','warn'],
                            'SOLD'      => ['VENDIDA','err'],     'sold'      => ['VENDIDA','err'],
                            'HELD'      => ['BLOQUEADA','ink-500'], 'held'    => ['BLOQUEADA','ink-500'],
                        ];
                    @endphp
                    @forelse($units as $u)
                        @php $st = $statusMap[$u->status] ?? ['—','ink-500']; @endphp
                        <tr>
                            <td><input type="checkbox" class="w-4 h-4 accent-brand unit-select" value="{{ $u->id }}"></td>
                            <td class="text-[13px] font-semibold text-ink-900">{{ $u->custom_id ?? $u->name }}</td>
                            <td class="text-[12px] text-ink-700 whitespace-nowrap">{{ $u->custom_2 ?: '—' }}</td>
                            <td class="text-[12px] text-ink-700">{{ $u->layout ?? $u->type ?? '—' }}</td>
                            <td class="text-[12px] text-ink-700">{{ filled($u->floor) ? \App\Support\UnitOptions::floorShort($u->floor) : '—' }}</td>
                            <td class="text-[12px] text-ink-700">{{ $u->bedrooms ?? '—' }}B · {{ $u->bathrooms ?? '—' }}Ba</td>
                            <td class="text-[12px] text-ink-700">{{ $u->internal_area ?? '—' }}</td>
                            <td class="text-[12px] text-ink-700">{{ $u->external_area ?? '—' }}</td>
                            <td class="text-[13px] font-bold text-ok-dark">${{ number_format($u->price ?? 0, 0) }}</td>
                            @php
                                $vs      = $viewStatsByUnit[$u->id] ?? null;
                                $vToday  = (int) ($vs->today ?? 0);
                                $vWeek   = (int) ($vs->week  ?? 0);
                                $vMonth  = (int) ($vs->month ?? 0);
                                $vTotal  = (int) ($vs->total ?? 0);
                            @endphp
                            <td>
                                <a href="{{ route('admin.units.edit', $u->id) }}#historial-vistas"
                                   class="inline-flex flex-col group"
                                   title="Hoy: {{ $vToday }} · 7d: {{ $vWeek }} · 30d: {{ $vMonth }} · Total: {{ $vTotal }}">
                                    <span class="flex items-center gap-1.5">
                                        <i class="pi pi-eye text-ink-400 text-[11px] group-hover:text-brand"></i>
                                        <span class="text-[13px] font-bold text-ink-900">{{ number_format($vTotal) }}</span>
                                        @if($vToday > 0)
                                            <span class="crm-pill bg-ok-soft text-ok-dark text-[10px]">+{{ $vToday }} hoy</span>
                                        @endif
                                    </span>
                                    <span class="text-[10px] text-ink-400 mt-0.5">7d {{ $vWeek }} · 30d {{ $vMonth }}</span>
                                </a>
                            </td>
                            <td>
                                <span class="crm-pill bg-{{ $st[1] }}-soft text-{{ $st[1] }}">{{ $st[0] }}</span>
                                @if($u->reserved_until && $u->reserved_until->isFuture())
                                    <div class="text-[10px] text-warn mt-1 whitespace-nowrap"><i class="pi pi-clock text-[9px]"></i> Vence {{ $u->reserved_until->diffForHumans() }}</div>
                                @endif
                            </td>
                            <td class="text-[12px] text-ink-700">{{ ($u->first_name ? ($u->first_name.' '.$u->last_name) : '—') }}</td>
                            <td>
                                <button type="button"
                                        class="crm-toggle {{ $u->public ? 'on' : '' }} unit-toggle-public"
                                        data-unit-id="{{ $u->id }}"
                                        title="{{ $u->public ? 'Visible al público — clic para ocultar' : 'Oculto — clic para hacer público' }}"
                                        aria-pressed="{{ $u->public ? 'true' : 'false' }}"></button>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.units.edit', $u->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ink-200 bg-white text-ink-500 hover:text-brand hover:border-brand hover:bg-brand-tint transition-colors" title="{{ __('Editar') }}" aria-label="{{ __('Editar') }}"><i class="pi pi-pencil text-[14px]"></i></a>
                                <form method="POST" action="{{ route('admin.units.delete', $u->id) }}" class="inline js-confirm-delete" data-confirm="{{ __('¿Eliminar la unidad :name? Esta acción no se puede deshacer.', ['name' => $u->custom_id ?? $u->name ?? '']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ink-200 bg-white text-ink-500 hover:text-err hover:border-err hover:bg-err-soft transition-colors" title="{{ __('Eliminar') }}" aria-label="{{ __('Eliminar') }}"><i class="pi pi-trash text-[14px]"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="text-center text-[12px] text-ink-500 py-8">{{ array_filter($f) ? __('Ninguna unidad coincide con los filtros.') : __('No hay unidades creadas.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-ink-100">{{ $units->withQueryString()->links('pagination::crm') }}</div>
    </div>
</div>

@include('admin.crm._partials.modal_exportar', ['name' => 'Unidades', 'id' => 'modal-exportar-unidades'])

{{-- ===================== MODAL: PISOS / PLANOS ===================== --}}
@php
    $floorOptionsList = \App\Support\UnitOptions::get('floors');
    $floorPlanImages  = \App\Models\Setting::get('floor_plan_images', []) ?: [];
@endphp
<dialog id="modal-pisos" class="rounded-2xl p-0 w-full max-w-3xl backdrop:bg-black/40">
    <div class="flex flex-col max-h-[88vh]">
        <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="pi pi-building text-brand"></i>
                <h2 class="text-[15px] font-bold text-ink-900">{{ __('Pisos · Plano por piso') }}</h2>
            </div>
            <button type="button" onclick="document.getElementById('modal-pisos').close()" class="text-ink-400 hover:text-ink-700"><i class="pi pi-times"></i></button>
        </div>

        <div class="px-6 py-3 border-b border-ink-100">
            <p class="text-[12px] text-ink-500">{{ __('Sube la imagen del plano de cada piso. Esa imagen se muestra en la vista "Plano" de la home al seleccionar ese piso.') }}</p>
        </div>

        <div id="fp-alert" class="hidden mx-6 mt-3 px-4 py-2 rounded-lg text-[12px]"></div>

        <div id="fp-list" class="p-6 overflow-y-auto flex-1 space-y-3">
            @forelse($floorOptionsList as $floor)
                @php
                    $fval = $floor['value'] ?? '';
                    $flab = $floor['label'] ?? $fval;
                    $img  = $floorPlanImages[$fval] ?? null;
                @endphp
                <div class="fp-row flex items-center gap-4 p-3 rounded-xl border border-ink-100"
                     data-floor="{{ $fval }}" data-file="{{ $img ?? '' }}">
                    <div class="fp-preview w-24 h-16 rounded-lg bg-ink-50 border border-ink-100 overflow-hidden flex items-center justify-center shrink-0">
                        @if($img)
                            <img src="{{ $img }}" alt="{{ $flab }}" class="w-full h-full object-cover">
                        @else
                            <i class="pi pi-image text-ink-300 text-[20px]"></i>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-[13px] font-semibold text-ink-900">{{ $flab }}</div>
                        <div class="fp-status text-[11px] mb-1 {{ $img ? 'text-ok-dark' : 'text-ink-400' }}">{{ $img ? __('Plano cargado') : __('Sin plano') }}</div>
                        <input type="file" accept="image/*" onchange="fpPick(this)"
                               class="block w-full text-[12px] text-ink-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[12px] file:font-semibold file:bg-brand-tint file:text-brand hover:file:bg-brand/10 file:cursor-pointer">
                    </div>
                    <button type="button" onclick="fpRemove(this)"
                            class="fp-remove inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ink-200 bg-white text-ink-500 hover:text-err hover:border-err hover:bg-err-soft transition-colors shrink-0 {{ $img ? '' : 'hidden' }}"
                            title="{{ __('Quitar plano') }}"><i class="pi pi-trash text-[14px]"></i></button>
                </div>
            @empty
                <p class="text-[12px] text-ink-500 text-center py-6">{{ __('No hay pisos configurados. Agregalos en "Configuraciones · Plantas / Pisos".') }}</p>
            @endforelse
        </div>

        <div class="px-6 py-4 border-t border-ink-100 flex items-center justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-pisos').close()" class="crm-btn crm-btn-ghost">{{ __('Cancelar') }}</button>
            <button type="button" id="fp-save" onclick="fpSave()" class="crm-btn crm-btn-primary"><i class="pi pi-check"></i> {{ __('Guardar planos') }}</button>
        </div>
    </div>
</dialog>

<script>
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]')?.content;
    const UPLOAD_URL = @json(route('admin.units.floor-plans.upload'));
    const SAVE_URL   = @json(route('admin.units.floor-plans'));

    function fpAlert(msg, type) {
        const el = document.getElementById('fp-alert');
        if (!el) return;
        el.textContent = msg;
        el.className = 'mx-6 mt-3 px-4 py-2 rounded-lg text-[12px] ' +
            (type === 'err' ? 'bg-err-soft text-err' : 'bg-ok-soft text-ok-dark');
        el.classList.remove('hidden');
        if (type !== 'err') setTimeout(() => el.classList.add('hidden'), 2600);
    }

    function fpSetStatus(row, text, cls) {
        const s = row.querySelector('.fp-status');
        if (s) { s.textContent = text; s.className = 'fp-status text-[11px] mb-1 ' + cls; }
    }

    window.fpPick = function (input) {
        const row = input.closest('.fp-row');
        const f = input.files && input.files[0];
        if (!f) return;
        if (!/^image\//.test(f.type)) { fpAlert('El archivo debe ser una imagen.', 'err'); input.value = ''; return; }
        if (f.size > 20 * 1024 * 1024) { fpAlert('La imagen supera los 20 MB.', 'err'); input.value = ''; return; }
        fpUpload(row, f);
    };

    // Sube la imagen en trozos de 512 KB (por debajo del límite de nginx) y
    // muestra el progreso en %.
    async function fpUpload(row, file) {
        const saveBtn = document.getElementById('fp-save');
        const chunkSize = 512 * 1024;
        const total = Math.ceil(file.size / chunkSize) || 1;
        const uploadId = Date.now().toString(36) + Math.random().toString(36).slice(2, 8);

        row.dataset.uploading = '1';
        saveBtn.disabled = true;
        fpSetStatus(row, 'Subiendo… 0%', 'text-ink-500');

        try {
            for (let i = 0; i < total; i++) {
                const chunk = file.slice(i * chunkSize, (i + 1) * chunkSize);
                const fd = new FormData();
                fd.append('chunk', chunk);
                fd.append('upload_id', uploadId);
                fd.append('index', i);
                fd.append('total', total);
                fd.append('name', file.name);
                fd.append('_token', csrf);

                const res = await fetch(UPLOAD_URL, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                    credentials: 'same-origin',
                });
                if (res.status === 413) throw new Error('El servidor rechazó el envío por tamaño (sube client_max_body_size en nginx).');
                const d = await res.json().catch(() => ({}));
                if (!res.ok || d.success === false) throw new Error(d.message || 'No se pudo subir la imagen.');

                fpSetStatus(row, 'Subiendo… ' + Math.round(((i + 1) / total) * 100) + '%', 'text-ink-500');

                if (d.done) {
                    row.dataset.file = d.path || '';
                    const prev = row.querySelector('.fp-preview');
                    if (prev) prev.innerHTML = '<img src="' + d.path + '" class="w-full h-full object-cover" alt="">';
                    row.querySelector('.fp-remove')?.classList.remove('hidden');
                    fpSetStatus(row, 'Plano cargado', 'text-ok-dark');
                }
            }
        } catch (e) {
            fpSetStatus(row, e.message || 'Error al subir.', 'text-err');
        } finally {
            row.dataset.uploading = '';
            saveBtn.disabled = false;
        }
    }

    window.fpRemove = function (btn) {
        const row = btn.closest('.fp-row');
        row.dataset.file = '';
        const prev = row.querySelector('.fp-preview');
        if (prev) prev.innerHTML = '<i class="pi pi-image text-ink-300 text-[20px]"></i>';
        const inp = row.querySelector('input[type=file]');
        if (inp) inp.value = '';
        btn.classList.add('hidden');
        fpSetStatus(row, 'Sin plano', 'text-ink-400');
    };

    window.fpSave = function () {
        const rows = Array.from(document.querySelectorAll('#fp-list .fp-row'));
        if (rows.some(r => r.dataset.uploading === '1')) {
            fpAlert('Espera a que termine la subida de la imagen.', 'err');
            return;
        }

        const fd = new FormData();
        rows.forEach(r => {
            const floor = r.dataset.floor;
            const file  = r.dataset.file || '';
            if (floor && file) fd.append('plans[' + floor + ']', file);
        });
        fd.append('_token', csrf);

        const btn = document.getElementById('fp-save');
        btn.disabled = true;

        fetch(SAVE_URL, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
            credentials: 'same-origin',
        })
        .then(r => r.json().catch(() => ({})))
        .then(d => {
            btn.disabled = false;
            if (d.success === false) { fpAlert(d.message || 'No se pudieron guardar los planos.', 'err'); return; }
            fpAlert(d.message || 'Planos guardados.', 'ok');
        })
        .catch(() => { btn.disabled = false; fpAlert('Error de red al guardar.', 'err'); });
    };
})();
</script>

{{-- Formulario oculto para el borrado en lote de unidades --}}
<form id="units-bulk-delete-form" method="POST" action="{{ route('admin.units.bulk-delete') }}" class="hidden">
    @csrf
</form>

{{-- ===================== MODAL: CONFIGURACIÓN DE OPCIONES ===================== --}}
@php
    $cfgSections = [
        'types'     => ['label' => 'Tipos de unidad', 'icon' => 'pi-th-large',  'hint' => 'Aparecen en el selector "Tipo" del formulario.'],
        'floors'    => ['label' => 'Plantas / Pisos',  'icon' => 'pi-building',  'hint' => 'Selector "Planta" del formulario y filtro de la home.'],
        'outlooks'  => ['label' => 'Vistas',           'icon' => 'pi-eye',       'hint' => 'Selector "Vista" del formulario y filtro de la home.'],
        'amenities' => ['label' => 'Amenidades',       'icon' => 'pi-star',      'hint' => 'Tarjetas de amenidades del formulario y front.'],
    ];
    $amenityIcons = \App\Support\UnitOptions::amenityIcons();
@endphp
<dialog id="modal-config-unidades" class="rounded-2xl p-0 w-full max-w-3xl backdrop:bg-black/40">
    <form method="POST" action="{{ route('admin.units.options') }}" class="flex flex-col max-h-[88vh]">
        @csrf
        <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="pi pi-cog text-brand"></i>
                <h2 class="text-[15px] font-bold text-ink-900">{{ __('Configuración de opciones') }}</h2>
            </div>
            <button type="button" onclick="document.getElementById('modal-config-unidades').close()" class="text-ink-400 hover:text-ink-700"><i class="pi pi-times"></i></button>
        </div>

        <div class="px-6 pt-3 border-b border-ink-100 flex items-center gap-1 overflow-x-auto">
            @foreach($cfgSections as $cat => $meta)
                <button type="button" data-cfg-tab="{{ $cat }}" class="cfg-tab px-3 py-2 text-[12px] font-semibold whitespace-nowrap border-b-2 {{ $loop->first ? 'border-brand text-brand' : 'border-transparent text-ink-500' }}">
                    <i class="pi {{ $meta['icon'] }} text-[11px]"></i> {{ $meta['label'] }}
                </button>
            @endforeach
        </div>

        <div class="p-6 overflow-y-auto flex-1 h-[55vh]">
            @foreach($cfgSections as $cat => $meta)
                <section data-cfg-section="{{ $cat }}" class="{{ $loop->first ? '' : 'hidden' }}">
                    <p class="text-[12px] text-ink-500 mb-3">{{ $meta['hint'] }}</p>
                    <div data-cfg-rows="{{ $cat }}" class="space-y-2"></div>
                    <button type="button" data-cfg-add="{{ $cat }}" class="crm-btn crm-btn-ghost mt-3 text-[12px]"><i class="pi pi-plus"></i> {{ __('Agregar') }}</button>
                </section>
            @endforeach
        </div>

        <div class="px-6 py-4 border-t border-ink-100 flex items-center justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-config-unidades').close()" class="crm-btn crm-btn-ghost">{{ __('Cancelar') }}</button>
            <button type="submit" class="crm-btn crm-btn-primary"><i class="pi pi-check"></i> {{ __('Guardar cambios') }}</button>
        </div>
    </form>
</dialog>

{{-- ===================== MODAL: DESCUENTOS MASIVOS ===================== --}}
@php
    $discountStatuses = [
        'AVAILABLE' => 'Disponibles',
        'RESERVED'  => 'Reservadas',
        'SOLD'      => 'Vendidas',
        'PENDING'   => 'Pendientes',
        'HELD'      => 'En espera',
    ];
    $discountTypes = \App\Models\Unit::query()
        ->whereNotNull('type')->where('type', '!=', '')
        ->distinct()->orderBy('type')->pluck('type');
@endphp
<dialog id="modal-descuentos" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-black/40">
    <form method="POST" action="{{ route('admin.units.bulk-discount') }}" id="form-descuentos" class="flex flex-col max-h-[88vh]">
        @csrf
        <div class="px-6 py-4 border-b border-ink-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="pi pi-tag text-brand"></i>
                <h2 class="text-[15px] font-bold text-ink-900">{{ __('Aplicar descuento') }}</h2>
            </div>
            <button type="button" onclick="document.getElementById('modal-descuentos').close()" class="text-ink-400 hover:text-ink-700"><i class="pi pi-times"></i></button>
        </div>

        <div class="px-6 py-5 space-y-5 overflow-y-auto">
            {{-- Alcance --}}
            <div>
                <label class="text-[12px] font-semibold text-ink-700 block mb-2">{{ __('Aplicar a') }}</label>
                <div class="space-y-2">
                    <label class="flex items-center gap-2 text-[13px] text-ink-700 cursor-pointer">
                        <input type="radio" name="scope" value="all" class="accent-brand dd-scope" checked>
                        {{ __('Todas las propiedades') }}
                    </label>
                    <label class="flex items-center gap-2 text-[13px] text-ink-700 cursor-pointer">
                        <input type="radio" name="scope" value="group" class="accent-brand dd-scope">
                        {{ __('Un grupo de propiedades') }}
                    </label>
                    <label class="flex items-center gap-2 text-[13px] text-ink-700 cursor-pointer">
                        <input type="radio" name="scope" value="selected" class="accent-brand dd-scope">
                        {{ __('Solo las seleccionadas') }} (<span id="dd-selected-count">0</span>)
                    </label>
                </div>
            </div>

            {{-- Selector de grupo --}}
            <div id="dd-group-box" class="hidden grid grid-cols-2 gap-3 p-3 rounded-lg bg-ink-50 border border-ink-100">
                <div>
                    <label class="text-[11px] font-semibold text-ink-600 block mb-1">{{ __('Agrupar por') }}</label>
                    <select name="group_by" id="dd-group-by" class="crm-input pl-3 w-full">
                        <option value="status">{{ __('Estado') }}</option>
                        <option value="type">{{ __('Tipo') }}</option>
                    </select>
                </div>
                <div>
                    <label class="text-[11px] font-semibold text-ink-600 block mb-1">{{ __('Valor') }}</label>
                    <select name="group_value" id="dd-group-value" class="crm-input pl-3 w-full">
                        <optgroup label="{{ __('Estado') }}" data-group="status">
                            @foreach($discountStatuses as $val => $lbl)
                                <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="{{ __('Tipo') }}" data-group="type" hidden>
                            @forelse($discountTypes as $t)
                                <option value="{{ $t }}">{{ $t }}</option>
                            @empty
                                <option value="" disabled>{{ __('Sin tipos definidos') }}</option>
                            @endforelse
                        </optgroup>
                    </select>
                </div>
            </div>

            {{-- Modo + valor --}}
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[12px] font-semibold text-ink-700 block mb-1">{{ __('Tipo de descuento') }}</label>
                    <select name="mode" id="dd-mode" class="crm-input pl-3 w-full">
                        <option value="amount">{{ __('Monto fijo (USD)') }}</option>
                        <option value="percent">{{ __('Porcentaje del precio') }}</option>
                    </select>
                </div>
                <div>
                    <label class="text-[12px] font-semibold text-ink-700 block mb-1">{{ __('Valor') }}</label>
                    <div class="relative">
                        <span id="dd-prefix" class="absolute top-1/2 -translate-y-1/2 left-3 text-ink-400 text-[13px]">$</span>
                        <input type="text" inputmode="decimal" name="value" id="dd-value" class="crm-input pl-7 w-full" placeholder="0.00">
                    </div>
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] text-ink-700 cursor-pointer">
                <input type="checkbox" name="clear" value="1" id="dd-clear" class="w-4 h-4 accent-brand">
                {{ __('Quitar el descuento (poner en $0)') }}
            </label>

            <p class="text-[11px] text-ink-400 leading-relaxed">
                {{ __('El descuento se muestra en las tarjetas de propiedad como un monto en dólares. En modo porcentaje se calcula sobre el precio de cada unidad.') }}
            </p>
        </div>

        <div class="px-6 py-4 border-t border-ink-100 flex items-center justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-descuentos').close()" class="crm-btn crm-btn-ghost">{{ __('Cancelar') }}</button>
            <button type="submit" class="crm-btn crm-btn-primary"><i class="pi pi-check"></i> {{ __('Aplicar descuento') }}</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
// Filtros por columna: los desplegables se aplican al elegir; los campos, al
// salir de ellos o con Enter (son del formulario oculto #units-f).
document.querySelectorAll('.units-filtros select').forEach(el => el.addEventListener('change', () => document.getElementById('units-f').submit()));
document.querySelectorAll('.units-filtros input').forEach(el => {
    el.addEventListener('change', () => document.getElementById('units-f').submit());
    el.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); document.getElementById('units-f').submit(); } });
});
</script>
{{-- Borrado de unidades: confirmación individual + acción en lote --}}
<script>
(function () {
    document.querySelectorAll('form.js-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm(form.dataset.confirm || '¿Eliminar este registro?')) e.preventDefault();
        });
    });

    const selectAll = document.getElementById('units-select-all');
    const countEl   = document.getElementById('units-selected-count');
    const bulkBtn   = document.getElementById('units-bulk-delete');
    const bulkForm  = document.getElementById('units-bulk-delete-form');
    const rowBoxes  = () => Array.from(document.querySelectorAll('.unit-select'));

    function selectedIds() { return rowBoxes().filter(c => c.checked).map(c => c.value); }
    function refresh() {
        const n = selectedIds().length;
        if (countEl) countEl.textContent = n;
        if (bulkBtn) bulkBtn.disabled = n === 0;
    }

    selectAll?.addEventListener('change', refresh);
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('unit-select')) refresh();
    });

    bulkBtn?.addEventListener('click', function () {
        const ids = selectedIds();
        if (ids.length === 0) return;
        if (!confirm(@json(__('¿Eliminar :count unidad(es) seleccionada(s)? Esta acción no se puede deshacer.')).replace(':count', ids.length))) return;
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

{{-- Descuentos masivos: selección de filas + lógica del modal --}}
<script>
(function () {
    const selectAll = document.getElementById('units-select-all');
    const rowBoxes  = () => Array.from(document.querySelectorAll('.unit-select'));
    const countEl   = document.getElementById('dd-selected-count');

    function selectedIds() {
        return rowBoxes().filter(c => c.checked).map(c => c.value);
    }
    function refreshCount() {
        if (countEl) countEl.textContent = selectedIds().length;
    }

    selectAll?.addEventListener('change', function () {
        rowBoxes().forEach(c => { c.checked = selectAll.checked; });
        refreshCount();
    });
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('unit-select')) refreshCount();
    });

    // ----- Modal de descuentos -----
    const form      = document.getElementById('form-descuentos');
    if (!form) return;
    const groupBox  = document.getElementById('dd-group-box');
    const groupBy   = document.getElementById('dd-group-by');
    const groupVal  = document.getElementById('dd-group-value');
    const modeSel   = document.getElementById('dd-mode');
    const prefix    = document.getElementById('dd-prefix');
    const clearBox  = document.getElementById('dd-clear');
    const valueInp  = document.getElementById('dd-value');

    function syncScope() {
        const scope = form.querySelector('input[name=scope]:checked')?.value;
        groupBox.classList.toggle('hidden', scope !== 'group');
    }
    form.querySelectorAll('.dd-scope').forEach(r => r.addEventListener('change', syncScope));

    // Muestra solo las opciones del grupo elegido (estado o tipo).
    function syncGroupOptions() {
        const by = groupBy.value;
        groupVal.querySelectorAll('optgroup').forEach(og => {
            const match = og.dataset.group === by;
            og.hidden = !match;
            og.querySelectorAll('option').forEach(o => { o.hidden = !match; o.disabled = !match && !o.disabled; });
        });
        const firstVisible = groupVal.querySelector('optgroup:not([hidden]) option:not([disabled])');
        if (firstVisible) groupVal.value = firstVisible.value;
    }
    groupBy.addEventListener('change', syncGroupOptions);

    function syncMode() {
        prefix.textContent = modeSel.value === 'percent' ? '%' : '$';
    }
    modeSel.addEventListener('change', syncMode);

    clearBox.addEventListener('change', function () {
        valueInp.disabled = clearBox.checked;
        if (clearBox.checked) valueInp.value = '';
    });

    syncScope(); syncGroupOptions(); syncMode();

    // Al enviar: si el alcance es "seleccionadas", inyecta los IDs marcados.
    form.addEventListener('submit', function (e) {
        const scope = form.querySelector('input[name=scope]:checked')?.value;
        form.querySelectorAll('input[name="unit_ids[]"]').forEach(n => n.remove());
        if (scope === 'selected') {
            const ids = selectedIds();
            if (ids.length === 0) {
                e.preventDefault();
                alert('{{ __("Selecciona al menos una propiedad en la tabla.") }}');
                return;
            }
            ids.forEach(id => {
                const h = document.createElement('input');
                h.type = 'hidden'; h.name = 'unit_ids[]'; h.value = id;
                form.appendChild(h);
            });
        }
    });
})();
</script>

<script>
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]')?.content;
    const urlTpl = "{{ url('admin/units') }}/__ID__/toggle-public";

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.unit-toggle-public');
        if (!btn) return;
        const id = btn.dataset.unitId;
        if (!id) return;

        // Optimistic UI flip
        const wasOn = btn.classList.contains('on');
        btn.classList.toggle('on');
        btn.setAttribute('aria-pressed', String(!wasOn));
        btn.disabled = true;

        fetch(urlTpl.replace('__ID__', id), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => {
            const isOn = !!data.public;
            btn.classList.toggle('on', isOn);
            btn.setAttribute('aria-pressed', String(isOn));
            btn.title = isOn ? 'Visible al público — clic para ocultar' : 'Oculto — clic para hacer público';
        })
        .catch(err => {
            console.error('Toggle public failed', err);
            // Revert
            btn.classList.toggle('on', wasOn);
            btn.setAttribute('aria-pressed', String(wasOn));
            alert('{{ __("No se pudo cambiar la visibilidad. Intentá de nuevo.") }}');
        })
        .finally(() => { btn.disabled = false; });
    });
})();
</script>

{{-- Editor de opciones globales (tipos, plantas, vistas, direcciones, amenidades) --}}
<script>
(function () {
    const data  = @json($unitOptions);
    const icons = @json($amenityIcons);
    const iconKeys = Object.keys(icons);
    const counters = {};

    const esc = s => String(s ?? '').replace(/"/g, '&quot;');

    function iconOptions(selected) {
        return iconKeys.map(k => `<option value="${k}" ${k === selected ? 'selected' : ''}>${k}</option>`).join('');
    }

    function iconPreview(key) {
        return icons[key] || icons['check'] || '';
    }

    function makeRow(cat, row) {
        row = row || {};
        const i = (counters[cat] = (counters[cat] ?? -1) + 1);
        const base = `${cat}[${i}]`;
        const wrap = document.createElement('div');
        wrap.className = 'flex items-center gap-2';

        // El "value" (clave estable) se conserva oculto: para filas existentes se
        // mantiene, y para nuevas el backend genera un slug a partir de la etiqueta.
        if (cat === 'amenities') {
            const sel = row.icon || 'check';
            wrap.innerHTML = `
                <span class="cfg-icon-prev w-8 h-8 flex items-center justify-center text-ink-500 shrink-0">${iconPreview(sel)}</span>
                <input type="text" name="${base}[label]" value="${esc(row.label)}" placeholder="Etiqueta" class="crm-input pl-3 flex-1">
                <input type="hidden" name="${base}[value]" value="${esc(row.value)}">
                <select name="${base}[icon]" class="crm-input pl-3 w-32 cfg-icon-sel">${iconOptions(sel)}</select>
                <button type="button" class="crm-btn crm-btn-ghost px-2 cfg-del" title="Quitar"><i class="pi pi-trash text-err"></i></button>`;
        } else {
            wrap.innerHTML = `
                <input type="text" name="${base}[label]" value="${esc(row.label)}" placeholder="Etiqueta" class="crm-input pl-3 flex-1">
                <input type="hidden" name="${base}[value]" value="${esc(row.value)}">
                <button type="button" class="crm-btn crm-btn-ghost px-2 cfg-del" title="Quitar"><i class="pi pi-trash text-err"></i></button>`;
        }
        return wrap;
    }

    // Render inicial
    Object.keys(data).forEach(cat => {
        const host = document.querySelector(`[data-cfg-rows="${cat}"]`);
        if (!host) return;
        (data[cat] || []).forEach(row => host.appendChild(makeRow(cat, row)));
    });

    // Delegación de eventos dentro del modal
    const modal = document.getElementById('modal-config-unidades');
    modal.addEventListener('click', function (e) {
        const add = e.target.closest('[data-cfg-add]');
        if (add) {
            const cat = add.dataset.cfgAdd;
            document.querySelector(`[data-cfg-rows="${cat}"]`).appendChild(makeRow(cat));
            return;
        }
        const del = e.target.closest('.cfg-del');
        if (del) { del.closest('.flex').remove(); return; }

        const tab = e.target.closest('[data-cfg-tab]');
        if (tab) {
            const cat = tab.dataset.cfgTab;
            modal.querySelectorAll('[data-cfg-tab]').forEach(t => {
                const on = t.dataset.cfgTab === cat;
                t.classList.toggle('border-brand', on);
                t.classList.toggle('text-brand', on);
                t.classList.toggle('border-transparent', !on);
                t.classList.toggle('text-ink-500', !on);
            });
            modal.querySelectorAll('[data-cfg-section]').forEach(s => {
                s.classList.toggle('hidden', s.dataset.cfgSection !== cat);
            });
        }
    });

    // Actualiza el preview del ícono al cambiar el select
    modal.addEventListener('change', function (e) {
        const sel = e.target.closest('.cfg-icon-sel');
        if (!sel) return;
        const prev = sel.closest('.flex').querySelector('.cfg-icon-prev');
        if (prev) prev.innerHTML = iconPreview(sel.value);
    });
})();
</script>
@endpush
@endsection
