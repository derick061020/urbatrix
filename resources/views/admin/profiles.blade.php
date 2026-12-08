@extends('layouts.admin_crm')
@section('title', __('Usuarios — CRM Duna Makai'))
@section('page_title', __('Usuarios'))
@section('page_breadcrumb', __('Equipo · Usuarios del sistema'))
@php $activeRoute = 'profiles'; @endphp

@section('content')
@php
    // ── Filtros de la barra ──────────────────────────────────────────────
    // Van por querystring y se resuelven en SQL: con 4.000+ usuarios y 50 por
    // página, filtrar en el navegador sólo afectaría a la página visible.
    $q    = trim((string) request('q', ''));
    $tab  = request('tab', 'todos');
    $role = request('role', 'user');     // por defecto, clientes

    // «Al día» = tiene una reserva con documentos y ninguno sin aprobar. Es la
    // misma regla que pinta la columna Estado más abajo, puesta en SQL.
    $alDia = fn ($r) => $r->whereHas('documents')
        ->whereDoesntHave('documents', fn ($d) => $d->where('status', '!=', 'approved'));

    $clientsQuery = \App\Models\User::query()
        ->when($role !== 'all', fn ($w) => $w->where('role', $role))
        ->when($q !== '', function ($w) use ($q) {
            $w->where(function ($or) use ($q) {
                foreach (['name', 'email', 'phone', 'document_number', 'crm_id'] as $col) {
                    $or->orWhere($col, 'like', '%' . $q . '%');
                }
                // Ahora que se muestran en la tabla, se puede buscar por ellos.
                $or->orWhereHas('reservations', function ($r) use ($q) {
                    $r->where('broker_name', 'like', '%' . $q . '%')
                      ->orWhere('agency', 'like', '%' . $q . '%');
                });
            });
        })
        ->when($tab === 'con-unidad', fn ($w) => $w->whereHas('reservations'))
        ->when($tab === 'al-dia', fn ($w) => $w->whereHas('reservations', $alDia))
        ->when($tab === 'en-gestion', fn ($w) => $w
            ->whereHas('reservations')
            ->whereDoesntHave('reservations', $alDia));

    $users = (clone $clientsQuery)->orderBy('created_at', 'desc')->paginate(50);
    $userIds = $users->getCollection()->pluck('id');
    $reservationsByUser = \App\Models\Reservation::with(['unit','documents'])
        ->whereIn('user_id', $userIds)
        ->orderBy('created_at', 'desc')
        ->get()
        ->groupBy('user_id');

    // Las cifras de cabecera describen el padrón completo, no el filtro activo.
    $allClients = \App\Models\User::where('role', 'user');
    $totalUsers = (clone $allClients)->count();
    $conUnidad  = \App\Models\Reservation::whereNotNull('user_id')
        ->whereIn('user_id', (clone $allClients)->select('id'))
        ->distinct('user_id')->count('user_id');
    $sinUnidad  = $totalUsers - $conUnidad;
    $admins     = \App\Models\User::where('role', 'admin')->count();

    // Client users with pending KYC verification (uploaded docs during register)
    $pendingKyc = collect();
    if (\Schema::hasColumn('users', 'verification_status')) {
        $pendingKyc = \App\Models\User::where('role', 'user')
            ->where('verification_status', 'pending')
            ->whereNotNull('kyc_id_document')
            ->orderBy('created_at', 'desc')
            ->get();
    }
@endphp
<div class="p-4 sm:p-6 lg:p-8 space-y-4">

    @if(session('success'))<div class="px-4 py-2 rounded-lg bg-ok-soft text-ok-dark text-[12px]">{{ session('success') }}</div>@endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="text-[14px] font-semibold text-ink-700">{{ $totalUsers }} usuarios registrados · {{ $conUnidad }} con unidad</div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('modal-exportar-usuarios').showModal()" class="crm-btn crm-btn-ghost"><i class="pi pi-upload"></i> {{ __('Exportar') }}</button>
            <button type="button" onclick="document.getElementById('modal-nueva-reserva').showModal()" class="crm-btn crm-btn-primary"><i class="pi pi-plus"></i> {{ __('Registrar cliente') }}</button>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php $kpis = [
            ['Total registrados', $totalUsers, '#5c7c68'],
            ['Con unidad',        $conUnidad,  '#1fc16b'],
            ['Sin unidad',        $sinUnidad,  '#fa7319'],
            ['Administradores',   $admins,     '#335cff'],
        ]; @endphp
        @foreach($kpis as $k)
            <div class="crm-card p-4 border-t-[3px]" style="border-top-color:{{ $k[2] }}">
                <div class="text-[10px] uppercase tracking-wide font-semibold text-ink-400">{{ $k[0] }}</div>
                <div class="text-[26px] font-bold text-ink-900 leading-tight mt-1">{{ $k[1] }}</div>
            </div>
        @endforeach
    </div>

    {{-- ====== KYC pendiente (verificación de registro) ====== --}}
    @if($pendingKyc->isNotEmpty())
        <div class="crm-card overflow-hidden">
            <div class="px-5 py-3 flex items-center gap-3 bg-warn-soft/50 border-b border-warn/20">
                <i class="pi pi-exclamation-circle text-warn"></i>
                <div class="text-[14px] font-bold text-ink-950 flex-1">{{ __('Verificación de identidad pendiente') }}</div>
                <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-err text-white text-[10px] font-bold">{{ $pendingKyc->count() }}</span>
            </div>
            <div class="divide-y divide-ink-100">
                @foreach($pendingKyc as $u)
                    @php
                        $init = strtoupper(substr($u->first_name ?? $u->name ?? 'U', 0, 1) . substr($u->last_name ?? '', 0, 1));
                        $docUrl = $u->kyc_id_document ? \Storage::disk('public')->url($u->kyc_id_document) : null;
                    @endphp
                    <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-[12px] font-bold shrink-0" style="background:#fce4cb;color:#b66922">{{ $init }}</div>
                            <div class="min-w-0">
                                <div class="text-[14px] font-bold text-ink-950 truncate">{{ $u->name }}</div>
                                <div class="text-[11px] text-ink-500 truncate">{{ $u->email }} · Registrado {{ $u->created_at?->diffForHumans() }}</div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-info-soft text-info text-[10px] font-semibold uppercase tracking-wider shrink-0">{{ $u->role }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($docUrl)
                                <a href="{{ $docUrl }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-white border border-ink-200 text-[11px] font-semibold text-ink-700 hover:bg-ink-50"><i class="pi pi-eye text-[10px]"></i> {{ __('Ver doc') }}</a>
                            @endif
                            <form method="POST" action="{{ route('admin.users.verify-kyc', $u->id) }}" class="m-0">
                                @csrf
                                <button type="submit" name="decision" value="approved" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-ok-soft text-ok-dark text-[11px] font-semibold hover:bg-ok/20"><i class="pi pi-check text-[10px]"></i> {{ __('Aprobar') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.verify-kyc', $u->id) }}" class="m-0">
                                @csrf
                                <button type="submit" name="decision" value="rejected" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-err-soft text-err text-[11px] font-semibold hover:bg-err/20"><i class="pi pi-times text-[10px]"></i> {{ __('Rechazar') }}</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="crm-card">
        <div class="p-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-3">
            <div class="flex items-center gap-1 overflow-x-auto -mx-1 px-1">
                @foreach ([
                    'todos'      => __('Todos'),
                    'con-unidad' => __('Con unidad'),
                    'en-gestion' => __('En gestión'),
                    'al-dia'     => __('Al día'),
                ] as $slug => $label)
                    <a href="{{ request()->fullUrlWithQuery(['tab' => $slug, 'page' => null]) }}"
                       class="crm-tab {{ $tab === $slug ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
            {{-- GET: el filtro queda en la URL, así se puede compartir y la
                 paginación lo arrastra con withQueryString(). --}}
            <form method="GET" class="flex flex-wrap items-center gap-2 sm:ml-auto w-full sm:w-auto">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative w-full sm:w-64">
                    <i class="pi pi-search absolute top-1/2 -translate-y-1/2 left-3 text-ink-400"></i>
                    <input type="search" name="q" value="{{ $q }}"
                           placeholder="{{ __('Nombre, correo, teléfono…') }}" class="crm-input pr-3">
                </div>
                <select name="role" onchange="this.form.submit()" class="crm-input pl-3 w-full sm:w-40">
                    @foreach ([
                        'user'   => __('Clientes'),
                        'admin'  => __('Administradores'),
                        'broker' => __('Brokers'),
                        'viewer' => __('Solo lectura'),
                        'all'    => __('Todos los roles'),
                    ] as $val => $label)
                        <option value="{{ $val }}" {{ $role === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="crm-btn crm-btn-ghost"><i class="pi pi-search"></i> {{ __('Buscar') }}</button>
                @if($q !== '' || $tab !== 'todos' || $role !== 'user')
                    <a href="{{ route('admin.profiles') }}" class="crm-btn crm-btn-ghost" title="{{ __('Limpiar filtros') }}"><i class="pi pi-times"></i></a>
                @endif
            </form>
        </div>
        @if($q !== '' || $tab !== 'todos' || $role !== 'user')
            <div class="px-4 pb-1 text-[12px] text-ink-500">
                {{ trans_choice('{0}Ningún usuario coincide|{1}1 usuario|[2,*]:count usuarios', $users->total(), ['count' => $users->total()]) }}
                @if($q !== '') · «{{ $q }}» @endif
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full crm-table">
                <thead class="bg-ink-50">
                    <tr>
                        <th class="w-6"><input type="checkbox" class="w-4 h-4 accent-brand"></th>
                        <th>{{ __('Usuario') }}</th>
                        <th>{{ __('Rol') }}</th>
                        <th>{{ __('Broker') }}</th>
                        <th>{{ __('Agencia') }}</th>
                        <th>{{ __('Unidad') }}</th>
                        <th>{{ __('Progreso de compra') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th>{{ __('Registrado') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @php $avBg = ['#7cb8e7','#f3b04f','#a5b0c5','#d6a3c6','#d56a6a','#cdd6df','#a6c5b3','#5c7c68']; @endphp
                    @forelse($users as $u)
                        @php
                            $fullName = trim(($u->first_name ?? '').' '.($u->last_name ?? '')) ?: ($u->name ?? '—');
                            $initSrc  = $u->first_name ? ($u->first_name.' '.$u->last_name) : $u->name;
                            $parts    = preg_split('/\s+/', trim($initSrc ?? 'U'));
                            $init     = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));
                            $userReservations = $reservationsByUser->get($u->id, collect());
                            $r = $userReservations->first();
                            $docs = $r ? $r->documents : collect();
                            $totalDocs = $docs->count();
                            $approved  = $docs->where('status', 'approved')->count();
                            $pct       = $totalDocs > 0 ? round(($approved / $totalDocs) * 100) : 0;
                            $verif     = $u->verification_status ?? 'approved';
                            if ($verif === 'pending') {
                                $estado = ['Verificación pendiente', 'warn'];
                            } elseif ($verif === 'rejected') {
                                $estado = ['Rechazado', 'err'];
                            } elseif (! $r) {
                                $estado = ['Sin unidad', 'info'];
                            } elseif ($totalDocs === 0) {
                                $estado = ['KYC pendiente', 'warn'];
                            } elseif ($pct === 100) {
                                $estado = ['Al día', 'ok'];
                            } else {
                                $estado = ['En revisión', 'info'];
                            }
                            $bg = $avBg[$u->id % count($avBg)];
                            $rolePill = match($u->role) {
                                'admin'   => ['Admin', 'err'],
                                'viewer'  => [__('Solo lectura'), 'info'],
                                default   => ['Usuario', 'ok'],
                            };
                        @endphp
                        <tr>
                            <td><input type="checkbox" class="w-4 h-4 accent-brand"></td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="crm-avatar crm-avatar-sm" style="background:{{ $bg }}">{{ $init ?: 'U' }}</div>
                                    <div>
                                        <div class="text-[13px] font-semibold text-ink-900">{{ $fullName }}</div>
                                        <div class="text-[11px] text-ink-500">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="crm-pill bg-{{ $rolePill[1] }}-soft text-{{ $rolePill[1] }}">{{ $rolePill[0] }}</span></td>
                            {{-- Broker y agencia: los de la reserva y, sin ella, los
                                 de la ficha de Bitrix (clients:fix-crm-fields). --}}
                            @php $uBroker = $r?->broker_name ?: $u->broker; $uAgency = $r?->agency ?: $u->agency; @endphp
                            <td>
                                @if($uBroker)
                                    <div class="text-[13px] text-ink-800">{{ $uBroker }}</div>
                                @else
                                    <span class="text-[12px] text-ink-400">—</span>
                                @endif
                            </td>
                            <td>
                                @if($uAgency)
                                    <span class="crm-pill bg-ink-100 text-ink-600">{{ $uAgency }}</span>
                                @else
                                    <span class="text-[12px] text-ink-400">—</span>
                                @endif
                            </td>
                            <td>
                                @if($r)
                                    <div class="text-[13px] font-semibold text-ink-900">{{ $r->unit->name ?? $r->unit->custom_id ?? '—' }}</div>
                                    <div class="text-[11px] text-ink-500">{{ $userReservations->count() > 1 ? '+'.($userReservations->count()-1).' más' : 'Makai Residences' }}</div>
                                @else
                                    <span class="text-[12px] text-ink-400">—</span>
                                @endif
                            </td>
                            <td>
                                @if($r)
                                    <div class="flex items-center gap-2 min-w-[160px]">
                                        <div class="crm-progress flex-1"><span class="bg-brand" style="width:{{ $pct }}%"></span></div>
                                        <span class="text-[11px] font-semibold text-ink-700 w-9 text-right">{{ $pct }}%</span>
                                    </div>
                                @else
                                    <span class="text-[12px] text-ink-400">—</span>
                                @endif
                            </td>
                            <td><span class="crm-pill bg-{{ $estado[1] }}-soft text-{{ $estado[1] }}">{{ $estado[0] }}</span></td>
                            <td class="text-[12px] text-ink-500">{{ $u->created_at?->diffForHumans() }}</td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3">
                                    <button type="button"
                                            onclick="openUserDetail({{ $u->id }})"
                                            class="inline-flex items-center gap-1 text-[12px] text-ink-600 font-semibold hover:text-brand">
                                        <i class="pi pi-user text-[11px]"></i> Ver perfil
                                    </button>
                                    <button type="button"
                                            onclick="openEditUser(this)"
                                            data-id="{{ $u->id }}"
                                            data-first="{{ $u->first_name }}"
                                            data-last="{{ $u->last_name }}"
                                            data-name="{{ $u->name }}"
                                            data-email="{{ $u->email }}"
                                            data-extra="{{ json_encode($u->extraEmails()) }}"
                                            data-reservation="{{ $r?->id }}"
                                            data-broker="{{ $uBroker }}"
                                            data-agency="{{ $uAgency }}"
                                            data-phone="{{ $u->phone }}"
                                            data-country="{{ $u->country }}"
                                            data-role="{{ $u->role }}"
                                            data-plan="{{ $u->can_edit_payment_plan ? '1' : '' }}"
                                            data-project="{{ $u->project_id }}"
                                            class="inline-flex items-center gap-1 text-[12px] text-ink-600 font-semibold hover:text-brand">
                                        <i class="pi pi-pencil text-[11px]"></i> Editar
                                    </button>
                                    @if($r)
                                        <a href="{{ route('admin.crm.expediente.detalle', $r->id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-ink-200 bg-white text-ink-500 hover:text-brand hover:border-brand hover:bg-brand-tint transition-colors" title="{{ __('Ver expediente') }}" aria-label="{{ __('Ver expediente') }}"><i class="pi pi-folder-open text-[14px]"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-[12px] text-ink-500 py-8">{{ __('No hay usuarios.') }} <button type="button" onclick="document.getElementById('modal-nueva-reserva').showModal()" class="text-brand font-semibold hover:underline">{{ __('Crear uno') }}</button></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-ink-100">{{ $users->withQueryString()->links() }}</div>
    </div>
</div>

{{-- ====== Modal: Editar usuario ====== --}}
<dialog id="modal-editar-usuario" class="rounded-2xl p-0 backdrop:bg-black/40 m-auto">
    <form id="form-editar-usuario" method="POST" action="" class="w-[560px] max-w-[95vw] bg-white rounded-2xl overflow-hidden">
        @csrf
        <input type="hidden" name="edited_user_id" id="eu-id">
        <div class="px-6 py-4 border-b border-ink-100 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg border border-ink-200 flex items-center justify-center text-ink-600"><i class="pi pi-user-edit"></i></div>
            <div class="text-[15px] font-bold text-ink-900 flex-1">{{ __('Editar usuario') }}</div>
            <button type="button" onclick="this.closest('dialog').close()" class="text-ink-400 hover:text-ink-700 p-1"><i class="pi pi-times text-[12px]"></i></button>
        </div>
        <div class="p-6 space-y-5 max-h-[70vh] overflow-y-auto">
            @if($errors->any())
                <div class="px-4 py-3 rounded-lg bg-err-soft border border-err/30 text-err text-[12px]">
                    <div class="flex items-center gap-2 mb-1 font-semibold"><i class="pi pi-exclamation-circle"></i> {{ __('Revisa los datos:') }}</div>
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Nombre') }}</label>
                    <input type="text" name="first_name" id="eu-first" class="crm-input pl-3 mt-1" placeholder="{{ __('Nombre') }}">
                </div>
                <div>
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Apellido') }}</label>
                    <input type="text" name="last_name" id="eu-last" class="crm-input pl-3 mt-1" placeholder="{{ __('Apellido') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Nombre para mostrar') }} <span class="text-ink-400 font-normal">(opcional)</span></label>
                    <input type="text" name="name" id="eu-name" class="crm-input pl-3 mt-1" placeholder="{{ __('Nombre completo') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Correo electrónico') }}</label>
                    <input type="email" name="email" id="eu-email" required class="crm-input pl-3 mt-1" placeholder="usuario@correo.com">

                    {{-- Correos adicionales: sólo dato de contacto (el principal es el de acceso). --}}
                    <div id="eu-extra-emails" class="space-y-2 mt-2"></div>
                    <button type="button" onclick="euAddEmail()" class="inline-flex items-center gap-1 text-[12px] font-semibold text-brand hover:underline mt-2">
                        <i class="pi pi-plus text-[10px]"></i> {{ __('Agregar otro correo') }}
                    </button>
                    <p class="text-[11px] text-ink-500 mt-1.5">{{ __('Los correos adicionales se guardan como contacto; las notificaciones se envían al principal.') }}</p>
                </div>
                <div>
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Teléfono') }}</label>
                    <input type="text" name="phone" id="eu-phone" class="crm-input pl-3 mt-1" placeholder="{{ __('Con prefijo internacional, p. ej. +1 809 000 0000') }}">
                </div>
                <div>
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('País') }}</label>
                    <input type="text" name="country" id="eu-country" class="crm-input pl-3 mt-1" placeholder="{{ __('País de residencia') }}">
                </div>
                <div>
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Proyecto de interés') }}</label>
                    <select name="project_id" id="eu-project" class="crm-input pl-3 mt-1">
                        <option value="">{{ __('Sin definir') }}</option>
                        @foreach(\App\Models\Project::orderBy('name')->get(['id','name']) as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[12px] font-semibold text-ink-700">{{ __('Rol') }}</label>
                    <select name="role" id="eu-role" class="crm-input pl-3 mt-1">
                        <option value="user">{{ __('Usuario') }}</option>
                        <option value="broker">{{ __('Broker') }}</option>
                        <option value="admin">{{ __('Admin') }}</option>
                        <option value="viewer">{{ __('Solo lectura') }}</option>
                    </select>
                </div>
            </div>

            {{-- Sólo quien ya lo tiene puede dar el permiso; sirve para admins. --}}
            @if(auth()->user()?->canEditPaymentPlan())
                <label class="flex items-start gap-2 text-[12px] text-ink-700 cursor-pointer">
                    <input type="hidden" name="can_edit_payment_plan" value="0">
                    <input type="checkbox" name="can_edit_payment_plan" id="eu-plan" value="1" class="w-4 h-4 mt-0.5 accent-brand">
                    <span><b>{{ __('Puede modificar planes de pago aceptados') }}</b><span class="block text-ink-500">{{ __('Sólo administradores. Podrá cambiar porcentajes, cuotas y fechas de un plan ya aceptado o firmado.') }}</span></span>
                </label>
            @endif

            {{-- Origen de la operación (vive en la reserva, no en el usuario):
                 si se escribió mal al darlo de alta, se corrige aquí. --}}
            <div id="eu-origen" class="border-t border-ink-100 pt-4">
                <input type="hidden" name="reservation_id" id="eu-reservation">
                <div class="text-[13px] font-semibold text-ink-900 mb-1">{{ __('Broker y agencia') }}</div>
                <div class="text-[11px] text-ink-500 mb-3">{{ __('Quién trajo al cliente. Se guarda en su ficha y en su reserva más reciente.') }}</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[12px] font-semibold text-ink-700">{{ __('Broker') }}</label>
                        <input type="text" name="broker_name" id="eu-broker" list="eu-brokers" maxlength="255" class="crm-input pl-3 mt-1" placeholder="{{ __('Nombre del broker') }}">
                    </div>
                    <div>
                        <label class="text-[12px] font-semibold text-ink-700">{{ __('Agencia') }}</label>
                        <input type="text" name="agency" id="eu-agency" list="eu-agencies" maxlength="255" class="crm-input pl-3 mt-1" placeholder="{{ __('Nombre de la agencia') }}">
                    </div>
                </div>
                <datalist id="eu-brokers">@foreach(\App\Models\Reservation::whereNotNull('broker_name')->distinct()->pluck('broker_name')->merge(\App\Models\User::where('role', 'user')->whereNotNull('broker')->distinct()->pluck('broker'))->filter()->unique()->sort() as $v)<option value="{{ $v }}">@endforeach</datalist>
                <datalist id="eu-agencies">@foreach(\App\Models\Reservation::whereNotNull('agency')->distinct()->pluck('agency')->merge(\App\Models\User::where('role', 'user')->whereNotNull('agency')->distinct()->pluck('agency'))->filter()->unique()->sort() as $v)<option value="{{ $v }}">@endforeach</datalist>
            </div>

            <div class="border-t border-ink-100 pt-4">
                <div class="text-[13px] font-semibold text-ink-900 mb-1">{{ __('Restablecer contraseña') }}</div>
                <div class="text-[11px] text-ink-500 mb-3">{{ __('Déjalo en blanco para no cambiarla.') }}</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[12px] font-semibold text-ink-700">{{ __('Nueva contraseña') }}</label>
                        <input type="password" name="password" autocomplete="new-password" class="crm-input pl-3 mt-1" placeholder="{{ __('Mín. 8 caracteres') }}">
                    </div>
                    <div>
                        <label class="text-[12px] font-semibold text-ink-700">{{ __('Confirmar') }}</label>
                        <input type="password" name="password_confirmation" autocomplete="new-password" class="crm-input pl-3 mt-1" placeholder="{{ __('Repite la contraseña') }}">
                    </div>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-ink-100 flex items-center gap-2 justify-end bg-ink-50">
            <button type="button" onclick="this.closest('dialog').close()" class="crm-btn crm-btn-ghost">{{ __('Cancelar') }}</button>
            <button type="submit" class="crm-btn crm-btn-primary"><i class="pi pi-check"></i> {{ __('Guardar cambios') }}</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    const EU_BASE = "{{ url('admin/users') }}";
    function openEditUserObj(d) {
        const f = document.getElementById('form-editar-usuario');
        f.action = EU_BASE + '/' + d.id;
        document.getElementById('eu-id').value      = d.id || '';
        document.getElementById('eu-first').value   = d.first || '';
        document.getElementById('eu-last').value    = d.last || '';
        document.getElementById('eu-name').value    = d.name || '';
        document.getElementById('eu-email').value   = d.email || '';
        document.getElementById('eu-phone').value   = d.phone || '';
        document.getElementById('eu-country').value = d.country || '';
        document.getElementById('eu-role').value    = d.role || 'user';
        const euPlan = document.getElementById('eu-plan');
        if (euPlan) euPlan.checked = d.plan === '1';
        document.getElementById('eu-project').value = d.project || '';
        euSetExtraEmails(d.extra);
        // Sin reserva no hay dónde guardar broker y agencia.
        document.getElementById('eu-reservation').value = d.reservation || '';
        document.getElementById('eu-broker').value      = d.broker || '';
        document.getElementById('eu-agency').value      = d.agency || '';

        f.querySelector('input[name=password]').value = '';
        f.querySelector('input[name=password_confirmation]').value = '';
        document.getElementById('modal-editar-usuario').showModal();
    }
    function openEditUser(btn) { openEditUserObj(btn.dataset); }

    // ── Correos adicionales (sólo contacto) ──
    function euAddEmail(value) {
        const wrap = document.getElementById('eu-extra-emails');
        const row  = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML =
            '<input type="email" name="extra_emails[]" class="crm-input pl-3 flex-1" placeholder="{{ __('otro@correo.com') }}">' +
            '<button type="button" class="w-9 h-9 shrink-0 rounded-lg border border-ink-200 text-ink-400 hover:text-err hover:border-err transition-colors" title="{{ __('Quitar') }}" aria-label="{{ __('Quitar') }}"><i class="pi pi-trash text-[12px]"></i></button>';
        row.querySelector('button').addEventListener('click', () => row.remove());
        row.querySelector('input').value = typeof value === 'string' ? value : '';
        wrap.appendChild(row);
        if (typeof value !== 'string') row.querySelector('input').focus();
    }

    function euSetExtraEmails(raw) {
        document.getElementById('eu-extra-emails').innerHTML = '';
        let list = [];
        try { list = typeof raw === 'string' ? (JSON.parse(raw) || []) : (raw || []); } catch (e) { list = []; }
        list.forEach(e => euAddEmail(e));
    }

    // ── Modal de detalle de usuario (carga vía fetch) ──
    const UD_BASE = "{{ url('admin/users') }}";
    function closeUserDetail() { document.getElementById('modal-user-detail').close(); }
    function switchUserTab(tab) {
        document.querySelectorAll('#modal-user-detail .udt-tab').forEach(b => {
            const on = b.dataset.tab === tab;
            b.classList.toggle('text-brand', on);
            b.classList.toggle('border-brand', on);
            b.classList.toggle('text-ink-500', !on);
            b.classList.toggle('border-transparent', !on);
        });
        document.querySelectorAll('#modal-user-detail .udt-panel').forEach(p => {
            p.style.display = (p.dataset.panel === tab) ? '' : 'none';
        });
    }
    async function openUserDetail(id, tab = 'info') {
        const modal = document.getElementById('modal-user-detail');
        const body  = document.getElementById('user-detail-body');
        body.innerHTML = '<div class="py-16 text-center text-[13px] text-ink-400"><i class="pi pi-spin pi-spinner mr-2"></i> Cargando…</div>';
        modal.showModal();
        try {
            const res = await fetch(UD_BASE + '/' + id + '/detail', { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            body.innerHTML = data.html;
            if (tab !== 'info') switchUserTab(tab);
        } catch (e) {
            body.innerHTML = '<div class="py-16 text-center text-[13px] text-err">'+@json(__('No se pudo cargar el detalle.'))+'</div>';
        }
    }

    @if($errors->any() && old('edited_user_id'))
    document.addEventListener('DOMContentLoaded', function () {
        const f = document.getElementById('form-editar-usuario');
        f.action = EU_BASE + '/' + @json(old('edited_user_id'));
        document.getElementById('eu-id').value      = @json(old('edited_user_id'));
        document.getElementById('eu-first').value   = @json(old('first_name'));
        document.getElementById('eu-last').value    = @json(old('last_name'));
        document.getElementById('eu-name').value    = @json(old('name'));
        document.getElementById('eu-email').value   = @json(old('email'));
        document.getElementById('eu-phone').value   = @json(old('phone'));
        document.getElementById('eu-country').value = @json(old('country'));
        document.getElementById('eu-role').value    = @json(old('role', 'user'));
        document.getElementById('modal-editar-usuario').showModal();
    });
    @endif
</script>
@endpush

{{-- ====== Modal: Detalle de usuario (Información / Propiedad / Documentos / Actividad) ====== --}}
<dialog id="modal-user-detail" class="rounded-2xl p-0 backdrop:bg-black/50 m-auto w-[820px] max-w-[95vw]">
    <div id="user-detail-body" class="bg-white rounded-2xl overflow-hidden"></div>
</dialog>

@php $units = \App\Models\Unit::orderBy('custom_id')->get(['id','custom_id','name','price']); @endphp
@include('admin.crm._partials.modal_nueva_reserva', ['units' => $units])
@include('admin.crm._partials.modal_exportar', ['name' => 'Usuarios', 'id' => 'modal-exportar-usuarios'])
@endsection
