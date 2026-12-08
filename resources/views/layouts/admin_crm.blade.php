<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('CRM Duna - Makai'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Inter+Tight:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/primeicons/primeicons.css') }}" rel="stylesheet" />
    <link rel="icon" href="{{ asset('images/favicon-urbatrix.png') }}" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        important: '#crm-root',
        theme: {
          extend: {
            fontFamily: {
              sans:    ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
              display: ['"Inter Tight"', 'Inter', 'system-ui', 'sans-serif'],
            },
            colors: {
              brand: { DEFAULT:'#5c7c68', dark:'#4a6354', soft:'#5c7c6833', tint:'#eef2ef' },
              ink: { 950:'#171717', 900:'#222530', 700:'#2b303b', 600:'#525866', 500:'#717784', 400:'#99a0ae', 300:'#cacfd8', 200:'#eaecf0', 100:'#f2f5f8', 50:'#f5f7fa' },
              ok:    { DEFAULT:'#1fc16b', soft:'#e3f7ec', dark:'#1daf61' },
              warn:  { DEFAULT:'#fa7319', soft:'#fff3eb', dark:'#e16614' },
              err:   { DEFAULT:'#fb3748', soft:'#ffebec', dark:'#e93544' },
              info:  { DEFAULT:'#335cff', soft:'#ebf1ff', dark:'#3559e9' },
              page:  '#ededed',
            },
            boxShadow: {
              xs:    '0 1px 2px 0 rgba(10,13,20,0.04)',
              card:  '0 1px 2px 0 rgba(10,13,20,0.06), 0 1px 3px 0 rgba(10,13,20,0.04)',
              panel: '0 2px 8px -2px rgba(10,13,20,0.06), 0 1px 3px 0 rgba(10,13,20,0.05)',
            },
            fontSize: {
              xxs: ['10px', '14px'],
              '11': ['11px', '14px'],
            },
          }
        }
      }
    </script>
    <style>
      html, body { font-family: 'Inter', system-ui, sans-serif; background:#f4f4f4; }
      ::-webkit-scrollbar { width: 8px; height: 8px; }
      ::-webkit-scrollbar-thumb { background: #cacfd8; border-radius: 8px; }
      ::-webkit-scrollbar-track { background: transparent; }
      .pi { font-size: 14px; line-height: 1; }

      .crm-nav-link {
          display: flex; align-items: center; gap: 10px;
          padding: 9px 12px; border-radius: 8px;
          color: #525866; font-size: 13px; font-weight: 500;
          text-decoration: none; transition: background-color .15s, color .15s;
          position: relative;
      }
      .crm-nav-link:hover { background:rgba(255,255,255,.6); color:#222530; }
      .crm-nav-link.active { background:#ffffff; color:#222530; font-weight:600; box-shadow:0 1px 2px rgba(10,13,20,.06); border:1px solid #eaecf0; }
      .crm-nav-link.active::after {
          content:""; position:absolute; right:0px; top:6px; bottom:6px;
          width:3px; border-radius:3px 0 0 3px; background:#5c7c68;
      }
      .crm-nav-link.active .pi { color:#5c7c68; }
      .crm-nav-section {
          font-size: 10px; font-weight: 600; color:#99a0ae;
          letter-spacing: .08em; text-transform: uppercase;
          padding: 16px 12px 6px;
      }
      .badge-count {
          display:inline-flex; align-items:center; justify-content:center;
          min-width:18px; height:18px; padding:0 5px;
          background:#fb3748; color:#fff; font-size:10px; font-weight:600;
          border-radius:999px; margin-left:auto;
      }
      .crm-pill {
          display:inline-flex; align-items:center; gap:4px;
          padding:3px 8px; border-radius:999px;
          font-size:10px; font-weight:600; line-height:1; letter-spacing:.04em;
          text-transform:uppercase; white-space:nowrap;
      }
      .crm-tab {
          padding: 8px 16px; border-radius: 999px; font-size:12px; font-weight:600;
          color:#525866; cursor:pointer;
          white-space:nowrap; flex-shrink:0;
      }
      .crm-tab.active { background:#5c7c68; color:#fff; }
      .crm-tab-line {
          padding: 14px 4px; font-size:14px; font-weight:500; color:#717784;
          border-bottom:2px solid transparent; cursor:pointer;
          white-space:nowrap; flex-shrink:0;
      }
      .crm-tab-line.active { color:#222530; border-color:#5c7c68; font-weight:600; }
      .crm-btn {
          display:inline-flex; align-items:center; gap:6px;
          padding:8px 14px; border-radius:8px; font-size:13px; font-weight:600;
          line-height:1; cursor:pointer; transition: background-color .15s, border-color .15s;
      }
      .crm-btn-primary { background:#5c7c68; color:#fff; border:1px solid #5c7c68; }
      .crm-btn-primary:hover { background:#4a6354; border-color:#4a6354; }
      .crm-btn-ghost { background:#fff; color:#525866; border:1px solid #eaecf0; }
      .crm-btn-ghost:hover { background:#f5f7fa; }
      .crm-card { background:#fff; border:1px solid #eaecf0; border-radius:12px; }
      .crm-table th {
          padding: 12px 16px; font-size: 11px; font-weight: 600;
          color: #717784; text-transform: uppercase; letter-spacing: .04em;
          text-align: left; border-bottom:1px solid #eaecf0; white-space:nowrap;
      }
      .crm-table td {
          padding: 14px 16px; font-size: 13px; color: #2b303b;
          border-bottom: 1px solid #f2f5f8; vertical-align: middle;
      }
      .crm-table tr:last-child td { border-bottom: 0; }
      .crm-table tbody tr:hover td { background:#fafbfc; }
      /* Keep wide tables from cramming on narrow screens: scroll inside their
         overflow-x-auto wrapper instead of squeezing columns. */
      .crm-table { min-width: 720px; }
      .table-scroll { width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
      .table-scroll > table { min-width: 640px; }
      .crm-input {
          height: 36px; padding: 0 14px 0 38px;
          border:1px solid #eaecf0; border-radius:8px;
          font-size: 13px; color:#222530; background:#fff;
          width: 100%; outline:none; transition: border-color .15s, box-shadow .15s;
      }
      .crm-input:focus { border-color:#5c7c68; box-shadow:0 0 0 3px rgba(92,124,104,.18); }
      .crm-avatar {
          width:36px; height:36px; border-radius:999px;
          display:inline-flex; align-items:center; justify-content:center;
          font-weight:600; font-size:13px; color:#fff; flex-shrink:0;
      }
      .crm-avatar-sm { width:28px; height:28px; font-size:11px; }
      .crm-progress {
          height:6px; border-radius:999px; background:#f2f5f8; overflow:hidden;
      }
      .crm-progress > span { display:block; height:100%; border-radius:999px; }
      .dot { width:8px; height:8px; border-radius:999px; display:inline-block; }
      .crm-toggle { width:36px; height:20px; border-radius:999px; background:#cacfd8; position:relative; cursor:pointer; transition:background .15s; }
      .crm-toggle::after { content:""; position:absolute; top:2px; left:2px; width:16px; height:16px; border-radius:999px; background:#fff; transition: left .15s; }
      .crm-toggle.on { background:#1fc16b; }
      .crm-toggle.on::after { left:18px; }

      /* Form checkbox toggle (units form) — pure CSS, :checked driven */
      .ub-toggle { display:flex; align-items:flex-start; gap:12px; cursor:pointer; user-select:none; }
      .ub-toggle__track { position:relative; width:36px; height:20px; border-radius:999px; background:#eaecf0; flex-shrink:0; margin-top:2px; transition:background .15s; }
      .ub-toggle__knob { position:absolute; top:2px; left:2px; width:16px; height:16px; border-radius:999px; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.15); transition:left .15s; }
      .ub-toggle__input:checked ~ .ub-toggle__track { background:#1fc16b; }
      .ub-toggle__input:checked ~ .ub-toggle__track .ub-toggle__knob { left:18px; }

      /* Top icon button (notifications, settings, etc.) */
      .topbar-icon-btn {
          width: 38px; height: 38px;
          background:#fff; border:1px solid #eaecf0; border-radius:10px;
          display:inline-flex; align-items:center; justify-content:center;
          color:#525866; cursor:pointer; transition: background-color .15s, border-color .15s;
          position: relative;
      }
      .topbar-icon-btn:hover { background:#f5f7fa; border-color:#cacfd8; }
      .topbar-icon-btn .pi { font-size: 16px; }
      .topbar-icon-btn .dot-indicator {
          position:absolute; top:7px; right:7px;
          width:8px; height:8px; border-radius:999px;
          background:#fb3748; border:2px solid #fff;
      }

      /* Topbar search */
      .topbar-search {
          height: 38px; padding: 0 14px 0 38px;
          border:1px solid #eaecf0; border-radius:10px;
          font-size: 13px; color:#222530; background:#fff;
          width: 100%; outline:none; transition: border-color .15s, box-shadow .15s;
      }
      .topbar-search:focus { border-color:#5c7c68; box-shadow:0 0 0 3px rgba(92,124,104,.18); }

      /* Search dropdown */
      .search-dropdown {
          position:absolute; top: calc(100% + 8px); left:0; right:0;
          background:#fff; border:1px solid #ebebeb; border-radius:12px;
          box-shadow: 0 20px 40px -10px rgba(0,0,0,.15);
          max-height: 420px; overflow-y:auto;
          z-index: 60; display:none;
      }
      .search-dropdown.open { display:block; }
      .search-dropdown__group + .search-dropdown__group { border-top:1px solid #f2f5f8; }
      .search-dropdown__title {
          padding: 10px 14px 4px; font-size:10px; font-weight:600;
          text-transform:uppercase; letter-spacing:.08em; color:#a3a3a3;
      }
      .search-dropdown__item {
          display:flex; align-items:center; gap:10px;
          padding: 9px 14px; cursor:pointer; transition: background-color .12s;
          text-decoration:none; color:#171717;
      }
      .search-dropdown__item:hover,
      .search-dropdown__item.is-active { background:#f5f7f6; }
      .search-dropdown__icon {
          width:30px; height:30px; border-radius:8px; background:#f2f5f8;
          display:flex; align-items:center; justify-content:center;
          color:#5c5c5c; font-size:13px; flex-shrink:0;
      }
      .search-dropdown__label {
          font-size:13px; font-weight:500; color:#171717; line-height:1.2;
          white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
      }
      .search-dropdown__sub {
          font-size:11px; color:#717784; line-height:1.2; margin-top:2px;
          white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
      }
      .search-dropdown__empty {
          padding: 22px 14px; text-align:center; font-size:12px; color:#a3a3a3;
      }
      .search-dropdown__spinner {
          padding: 22px 14px; text-align:center; font-size:12px; color:#a3a3a3;
      }
      .search-dropdown mark { background:#fff5cf; color:#171717; padding:0 1px; border-radius:2px; }

      /* Hide scrollbar in sidebar nav (scroll still works) */
      #crm-sidebar nav { scrollbar-width: none; -ms-overflow-style: none; }
      #crm-sidebar nav::-webkit-scrollbar { width: 0; height: 0; display: none; }

      /* ============ RESPONSIVE ============ */
      #sidebar-backdrop { display:none; }

      @media (max-width: 1023px) {
          /* Sidebar collapses out of layout on mobile/tablet */
          #crm-sidebar {
              display: none !important;
          }
          #crm-sidebar.open {
              display: flex !important;
              position: fixed !important;
              top: 12px; left: 12px; bottom: 12px;
              z-index: 50;
              width: 240px !important;
              height: auto !important;
              max-height: calc(100vh - 24px);
              padding: 12px;
              background: #fdfdfd;
              border-radius: 14px;
              box-shadow: 0 20px 40px -10px rgba(0,0,0,.25);
              overflow-y: auto;
              animation: slideInLeft .25s cubic-bezier(.4,0,.2,1);
          }
          #sidebar-backdrop {
              display:none; position:fixed; inset:0; background:rgba(0,0,0,.35); z-index:40;
          }
          #sidebar-backdrop.open { display:block; }
      }
      @keyframes slideInLeft {
          from { transform: translateX(-20px); opacity: 0; }
          to   { transform: translateX(0); opacity: 1; }
      }
      @media (min-width: 1024px) {
          #mobile-toggle { display: none !important; }
      }
      /* La fecha se va antes que nada: el titulo manda (Kary, 21 oct). Mismo
         corte que la cabecera publica. */
      @media (max-width: 1100px) {
          .topbar-date { display: none !important; }
      }
      @media (max-width: 767px) {
          .topbar-search-wrap { display: none !important; }
          #crm-topbar { padding-left: 16px !important; padding-right: 16px !important; gap: 12px !important; }
      }

      /* Custom dropdown (replaces native <select>) — see _partials/select.blade.php */
      .crm-select { position: relative; width: 100%; }
      .crm-select__btn {
          height: 36px; width: 100%;
          display: flex; align-items: center; justify-content: space-between; gap: 8px;
          padding: 0 12px; border: 1px solid #eaecf0; border-radius: 8px;
          background: #fff; font-size: 13px; color: #222530; text-align: left;
          cursor: pointer; transition: border-color .15s, box-shadow .15s;
      }
      .crm-select__btn:hover { border-color: #cacfd8; }
      .crm-select.is-open .crm-select__btn { border-color: #5c7c68; box-shadow: 0 0 0 3px rgba(92,124,104,.18); }
      .crm-select__label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .crm-select__label.is-placeholder { color: #9aa1ad; }
      .crm-select__caret { font-size: 11px; color: #717784; flex-shrink: 0; transition: transform .15s; }
      .crm-select.is-open .crm-select__caret { transform: rotate(180deg); }
      .crm-select__menu {
          position: absolute; top: calc(100% + 6px); left: 0; right: 0;
          background: #fff; border: 1px solid #ebebeb; border-radius: 10px;
          box-shadow: 0 20px 40px -12px rgba(0,0,0,.18);
          max-height: 260px; overflow-y: auto; padding: 4px; z-index: 70; display: none;
      }
      .crm-select.is-open .crm-select__menu { display: block; }
      .crm-select__opt {
          width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 10px;
          padding: 8px 10px; border-radius: 7px; font-size: 13px; color: #222530;
          background: transparent; text-align: left; cursor: pointer; transition: background-color .12s;
      }
      .crm-select__opt:hover, .crm-select__opt.is-highlight { background: #f5f7f6; }
      .crm-select__check { font-size: 11px; color: #5c7c68; opacity: 0; flex-shrink: 0; }
      .crm-select__opt.is-active .crm-select__check { opacity: 1; }
      .crm-select__opt.is-active { font-weight: 600; }
    </style>
    {{-- Componente de subida animado: registra su CSS/JS en los stacks --}}
    @include('partials.upload-morph')
    @include('partials.download-morph')
    @stack('styles')
</head>
<body id="crm-root">

<div class="min-h-screen flex p-2 sm:p-3 gap-2 sm:gap-3">

    {{-- Mobile backdrop --}}
    <div id="sidebar-backdrop" onclick="document.getElementById('crm-sidebar').classList.remove('open'); this.classList.remove('open');"></div>

    {{-- ============= SIDEBAR (transparent on gray bg) ============= --}}
    <aside id="crm-sidebar" class="w-[220px] shrink-0 flex flex-col h-[calc(100vh-24px)] sticky top-3">
        {{-- Logo card --}}
        <a href="/" class="rounded-xl bg-white border border-ink-200 px-3 py-2.5 flex items-center gap-2.5 hover:bg-ink-50 transition-colors cursor-pointer no-underline">
            <span class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 shadow-xs" style="background:#5c7c68">
                <span class="block w-6 h-6">
                    <img src="{{ asset('images/brand/makai-logo-mark.svg') }}" alt="" class="block w-full h-full">
                </span>
            </span>
            <div class="flex-1 min-w-0 leading-none">
                <div class="font-display text-[13px] font-bold text-ink-950 tracking-tight">MAKAI</div>
                <div class="text-[9px] font-semibold text-ink-500 tracking-[0.18em] uppercase mt-1">{{ __('Duna Development') }}</div>
            </div>
            <span class="text-ink-400 text-xs"><i class="pi pi-angle-down"></i></span>
        </a>

        {{-- Nav --}}
        @php $isBroker = Auth::user()->role === 'broker'; @endphp
        <nav class="flex-1 overflow-y-auto pt-3 pb-3 pr-1">
            <a href="{{ route('admin.crm.dashboard') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.dashboard' ? 'active' : '' }}">
                <i class="pi pi-th-large"></i> {{ __('Dashboard') }}
            </a>
            <a href="{{ route('admin.estadisticas') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'estadisticas' ? 'active' : '' }}">
                <i class="pi pi-chart-bar"></i> {{ __('Estadísticas') }}
            </a>

            <div class="crm-nav-section">{{ __('Gestión') }}</div>
            @php
                $brokerUnitIds = $isBroker
                    ? Auth::user()->assignedUnits()->pluck('units.id')->all()
                    : [];
                $brokerUnitIdStrings = array_map('strval', $brokerUnitIds);

                $expedientesQuery = \App\Models\Reservation::whereDate('created_at', today());
                if ($isBroker) $expedientesQuery->whereIn('unit_id', $brokerUnitIdStrings);
                $expedientesCount = $expedientesQuery->count();

                $docsQuery = \App\Models\Document::whereIn('status', ['pending', 'generated']);
                if ($isBroker) {
                    $docsQuery->whereHas('reservation', function($q) use ($brokerUnitIdStrings) {
                        $q->whereIn('unit_id', $brokerUnitIdStrings);
                    });
                }
                $docsPendientesCount = $docsQuery->count();

                $contratosQuery = \App\Models\Reservation::where(function($q){
                    $q->where('budget_status', 'draft')->orWhereNull('budget_status');
                });
                if ($isBroker) $contratosQuery->whereIn('unit_id', $brokerUnitIdStrings);
                $contratosPendientesCount = $contratosQuery->count();

                $pendingUsersCount = (!$isBroker && \Illuminate\Support\Facades\Schema::hasColumn('users', 'verification_status'))
                    ? \App\Models\User::where('verification_status', 'pending')->count()
                    : 0;
                $pendingKycDocsCount = $isBroker ? 0 : \App\Models\Document::where('document_type', 'kyc')->where('status', 'pending')->whereNotNull('reservation_id')->count();
                $aprobacionesCount = $isBroker ? 0 : (\App\Models\Approval::where('status', 'pendiente')->count() + $pendingUsersCount + $pendingKycDocsCount);
                $tareasCount = $isBroker ? 0 : \App\Models\Task::whereIn('status', ['pendiente', 'en_proceso', 'vencida'])->count();
                $ticketsCount = ($isBroker || ! \Illuminate\Support\Facades\Schema::hasTable('support_tickets')) ? 0 : \App\Models\SupportTicket::where('status', 'abierto')->count();
            @endphp
            <a href="{{ route('admin.crm.expedientes') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.expedientes' ? 'active' : '' }}">
                <i class="pi pi-folder"></i> {{ __('Expedientes') }} @if($expedientesCount > 0)<span class="badge-count">{{ $expedientesCount }}</span>@endif
            </a>
            <a href="{{ route('admin.crm.documentos') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.documentos' ? 'active' : '' }}">
                <i class="pi pi-file"></i> {{ __('Documentos') }} @if($docsPendientesCount > 0)<span class="badge-count">{{ $docsPendientesCount }}</span>@endif
            </a>
            <a href="{{ route('admin.crm.contratos') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.contratos' ? 'active' : '' }}">
                <i class="pi pi-id-card"></i> {{ __('Reservas y Contratos') }} @if($contratosPendientesCount > 0)<span class="badge-count">{{ $contratosPendientesCount }}</span>@endif
            </a>
            <a href="{{ route('admin.transactions-report') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'transactions-report' ? 'active' : '' }}">
                <i class="pi pi-credit-card"></i> {{ __('Transacciones') }}
            </a>
            @unless($isBroker)
                <a href="{{ route('admin.crm.downpayments') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.downpayments' ? 'active' : '' }}">
                    <i class="pi pi-dollar"></i> {{ __('Downpayments') }}
                </a>
            @endunless

            @unless($isBroker)
                <div class="crm-nav-section">{{ __('Proyectos') }}</div>
                <a href="{{ route('admin.crm.proyectos') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.proyectos' ? 'active' : '' }}">
                    <i class="pi pi-building"></i> {{ __('Proyectos') }}
                </a>
                <a href="{{ route('admin.units') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'units' ? 'active' : '' }}">
                    <i class="pi pi-home"></i> {{ __('Unidades') }}
                </a>
                <a href="{{ route('admin.crm.avance-obra') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.avance-obra' ? 'active' : '' }}">
                    <i class="pi pi-chart-line"></i> {{ __('Avance de obra') }}
                </a>

                <div class="crm-nav-section">{{ __('Comunicación') }}</div>
                @php
                    $mensajesCount = \App\Models\Message::where('sender_role', 'client')->whereNull('read_at')->count();
                @endphp
                <a href="{{ route('admin.communication') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'communication' ? 'active' : '' }}">
                    <i class="pi pi-comments"></i> {{ __('Mensajes') }} @if($mensajesCount > 0)<span class="badge-count">{{ $mensajesCount }}</span>@endif
                </a>
                <a href="{{ route('admin.crm.plantillas') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.plantillas' ? 'active' : '' }}">
                    <i class="pi pi-envelope"></i> {{ __('Plantillas y Automatizaciones') }}
                </a>
                <a href="{{ route('admin.crm.anuncios') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.anuncios' ? 'active' : '' }}">
                    <i class="pi pi-megaphone"></i> {{ __('Anuncios') }}
                </a>
                <a href="{{ route('admin.crm.comunicaciones') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.comunicaciones' ? 'active' : '' }}">
                    <i class="pi pi-sliders-h"></i> {{ __('Control de comunicaciones') }}
                </a>

                <div class="crm-nav-section">{{ __('Equipo') }}</div>
                <a href="{{ route('admin.profiles') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'profiles' ? 'active' : '' }}">
                    <i class="pi pi-user"></i> {{ __('Usuarios') }}
                </a>
                <a href="{{ route('admin.agents') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'agents' ? 'active' : '' }}">
                    <i class="pi pi-briefcase"></i> {{ __('Brokers') }}
                </a>
                <a href="{{ route('admin.materials') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'materials' ? 'active' : '' }}">
                    <i class="pi pi-folder-open"></i> {{ __('Material de Brokers') }}
                </a>
                <a href="{{ route('admin.crm.aprobaciones') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.aprobaciones' ? 'active' : '' }}">
                    <i class="pi pi-check-square"></i> {{ __('Aprobaciones') }} @if($aprobacionesCount > 0)<span class="badge-count">{{ $aprobacionesCount }}</span>@endif
                </a>
                <a href="{{ route('admin.crm.tareas') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.tareas' ? 'active' : '' }}">
                    <i class="pi pi-check"></i> {{ __('Tareas') }} @if($tareasCount > 0)<span class="badge-count">{{ $tareasCount }}</span>@endif
                </a>
                <a href="{{ route('admin.crm.tickets') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.tickets' ? 'active' : '' }}">
                    <i class="pi pi-ticket"></i> {{ __('Tickets') }} @if($ticketsCount > 0)<span class="badge-count">{{ $ticketsCount }}</span>@endif
                </a>
                <a href="{{ route('admin.crm.formacion') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.formacion' ? 'active' : '' }}">
                    <i class="pi pi-verified"></i> {{ __('Formación') }}
                </a>
                <a href="{{ route('admin.crm.referidos') }}" class="crm-nav-link {{ ($activeRoute ?? '') === 'crm.referidos' ? 'active' : '' }}">
                    <i class="pi pi-link"></i> {{ __('Enlaces de referido') }}
                </a>
            @endunless
        </nav>

        {{-- User --}}
        <div class="mt-2 rounded-xl bg-white border border-ink-200">
            <div class="flex items-center gap-2.5 px-3 py-2.5">
                <button type="button" class="crm-avatar shrink-0 border-0 p-0 cursor-pointer" style="background:#5c7c68; {{ Auth::user()->avatar ? 'background-image:url('.asset('storage/'.Auth::user()->avatar).');background-size:cover;background-position:center;color:transparent;' : '' }}" title="{{ __('Editar') }}" onclick="openSettingsModal()">
                    @if(!Auth::user()->avatar){{ strtoupper(substr(Auth::user()->name ?? 'SU', 0, 2)) }}@endif
                </button>
                <button type="button" class="flex-1 min-w-0 leading-tight no-underline text-ink-950 text-left bg-transparent border-0 p-0 cursor-pointer" title="{{ __('Editar') }}" onclick="openSettingsModal()">
                    <div class="text-[13px] font-bold text-ink-950 truncate">{{ Auth::user()->name ?? 'Samuel Urbina' }}</div>
                    <div class="text-[11px] text-ink-500">{{ Auth::user()->role === 'broker' ? __('Brokers') : (Auth::user()->role === 'viewer' ? __('Solo lectura') : __('Administrador')) }}</div>
                </button>
                <form method="POST" action="{{ route('logout') }}" class="m-0" data-logout-confirm>
                    @csrf
                    <button type="submit" class="text-ink-400 hover:text-ink-700 p-1" title="{{ __('Cerrar sesión') }}">
                        <i class="pi pi-arrow-up-right text-xs"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ============= MAIN CONTENT CARD (white, rounded) ============= --}}
    <div class="flex-1 min-w-0 flex flex-col rounded-2xl bg-white shadow-panel border border-ink-200 overflow-hidden">

        {{-- Topbar --}}
        <header id="crm-topbar" class="h-[72px] bg-white border-b border-ink-100 flex items-center px-7 gap-3 shrink-0">
            <button id="mobile-toggle" type="button" class="topbar-icon-btn shrink-0"
                    onclick="document.getElementById('crm-sidebar').classList.toggle('open'); document.getElementById('sidebar-backdrop').classList.toggle('open');">
                <i class="pi pi-bars"></i>
            </button>
            <div class="flex-1 min-w-0">
                <h1 class="font-display text-[18px] sm:text-[22px] font-semibold text-ink-950 leading-tight tracking-tight truncate">@yield('page_title', __('Dashboard'))</h1>
                <p class="text-[11px] sm:text-[12px] text-ink-500 leading-tight mt-0.5 truncate">@yield('page_breadcrumb', __('Vista general'))</p>
            </div>
            <div class="topbar-date hidden md:flex items-center text-[12px] text-ink-500 whitespace-nowrap">
                {{ \Carbon\Carbon::now()->locale(app()->getLocale())->isoFormat(__('dddd, D [de] MMMM [de] YYYY')) }}
            </div>
            <div class="topbar-search-wrap relative w-64 hidden md:block" data-search="admin">
                <i class="pi pi-search absolute top-1/2 -translate-y-1/2 left-3 text-ink-400"></i>
                <input id="global-search-input" type="text" placeholder="{{ __('Buscar cliente, expediente, unidad…') }}" class="topbar-search pr-3" autocomplete="off" />
                <div id="global-search-dropdown" class="search-dropdown" role="listbox"></div>
            </div>
            @include('partials.notifications-dropdown', ['endpoint' => 'admin.notifications', 'readRoute' => 'admin.notifications.read'])
            <button type="button" class="topbar-icon-btn shrink-0" title="{{ __('Configuración') }}" onclick="openSettingsModal()">
                <i class="pi pi-cog"></i>
            </button>
        </header>

        {{-- Page content --}}
        <main class="flex-1 overflow-auto bg-white">
            @if(Auth::user()?->role === 'viewer')
                <div style="background:#eef4fb;border-bottom:1px solid #cfe0f3;color:#1d4f7a;padding:8px 16px;font-size:13px;display:flex;gap:8px;align-items:center">
                    <i class="pi pi-eye"></i>
                    <span>{{ session('error') ?: __('Acceso de solo lectura: puedes consultar toda la información, pero no modificarla.') }}</span>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

@include('admin.crm._partials.settings-modal')
@include('partials.logout-modal')
@include('partials.confirm-dialog')

@if (session('settings_success'))
<script>
    document.addEventListener('DOMContentLoaded', function(){
        if (typeof openSettingsModal === 'function') openSettingsModal();
    });
</script>
@endif

@include('partials.global-search', ['endpoint' => route('admin.search')])

{{-- Make any data table horizontally scrollable on narrow screens (no overflow/cram) --}}
<script>
  (function () {
    function wrapTables () {
      document.querySelectorAll('main table').forEach(function (t) {
        var p = t.parentElement;
        if (!p || p.classList.contains('table-scroll')) return;
        var ox = getComputedStyle(p).overflowX;
        if (ox === 'auto' || ox === 'scroll') return; // already in a scroll container
        var w = document.createElement('div');
        w.className = 'table-scroll';
        p.insertBefore(w, t);
        w.appendChild(t);
      });
    }
    if (document.readyState !== 'loading') wrapTables();
    else document.addEventListener('DOMContentLoaded', wrapTables);
  })();
</script>

{{-- Custom dropdowns (.crm-select): native-select replacement, polished look. --}}
<script>
(function () {
    function closeAll(except) {
        document.querySelectorAll('.crm-select.is-open').forEach(function (s) {
            if (s !== except) {
                s.classList.remove('is-open');
                s.querySelector('.crm-select__btn')?.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Refresca la etiqueta visible y el estado activo a partir del valor del hidden.
    function syncFromValue(sel) {
        const hidden = sel.querySelector('input[type="hidden"]');
        const label  = sel.querySelector('[data-select-label]');
        if (!hidden || !label) return;
        const val = String(hidden.value ?? '');
        let activeLabel = null;
        sel.querySelectorAll('.crm-select__opt').forEach(function (opt) {
            const on = String(opt.dataset.value) === val;
            opt.classList.toggle('is-active', on);
            if (on) activeLabel = opt.querySelector('span')?.textContent ?? '';
        });
        const ph = sel.dataset.placeholder || '—';
        if (activeLabel === null || val === '') {
            label.textContent = ph;
            label.classList.add('is-placeholder');
        } else {
            label.textContent = activeLabel;
            label.classList.remove('is-placeholder');
        }
    }

    document.addEventListener('click', function (e) {
        const opt = e.target.closest('.crm-select__opt');
        if (opt) {
            const sel = opt.closest('.crm-select');
            const hidden = sel.querySelector('input[type="hidden"]');
            if (hidden && hidden.value !== opt.dataset.value) {
                hidden.value = opt.dataset.value;
                // 'change' burbujea hasta el form → dispara el autosave del editor.
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
            }
            syncFromValue(sel);
            closeAll();
            return;
        }

        const btn = e.target.closest('.crm-select__btn');
        if (btn) {
            const sel = btn.closest('.crm-select');
            const willOpen = !sel.classList.contains('is-open');
            closeAll(willOpen ? sel : null);
            sel.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) {
                sel.querySelector('.crm-select__opt.is-active')
                   ?.scrollIntoView({ block: 'nearest' });
            }
            return;
        }

        // Clic fuera: cerrar todo.
        if (!e.target.closest('.crm-select')) closeAll();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll();
    });

    // Mantener la etiqueta sincronizada si el valor del hidden cambia por código
    // (p. ej. "Descartar cambios" del editor restaura los valores originales).
    document.addEventListener('change', function (e) {
        const sel = e.target.closest?.('.crm-select');
        if (sel && e.target.matches('input[type="hidden"]')) syncFromValue(sel);
    });
})();
</script>

@stack('scripts')
</body>
</html>
