<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Certificado') }} — {{ $user->name }}</title>
@php
    $accent = config('company.accent', '#2F5D4E');
    $broker = $state['role'] === 'broker';
    $fecha  = \Illuminate\Support\Carbon::parse($state['certified'] ?? now())->translatedFormat('j \d\e F \d\e Y');
@endphp
<style>
  @page{size:A4 landscape;margin:0;}
  *{box-sizing:border-box;margin:0;padding:0;}
  body{font-family:Georgia,'Times New Roman',serif;background:#EEEBE4;color:#20302A;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  .bar{font-family:system-ui,sans-serif;text-align:center;padding:16px;}
  .bar button{background:{{ $accent }};color:#fff;border:none;border-radius:9px;padding:10px 18px;font-weight:700;font-size:13px;cursor:pointer;}
  .hoja{width:297mm;height:210mm;max-width:100%;margin:0 auto 30px;background:#fff;position:relative;padding:22mm 26mm;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;}
  .hoja::before{content:"";position:absolute;inset:9mm;border:2px solid {{ $accent }};border-radius:6px;}
  .hoja::after{content:"";position:absolute;inset:12mm;border:1px solid #B08A43;border-radius:4px;}
  .eye{font-family:system-ui,sans-serif;font-size:11px;letter-spacing:4px;text-transform:uppercase;color:#B08A43;font-weight:700;}
  h1{font-size:44px;font-weight:400;color:{{ $accent }};margin-top:10px;}
  .a{font-size:15px;color:#6D7B72;margin-top:22px;}
  .nombre{font-size:36px;margin-top:8px;border-bottom:1px solid #D3E3D7;padding:0 30px 8px;}
  .txt{font-size:15px;line-height:1.6;color:#4a5a52;max-width:560px;margin-top:18px;}
  .sello{width:84px;height:84px;border-radius:50%;border:2px solid #B08A43;display:flex;align-items:center;justify-content:center;margin-top:24px;}
  .sello svg{width:42px;height:42px;stroke:#B08A43;stroke-width:1.6;fill:none;}
  .pie{display:flex;gap:70px;margin-top:22px;font-family:system-ui,sans-serif;font-size:12px;color:#6D7B72;}
  .pie b{display:block;color:#20302A;font-size:13px;margin-bottom:2px;}
  @media print{ body{background:#fff;} .bar{display:none;} .hoja{margin:0;} }
</style>
</head>
<body>
  <div class="bar"><button onclick="window.print()">{{ __('Descargar / imprimir en PDF') }}</button></div>
  <div class="hoja">
    <div class="eye">{{ config('company.brand', 'Urbatrix') }} · {{ __('Primeros pasos') }}</div>
    <h1>{{ $broker ? __('Broker Certificado') : __('Desarrolladora activada') }}</h1>
    <div class="a">{{ __('Se certifica que') }}</div>
    <div class="nombre">{{ $user->name }}</div>
    <p class="txt">
      {{ $broker
          ? __('ha completado la formación inicial de la plataforma: perfil verificado, registro de clientes, cálculo de comisiones, propuestas, enlace de referido y acuerdo de colaboración.')
          : __('ha completado la puesta en marcha de la plataforma: inventario, métricas, equipo, pipeline, plan de pago, aprobación de brokers e informes.') }}
    </p>
    <div class="sello"><svg viewBox="0 0 24 24"><path d="M12 2 4 6v6c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6z"/><path d="m9 12 2 2 4-4"/></svg></div>
    <div class="pie">
      <div><b>{{ $fecha }}</b>{{ __('Fecha') }}</div>
      <div><b>{{ config('company.project', config('company.brand')) }}</b>{{ __('Proyecto') }}</div>
    </div>
  </div>
</body>
</html>
