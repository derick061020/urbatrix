@php
  use Carbon\Carbon;

  $unitNum    = $unit->custom_id ?: ($unit->name ?: ('Unit ' . $unit->id));
  $price      = (float) ($unit->price ?? 0);
  $priceFmt   = '$' . number_format($price, 0, '.', ',');
  $intArea    = $unit->internal_area ?: 0;
  $extArea    = $unit->external_area ?: 0;
  $pricePerM2 = $intArea > 0 ? '$' . number_format($price / $intArea, 0, '.', ',') : '—';

  $projectName = optional($unit->project)->name ?: 'Makai Residences';
  $devName     = optional($unit->project)->developer_name ?: 'Duna Development Group';

  $roi         = $unit->roi_percent ? number_format((float) $unit->roi_percent, 1) . '%' : '—';
  $projVal     = $unit->projected_value ? '+' . number_format((((float)$unit->projected_value / max($price,1)) - 1) * 100, 0) . '% año 1' : '—';
  $projYear    = $unit->projected_value_year ?: 'Q4 2026';

  // Sin dato, sin texto: antes salían «1er Piso · Orientación SE · Vista al
  // lago» en cualquier unidad que no los tuviera.
  $floor       = $unit->floor ?: null;
  $direction   = $unit->direction ?: null;
  $outlook     = $unit->outlook ?: null;
  $bedrooms    = $unit->bedrooms ?: '—';
  $bathrooms   = $unit->bathrooms ?: '—';
  $parking     = $unit->parking_bays ?: '—';

  // El plan de pagos sale del MISMO modelo que el simulador de la ficha
  // (PaymentPlanModel) y respeta lo que el asesor simuló: la entrada % y el
  // número de cuotas llegan por querystring (?entrada=25&cuotas=9) desde el
  // botón «Descargar». Sin parámetros, los valores típicos del proyecto.
  // Antes estaba hardcodeado 29/35/35 y no cuadraba con el simulador (Ernesto, 18 dic).
  $plan        = \App\Support\PaymentPlanModel::rules();
  $entradaPct  = (int) request('entrada', $plan['entrada_tipica']);
  $entradaPct  = max($plan['entrada_min'], min($plan['entrada_max'], $entradaPct));
  $cuotas      = (int) request('cuotas', $plan['cuotas_tipicas']);
  $cuotas      = max($plan['cuotas_min'], min($plan['cuotas_max'], $cuotas));

  $entradaMonto = $price * $entradaPct / 100;        // entrada (reserva incluida)
  $entregaMonto = $price * $plan['entrega'];         // contra entrega (fracción fija)
  $obraMonto    = max(0, $price - $entradaMonto - $entregaMonto);
  $reservaMonto = min($plan['reserva_monto'], $entradaMonto);
  $completivo   = max(0, $entradaMonto - $reservaMonto);  // completivo hasta la entrada %
  $cuotaMensual = $cuotas > 0 ? $obraMonto / $cuotas : 0;

  $reserveAmt   = '$' . number_format($reservaMonto, 0, '.', ',');
  $initialAmt   = '$' . number_format($completivo, 0, '.', ',');
  $constructAmt = '$' . number_format($obraMonto, 0, '.', ',');
  $finalAmt     = '$' . number_format($entregaMonto, 0, '.', ',');

  $reservePct   = $price > 0 ? round($reservaMonto / $price * 100, 1) : 0;
  $initialPct   = $price > 0 ? round($completivo   / $price * 100, 1) : 0;
  $constructPct = $price > 0 ? round($obraMonto    / $price * 100, 1) : 0;
  $finalPct     = $price > 0 ? round($entregaMonto / $price * 100, 1) : 0;

  $now         = now();
  $dateStr     = $now->locale(app()->getLocale())->isoFormat(__('dddd, D [de] MMMM [de] YYYY')) . ' · ' . $now->format('h:i A');
  $ref         = 'REF ' . strtoupper(substr(md5($unit->id . $now->format('Ymd')), 0, 4)) . '-' . str_replace(' ', '', strtoupper($unitNum)) . '-' . $now->format('dm');

  $recipientName = request('to', 'Cliente');
  // El asesor de la unidad o, si no tiene, el equipo del proyecto. Antes un
  // nombre, un correo y un teléfono de ejemplo.
  $advisorName   = optional($unit->agent)->name ?? config('company.group');
  $advisorEmail  = optional($unit->agent)->email ?? config('company.support_email');
  $advisorPhone  = config('company.phone');
  $advisorWA     = preg_replace('/\D+/', '', (string) config('company.whatsapp'));
  $advisorInitials = collect(explode(' ', $advisorName))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->implode('');

  $mainImage = optional($unit->images->first())->path;
  if ($mainImage && !preg_match('/^https?:\/\//', $mainImage)) {
    $mainImage = asset($mainImage);
  }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $projectName }} · {{ $unitNum }} · Ficha de Propiedad</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
@page { margin: 0; size: A4 portrait; }
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: 'Inter', sans-serif;
  background: #fff;
  color: #111827;
  -webkit-font-smoothing: antialiased;
  width: 210mm;
  margin: 0 auto;
}

/* Two fixed A4 pages. Each .sheet is exactly one printed page; its inner content
   is auto-scaled by the script at the bottom so it always fits without clipping. */
.sheet {
  position: relative;
  width: 210mm;
  height: 296mm;
  overflow: hidden;
  page-break-after: always;
  break-after: page;
}
.sheet:last-of-type { page-break-after: auto; break-after: auto; }
.sheet-inner { transform-origin: top left; }

.hdr { background: #0b1c0a; padding: 14px 36px; display: flex; align-items: center; justify-content: space-between; }
.hdr-logo { display: flex; align-items: center; gap: 14px; }
.hdr-isotipo { width: 36px; height: 36px; flex-shrink: 0; }
.hdr-wordmark { display: flex; flex-direction: column; gap: 2px; }
.hdr-name { font-size: 18px; font-weight: 700; color: #F1EDE3; letter-spacing: .18em; line-height: 1; }
.hdr-dev { font-size: 8.5px; color: rgba(241,237,227,.42); letter-spacing: .16em; text-transform: uppercase; }
.hdr-right { text-align: right; }
.hdr-doctype { font-size: 8.5px; font-weight: 600; color: rgba(241,237,227,.4); letter-spacing: .14em; text-transform: uppercase; }
.hdr-date { font-size: 10.5px; color: rgba(241,237,227,.68); margin-top: 5px; }
.hdr-ref { font-size: 8px; font-weight: 700; color: #82b870; letter-spacing: .1em; margin-top: 3px; }

.hdr-for-strip { background: #0f2b0d; padding: 6px 36px; border-top: 1px solid rgba(130,184,112,.15); border-bottom: 1px solid rgba(130,184,112,.15); font-size: 8px; font-weight: 600; color: #82b870; letter-spacing: .1em; text-transform: uppercase; }

.hero { background: linear-gradient(140deg, #132012 0%, #0b1c0a 55%, #163020 100%); padding: 24px 36px; display: flex; gap: 26px; align-items: center; position: relative; }
.hero-img { width: 220px; height: 176px; background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.07); border-radius: 10px; flex-shrink: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; color: rgba(255,255,255,.12); overflow: hidden; }
.hero-img img { width: 100%; height: 100%; object-fit: cover; }
.hero-img-label { font-size: 28px; font-weight: 700; letter-spacing: .06em; }
.hero-img-sub { font-size: 7px; letter-spacing: .12em; text-transform: uppercase; }
.hero-info { flex: 1; }
.hero-name { font-size: 26px; font-weight: 600; color: #F1EDE3; line-height: 1.05; margin-bottom: 3px; letter-spacing: -.02em; }
.hero-sub { font-size: 11px; color: rgba(241,237,227,.45); margin-bottom: 14px; letter-spacing: .02em; }
.hero-price-row { display: flex; align-items: baseline; gap: 8px; margin-bottom: 4px; }
.hero-price { font-size: 26px; font-weight: 700; color: #F1EDE3; letter-spacing: -.01em; }
.hero-price-cur { font-size: 14px; font-weight: 500; color: rgba(241,237,227,.6); margin-left: 3px; }
.hero-price-sub { font-size: 10px; color: rgba(241,237,227,.38); margin-bottom: 12px; }
.hero-roi { display: inline-flex; align-items: center; gap: 5px; background: rgba(130,184,112,.12); border: 1px solid rgba(130,184,112,.2); color: #82b870; font-size: 10px; font-weight: 600; padding: 4px 12px; border-radius: 100px; }
.hero-roi svg { width: 11px; height: 11px; }
.hero-reserve { position: absolute; top: 24px; right: 36px; text-align: right; }
.reserve-lbl { font-size: 7.5px; color: rgba(201,124,64,.48); font-weight: 600; text-transform: uppercase; letter-spacing: .14em; margin-bottom: 1px; }
.reserve-amt { font-size: 19px; font-weight: 700; color: #c97c40; line-height: 1; letter-spacing: -.02em; }
.reserve-cur { font-size: 10px; font-weight: 500; color: rgba(201,124,64,.5); margin-left: 1px; }

.validity { background: #FFFBEB; border-top: 1px solid #FDE68A; border-bottom: 1px solid #FDE68A; padding: 7px 36px; display: flex; align-items: center; gap: 8px; font-size: 9.5px; color: #92400E; line-height: 1.4; }
.validity svg { flex-shrink: 0; width: 13px; height: 13px; }

.section { padding: 18px 36px 0; }
.section-last { padding-bottom: 28px; }
.sec-title { font-size: 8px; font-weight: 600; color: #9CA3AF; letter-spacing: .12em; text-transform: uppercase; padding-bottom: 7px; border-bottom: 1px solid #F3F4F6; margin-bottom: 12px; }

.specs-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1px; background: #F3F4F6; border: 1px solid #F3F4F6; border-radius: 8px; overflow: hidden; margin-bottom: 18px; }
.spec-item { background: #fff; padding: 12px 8px; display: flex; flex-direction: column; align-items: center; gap: 3px; }
.spec-ico { width: 19px; height: 19px; color: #6B7280; margin-bottom: 2px; }
.spec-val { font-size: 15px; font-weight: 700; color: #111827; line-height: 1; }
.spec-lbl { font-size: 7.5px; color: #9CA3AF; text-transform: uppercase; letter-spacing: .06em; font-weight: 500; }

.payment-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 7px; margin-bottom: 18px; }
.payment-card { border: 1px solid #F3F4F6; border-radius: 7px; padding: 12px; background: #FAFAFA; }
.payment-pct { font-size: 20px; font-weight: 700; color: #c97c40; line-height: 1; margin-bottom: 3px; }
.payment-label { font-size: 11px; font-weight: 600; color: #111827; margin-bottom: 2px; }
.payment-amount { font-size: 12px; font-weight: 700; color: #374151; margin-bottom: 4px; }
.payment-timing { font-size: 7.5px; color: #9CA3AF; text-transform: uppercase; letter-spacing: .07em; font-weight: 600; }

.metrics-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 7px; margin-bottom: 18px; }
.metric-card { border: 1px solid #F3F4F6; border-radius: 7px; padding: 12px 14px; }
.metric-card-lbl { font-size: 7.5px; font-weight: 600; color: #9CA3AF; letter-spacing: .1em; text-transform: uppercase; margin-bottom: 5px; }
.metric-card-val { font-size: 24px; font-weight: 700; color: #c97c40; line-height: 1; margin-bottom: 3px; }
.metric-card-val.green { color: #059669; }
.metric-card-val.blue { color: #2563EB; }
.metric-card-sub { font-size: 9px; color: #6B7280; }

.advisor-row { display: flex; align-items: center; border: 1px solid #F3F4F6; border-radius: 8px; padding: 14px 16px; gap: 14px; margin-bottom: 0; }
.advisor-avatar { width: 44px; height: 44px; background: #c97c40; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; color: #fff; flex-shrink: 0; }
.advisor-info { flex: 1; }
.advisor-lbl { font-size: 7px; color: #9CA3AF; font-weight: 600; text-transform: uppercase; letter-spacing: .1em; margin-bottom: 2px; }
.advisor-name { font-size: 15px; font-weight: 600; color: #111827; line-height: 1.2; margin-bottom: 1px; }
.advisor-title { font-size: 8px; color: #6B7280; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 5px; }
.advisor-contact { font-size: 9px; color: #6B7280; line-height: 1.6; }
.advisor-cta { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0; }
.advisor-wa { background: #25D366; color: #fff; border-radius: 5px; padding: 7px 14px; font-size: 8.5px; font-weight: 700; letter-spacing: .04em; white-space: nowrap; display: flex; align-items: center; gap: 5px; text-decoration: none; }
.advisor-wa svg { width: 12px; height: 12px; }
.advisor-phone { font-size: 8.5px; color: #6B7280; text-align: right; }

.page-break { page-break-before: always; }

.p2-hdr { padding: 28px 36px 20px; border-bottom: 3px solid #0b1c0a; display: flex; align-items: flex-end; justify-content: space-between; }
.p2-hdr-sub { font-size: 9px; color: #9CA3AF; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; margin-bottom: 6px; }
.p2-hdr-title { font-size: 26px; font-weight: 700; color: #111827; letter-spacing: -.02em; line-height: 1; }
.p2-hdr-right { text-align: right; }
.p2-hdr-unit { font-size: 9px; color: #6B7280; letter-spacing: .06em; margin-bottom: 3px; }
.p2-hdr-ref { font-size: 8px; color: #82b870; font-weight: 700; letter-spacing: .1em; margin-top: 2px; }

.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

.confotur-card { background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 8px; padding: 14px; margin-bottom: 10px; }
.confotur-header { display: flex; align-items: center; gap: 9px; margin-bottom: 7px; }
.confotur-icon { width: 28px; height: 28px; background: #059669; border-radius: 6px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.confotur-icon svg { width: 16px; height: 16px; color: #fff; }
.confotur-title { font-size: 12px; font-weight: 700; color: #065F46; }
.confotur-text { font-size: 9.5px; color: #047857; line-height: 1.55; margin-bottom: 10px; }
.confotur-badges { display: flex; gap: 6px; }
.confotur-badge { flex: 1; background: #fff; border: 1px solid #BBF7D0; border-radius: 5px; padding: 7px 6px; text-align: center; }
.confotur-badge-title { font-size: 9px; font-weight: 700; color: #065F46; margin-bottom: 2px; }
.confotur-badge-sub { font-size: 8px; color: #047857; }

.airbnb-block { border: 1px solid #F3F4F6; border-radius: 8px; overflow: hidden; margin-bottom: 10px; }
.airbnb-header { background: #F9FAFB; padding: 8px 14px; display: flex; align-items: center; gap: 7px; }
.airbnb-header-ico { width: 14px; height: 14px; color: #374151; }
.airbnb-header-lbl { font-size: 7.5px; font-weight: 700; color: #374151; letter-spacing: .1em; text-transform: uppercase; }
.airbnb-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 14px; border-top: 1px solid #F3F4F6; font-size: 10.5px; }
.airbnb-dk { color: #6B7280; }
.airbnb-dv { font-weight: 600; color: #111827; }
.airbnb-dv.green { color: #059669; }
.airbnb-dv.red { color: #DC2626; }
.airbnb-total { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #111827; font-size: 11px; font-weight: 700; }
.airbnb-total-lbl { color: rgba(255,255,255,.7); }
.airbnb-total-val { color: #82b870; font-size: 14px; }

.location-placeholder { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); border: 1px solid #A5D6A7; border-radius: 7px; height: 72px; display: flex; align-items: center; justify-content: center; font-size: 9px; color: #2E7D32; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; margin-bottom: 8px; }
.distances-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; }
.dist-row { display: flex; justify-content: space-between; align-items: center; background: #F9FAFB; border: 1px solid #F3F4F6; border-radius: 5px; padding: 6px 10px; font-size: 9.5px; }
.dist-label { color: #374151; }
.dist-time { font-weight: 700; color: #111827; font-size: 10px; }

.costs-block { border: 1px solid #F3F4F6; border-radius: 8px; overflow: hidden; }
.costs-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 14px; border-bottom: 1px solid #F9FAFB; font-size: 10.5px; }
.costs-dk { color: #6B7280; }
.costs-dv { font-weight: 500; color: #111827; }
.costs-total { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #F9FAFB; font-size: 12px; font-weight: 700; color: #111827; }

.amenities-list { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; }
.amenity-item { display: flex; align-items: center; gap: 9px; background: #F9FAFB; border: 1px solid #F3F4F6; border-radius: 6px; padding: 8px 12px; font-size: 10px; color: #374151; }
.amenity-item svg { width: 16px; height: 16px; color: #6B7280; flex-shrink: 0; }

.details-grid { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #F3F4F6; border-radius: 8px; overflow: hidden; margin-bottom: 18px; }
.details-col:first-child { border-right: 1px solid #F3F4F6; }
.detail-row { display: flex; justify-content: space-between; align-items: center; padding: 7px 14px; border-bottom: 1px solid #F9FAFB; font-size: 10.5px; }
.detail-row:last-child { border-bottom: none; }
.dk { color: #6B7280; }
.dv { color: #111827; font-weight: 500; }

.footer { position: absolute; bottom: 0; left: 0; right: 0; background: #F9FAFB; border-top: 1px solid #E5E7EB; padding: 10px 36px; display: flex; align-items: center; justify-content: space-between; }
.footer-brand { font-size: 9px; font-weight: 700; color: #374151; letter-spacing: .06em; }
.footer-contact { font-size: 9px; color: #6B7280; text-align: center; line-height: 1.55; }
.footer-disc { font-size: 7.5px; color: #9CA3AF; text-align: right; max-width: 190px; line-height: 1.45; }

.cta-duo { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px; }
.cta-box { padding: 16px 18px; display: flex; flex-direction: column; }
.cta-reserve { background: #0b1c0a; border-top: 2px solid #c97c40; }
.cta-visit { background: #F9FAFB; border: 1px solid #E9EAEC; border-top: 2px solid #0b1c0a; }
.cta-label { font-size: 7px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; margin-bottom: 8px; }
.cta-reserve .cta-label { color: rgba(241,237,227,.28); }
.cta-visit .cta-label { color: #9CA3AF; }
.cta-amount { font-size: 26px; font-weight: 700; color: #c97c40; line-height: 1; margin-bottom: 12px; letter-spacing: -.02em; }
.cta-amount-cur { font-size: 12px; font-weight: 400; color: rgba(201,124,64,.45); margin-left: 2px; }
.cta-modes { font-size: 15px; font-weight: 600; color: #111827; line-height: 1.2; margin-bottom: 12px; letter-spacing: -.01em; }
.cta-rule { border: none; border-top: 1px solid; margin: 0 0 10px; }
.cta-reserve .cta-rule { border-color: rgba(255,255,255,.07); }
.cta-visit .cta-rule { border-color: #E9EAEC; }
.cta-desc { font-size: 8.5px; line-height: 1.6; flex: 1; margin-bottom: 14px; }
.cta-reserve .cta-desc { color: rgba(241,237,227,.42); }
.cta-visit .cta-desc { color: #6B7280; }
.cta-link { font-size: 8px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; text-decoration: none; display: inline-block; }
.cta-reserve .cta-link { color: #c97c40; }
.cta-visit .cta-link { color: #111827; }

.qr-section { display: flex; align-items: center; justify-content: center; gap: 64px; padding: 22px 0 14px; }
.qr-divider { width: 1px; height: 120px; background: #E5E7EB; }
.qr-item { display: flex; flex-direction: column; align-items: center; gap: 12px; }
.qr-canvas { display: inline-flex; padding: 14px; border-radius: 10px; background: #fff; border: 1px solid #E5E7EB; line-height: 0; }
.qr-canvas canvas { display: block !important; }
.qr-canvas img { display: none !important; }
.qr-text { display: flex; flex-direction: column; align-items: center; gap: 3px; }
.qr-label { font-size: 13px; font-weight: 700; color: #111827; }
.qr-sub { font-size: 10px; color: #9CA3AF; }

@media print { body { width: 210mm; } .sheet { margin: 0; } @page { margin: 0; } }
</style>
</head>
<body>

<!-- ============ PAGE 1 ============ -->
<div class="sheet">
<div class="sheet-inner">

<!-- HEADER -->
<div class="hdr">
  <div class="hdr-logo">
    <svg class="hdr-isotipo" viewBox="0 0 26 25.9611" fill="#F1EDE3" xmlns="http://www.w3.org/2000/svg">
      <path d="M1.40252 11.5864C1.33684 8.6425 2.61204 6.44715 5.00481 4.87026C6.32952 3.99757 7.6795 3.16523 9.00724 2.29759C10.3784 1.4027 11.8517 1.19588 13.4755 1.28264C16.2947 1.43196 18.7097 2.49836 20.8953 4.19733C22.3049 5.29298 23.28 6.7024 23.7014 8.48511C23.9358 9.47887 24.246 10.4545 24.5198 11.4391C25.0523 13.355 24.6138 15.1609 23.8863 16.9245C23.5942 17.6327 23.2477 18.3188 22.9213 19.0119C21.3864 22.2666 18.6662 23.8556 15.2862 24.3136C10.8099 24.9209 7.43597 22.7851 4.60062 19.5456C3.06068 17.7861 2.08054 15.7178 1.57733 13.4297C1.44597 12.8314 1.45506 12.2019 1.4005 11.5864M12.6985 25.8925C15.9774 26.2668 18.8804 25.0763 21.4834 23.11C21.8653 22.8214 22.1927 22.4411 22.4908 22.0587C23.9903 20.1338 24.8886 17.9031 25.6172 15.5958C26.1467 13.92 26.1062 12.2321 25.6232 10.5483C25.3706 9.66753 25.0938 8.79282 24.8876 7.90097C24.5128 6.27766 23.5872 5.00444 22.4736 3.84018C21.16 2.46708 19.3857 1.87688 17.7821 0.985022C16.2674 0.142598 14.6385 0.033638 13.0056 0.00135347C11.0463 -0.0359755 9.25076 0.70455 7.49458 1.51671C5.8152 2.29456 4.51069 3.57283 3.13243 4.76937C0.956906 6.65902 0.026272 9.06018 0 11.426C0.0606276 14.7493 0.693178 16.758 2.57263 19.598C4.98965 23.2512 8.39591 25.3992 12.6995 25.8915"/>
      <path d="M5.43181 8.82823C6.31495 6.88611 7.82256 5.52714 9.49891 4.36792C10.1022 3.95125 10.9479 3.77167 11.6997 3.72123C12.8476 3.64455 14.0662 3.55879 15.1514 3.85944C17.3946 4.48092 19.363 5.73699 20.6554 7.72148C21.491 9.00478 22.0236 10.5141 21.9427 12.1485C21.773 13.567 21.6325 14.9905 21.4274 16.403C21.1546 18.2836 20.0218 19.6405 18.4546 20.4829C17.039 21.2436 15.4829 21.7965 13.9298 22.2213C12.4585 22.6228 11.0176 22.0699 9.89703 21.1377C8.43995 19.925 6.97579 18.6306 5.8754 17.1052C5.0539 15.9671 4.6386 14.4427 4.34759 13.0252C4.04142 11.5341 4.82048 10.1751 5.43181 8.82823ZM8.70166 21.6321C10.1133 22.8619 11.7775 23.6196 13.6529 23.3492C16.849 22.8891 19.5489 21.4464 21.4001 18.675C21.7295 18.1817 21.9063 17.5471 22.0195 16.9508C22.2661 15.6534 22.4591 14.3438 22.6137 13.0323C22.8956 10.6422 22.4257 8.35708 20.91 6.52695C18.88 4.07535 16.3559 2.38444 12.9112 2.71435C11.4744 2.70225 9.98797 2.83744 8.831 3.85743C7.24761 5.25373 5.68543 6.65609 4.55372 8.52758C2.96629 11.1537 2.96225 13.7657 4.17379 16.4635C4.50118 17.1919 4.89526 17.9375 5.42878 18.5126C6.45237 19.6163 7.5659 20.6433 8.70065 21.6321"/>
      <path d="M7.93855 8.12996C8.37911 7.568 8.8712 7.15537 9.57044 6.89306C12.2593 5.88518 14.8713 6.25039 17.4035 7.33192C19.5295 8.23993 20.2328 9.70786 19.8832 12.3643C19.6841 13.8766 19.286 15.3647 18.9404 16.8548C18.7484 17.6801 18.2382 18.3076 17.5288 18.7516C16.8296 19.1904 16.1182 19.6091 15.4069 20.0268C14.3964 20.618 13.3445 20.5101 12.3644 20.0308C10.8598 19.2953 9.5856 18.2481 8.67214 16.8004C8.3205 16.2424 7.98503 15.6724 7.61722 15.1246C7.01701 14.2307 6.60979 13.2924 6.84826 12.2745C6.7846 10.7127 6.99983 9.32549 7.93754 8.12996M7.34136 17.0788C8.41346 19.0401 10.0544 20.3335 12.0925 21.0962C13.3283 21.5593 14.644 21.8771 15.8575 21.0367C16.8781 20.3295 17.84 19.5304 18.806 18.7465C18.991 18.5962 19.1122 18.3369 19.2092 18.1049C20.0964 15.9842 20.7098 13.7989 20.6572 11.767C20.8553 8.24901 19.1344 6.8295 16.9013 6.06072C15.1158 5.4453 13.2859 5.20417 11.4155 5.3777C10.69 5.4453 9.89176 5.49776 9.27437 5.83372C7.42927 6.83959 6.14599 8.30954 5.90651 10.5533C5.72564 12.2442 5.50031 13.9139 6.40972 15.4807C6.71892 16.0134 7.04429 16.538 7.34035 17.0788"/>
      <path d="M10.0294 10.7965C10.1628 9.57371 10.3417 8.82545 10.566 8.55171C11.3562 8.55171 11.9614 8.61325 12.5495 8.5396C14.2683 8.32571 15.7648 8.88464 17.1259 9.8562C17.3977 10.0509 17.6362 10.5231 17.622 10.857C17.5745 12.0263 17.4523 13.1976 17.2795 14.3558C17.0218 16.0851 15.8426 17.0042 14.3118 17.5107C13.565 17.7578 12.9001 17.4158 12.3313 16.9225C10.4639 15.3052 9.76266 13.235 10.0294 10.7945M14.337 18.7829C16.1548 18.3531 18.1333 16.9729 18.39 14.8119C18.5436 13.5205 18.6234 12.221 18.7214 10.9236C18.7931 9.97121 18.3405 9.34066 17.5654 8.81503C15.7547 7.58822 13.7914 7.19071 11.6532 7.45302C10.568 7.5862 9.68284 8.23491 9.4181 9.32048C9.19175 10.2466 9.08464 11.2021 8.92398 12.1444C8.87042 14.3226 9.76064 16.0821 11.1672 17.5914C12.0008 18.4852 13.0244 19.0936 14.336 18.7829"/>
      <path d="M11.7101 9.99431C12.5276 10.1043 13.2207 10.1507 13.8937 10.299C14.79 10.4967 15.2376 11.4118 15.0072 12.2986C14.8324 12.9736 14.7587 13.6747 14.6233 14.3608C14.5849 14.5575 14.4889 14.7442 14.4201 14.9359C14.1918 14.8501 13.9139 14.8219 13.7442 14.6695C12.8267 13.8483 12.1446 12.8626 11.9001 11.6267C11.8 11.1182 11.7778 10.5936 11.7111 9.99431M13.4521 16.0043C14.4171 16.6187 15.758 16.1062 15.7802 14.9581C15.7964 14.1398 16.142 13.3297 16.1733 12.5105C16.1965 11.884 16.0874 11.1777 15.8055 10.6299C15.2033 9.45657 14.0816 9.22554 12.8691 9.31634C12.6367 9.31634 12.4002 9.3456 12.1729 9.31028C11.4838 9.20334 11.1695 9.56049 11.1533 10.191C11.1341 10.9114 11.0947 11.6529 11.2321 12.3511C11.5222 13.8271 12.1112 15.1497 13.4531 16.0043"/>
    </svg>
    <div class="hdr-wordmark">
      <div class="hdr-name">{{ strtoupper($projectName) }}</div>
      <div class="hdr-dev">{{ $devName }}</div>
    </div>
  </div>
  <div class="hdr-right">
    <div class="hdr-doctype">Ficha de Propiedad · {{ $unitNum }}</div>
    <div class="hdr-date">{{ $dateStr }}</div>
    <div class="hdr-ref">{{ $ref }}</div>
  </div>
</div>

<div class="hdr-for-strip">Preparado para · {{ $recipientName }}</div>

<!-- HERO -->
<div class="hero">
  <div class="hero-img">
    @if($mainImage)
      <img src="{{ $mainImage }}" alt="{{ $unitNum }}">
    @else
      <div class="hero-img-label">{{ $unitNum }}</div>
      <div class="hero-img-sub">Render referencial · {{ $unitNum }}</div>
    @endif
  </div>
  <div class="hero-info">
    <div class="hero-name">{{ $unitNum }}</div>
    <div class="hero-sub">{{ collect([$floor, $direction ? __('Orientación').' '.$direction : null, $outlook])->filter()->join(' · ') }}</div>
    <div class="hero-price-row">
      <span class="hero-price">{{ $priceFmt }}</span>
      <span class="hero-price-cur">USD</span>
    </div>
    <div class="hero-price-sub">{{ $pricePerM2 }} / m² interior · Entrega {{ $projYear }}</div>
    @if($unit->roi_percent)
    <div class="hero-roi">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
      </svg>
      {{ $roi }} ROI proyectado anual
    </div>
    @endif
  </div>
  <div class="hero-reserve">
    <div class="reserve-lbl">{{ __('Reserva desde') }}</div>
    <div class="reserve-amt">{{ $reserveAmt }} <span class="reserve-cur">USD</span></div>
  </div>
</div>

<!-- VALIDITY -->
<div class="validity">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
  </svg>
  Precios vigentes al <strong style="margin:0 4px">{{ $dateStr }}</strong>. Los valores están sujetos a cambio sin previo aviso.
</div>

<!-- SPECS -->
<div class="section">
  <div class="sec-title">{{ __('Especificaciones de la unidad') }}</div>
  <div class="specs-grid">
    <div class="spec-item">
      <svg class="spec-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="7" width="20" height="13" rx="2"/><path d="M2 12h20"/>
        <rect x="5" y="8.5" width="5" height="3" rx="1"/><rect x="14" y="8.5" width="5" height="3" rx="1"/>
      </svg>
      <div class="spec-val">{{ $bedrooms }}</div><div class="spec-lbl">Dormitorio{{ $bedrooms == 1 ? '' : 's' }}</div>
    </div>
    <div class="spec-item">
      <svg class="spec-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 12V6a2 2 0 0 1 4 0v6"/><path d="M2 12h20v3a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5v-3z"/>
      </svg>
      <div class="spec-val">{{ $bathrooms }}</div><div class="spec-lbl">{{ __('Baños') }}</div>
    </div>
    <div class="spec-item">
      <svg class="spec-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 17V7h5a3 3 0 0 1 0 6H9"/>
      </svg>
      <div class="spec-val">{{ $parking }}</div><div class="spec-lbl">{{ __('Parking') }}</div>
    </div>
    <div class="spec-item">
      <svg class="spec-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <path d="M13 3h8v8"/><path d="M21 3l-8 8"/><path d="M11 21H3v-8"/><path d="M3 21l8-8"/>
      </svg>
      <div class="spec-val">{{ $intArea ? $intArea . ' m²' : '—' }}</div><div class="spec-lbl">{{ __('Interior') }}</div>
    </div>
    <div class="spec-item">
      <svg class="spec-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <path d="M5 15V10a7 7 0 0 1 14 0v5"/><path d="M3 15h18"/><path d="M3 21h18"/>
      </svg>
      <div class="spec-val">{{ $extArea ? $extArea . ' m²' : '—' }}</div><div class="spec-lbl">{{ __('Terraza') }}</div>
    </div>
  </div>
</div>

<!-- PAYMENT PLAN -->
<div class="section">
  <div class="sec-title">Plan de pagos · Total {{ $priceFmt }} USD</div>
  <div class="payment-grid">
    <div class="payment-card">
      <div class="payment-pct">{{ $reservePct }}%</div>
      <div class="payment-label">{{ __('Reserva') }}</div>
      <div class="payment-amount">{{ $reserveAmt }}</div>
      <div class="payment-timing">{{ __('A la firma') }}</div>
    </div>
    <div class="payment-card">
      <div class="payment-pct">{{ $initialPct }}%</div>
      <div class="payment-label">{{ __('Inicial') }}</div>
      <div class="payment-amount">{{ $initialAmt }}</div>
      <div class="payment-timing">{{ __('60 días · Promesa') }}</div>
    </div>
    <div class="payment-card">
      <div class="payment-pct">{{ $constructPct }}%</div>
      <div class="payment-label">{{ __('Construcción') }}</div>
      <div class="payment-amount">{{ $constructAmt }}</div>
      <div class="payment-timing">{{ $cuotas }} {{ __('cuotas') }}</div>
    </div>
    <div class="payment-card">
      <div class="payment-pct">{{ $finalPct }}%</div>
      <div class="payment-label">{{ __('Contraentrega') }}</div>
      <div class="payment-amount">{{ $finalAmt }}</div>
      <div class="payment-timing">{{ $projYear }}</div>
    </div>
  </div>
</div>

<!-- METRICS -->
<div class="section">
  <div class="metrics-row">
    <div class="metric-card">
      <div class="metric-card-lbl">{{ __('ROI Anual Estimado') }}</div>
      <div class="metric-card-val">{{ $roi }}</div>
      <div class="metric-card-sub">{{ __('Mercado actual') }}</div>
    </div>
    <div class="metric-card">
      <div class="metric-card-lbl">{{ __('Plusvalía Proyectada') }}</div>
      <div class="metric-card-val green">{{ $projVal }}</div>
      <div class="metric-card-sub">{{ __('A la entrega vs precio actual') }}</div>
    </div>
    <div class="metric-card">
      <div class="metric-card-lbl">{{ __('Disponibilidad') }}</div>
      <div class="metric-card-val blue">{{ $unit->status === 'AVAILABLE' || $unit->status === 'available' ? 'Disponible' : ucfirst(strtolower($unit->status)) }}</div>
      <div class="metric-card-sub">{{ __('Estado actual de la unidad') }}</div>
    </div>
  </div>
</div>

<!-- CTAs -->
<div class="section">
  <div class="cta-duo">
    <div class="cta-box cta-reserve">
      <div class="cta-label">{{ __('Asegura tu unidad') }}</div>
      <div class="cta-amount">{{ $reserveAmt }}<span class="cta-amount-cur"> USD</span></div>
      <hr class="cta-rule">
      <div class="cta-desc">{{ __('Bloquea el precio actual. Reserva totalmente reembolsable en los primeros 30 días.') }}</div>
      <a class="cta-link" href="https://wa.me/{{ $advisorWA }}?text=Hola%2C+quiero+reservar+la+unidad+{{ urlencode($unitNum) }}">{{ __('Iniciar reserva →') }}</a>
    </div>
    <div class="cta-box cta-visit">
      <div class="cta-label">{{ __('Agenda tu visita') }}</div>
      <div class="cta-modes">{{ __('Presencial · Tour 360°') }}</div>
      <hr class="cta-rule">
      <div class="cta-desc">Recorre {{ $projectName }} desde donde estés o visítanos en Cap Cana.</div>
      <a class="cta-link" href="{{ url('/') }}">{{ __('Agendar →') }}</a>
    </div>
  </div>
</div>

<!-- ADVISOR -->
<div class="section section-last">
  <div class="sec-title">{{ __('Tu asesor personal') }}</div>
  <div class="advisor-row">
    <div class="advisor-avatar">{{ strtoupper($advisorInitials ?: 'CR') }}</div>
    <div class="advisor-info">
      <div class="advisor-lbl">Senior Sales Advisor · {{ $projectName }}</div>
      <div class="advisor-name">{{ $advisorName }}</div>
      <div class="advisor-contact">
        {{ $advisorEmail }}<br>
        dunadevelopment.com · Cap Cana, R.D.
      </div>
    </div>
    <div class="advisor-cta">
      <a class="advisor-wa" href="https://wa.me/{{ $advisorWA }}">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        WhatsApp directo
      </a>
      <div class="advisor-phone">{{ $advisorPhone }}</div>
    </div>
  </div>
</div>

</div><!-- /sheet-inner page 1 -->
<div class="footer">
  <div class="footer-brand">{{ strtoupper($projectName) }} · {{ strtoupper($devName) }}</div>
  <div class="footer-contact">{{ collect([$advisorPhone, $advisorEmail])->filter()->join(' · ') }}<br>{{ __('Cap Cana, Punta Cana · República Dominicana') }}</div>
  <div class="footer-disc">Documento referencial preparado para {{ $recipientName }}. Validez 30 días naturales. Ref: {{ $ref }}</div>
</div>
</div><!-- /sheet page 1 -->

<!-- ============ PAGE 2 ============ -->
<div class="sheet">
<div class="sheet-inner">

<div class="p2-hdr">
  <div>
    <div class="p2-hdr-sub">{{ $projectName }} · Cap Cana</div>
    <div class="p2-hdr-title">{{ __('Detalles del Proyecto') }}</div>
  </div>
  <div class="p2-hdr-right">
    <div class="p2-hdr-unit">{{ $unitNum }} · Página 2 / 2</div>
    <div class="p2-hdr-ref">{{ $ref }}</div>
  </div>
</div>

<div class="section" style="padding-top:20px">
  <div class="two-col">
    <div>
      <div class="sec-title">{{ __('Beneficios fiscales y legales') }}</div>
      <div class="confotur-card">
        <div class="confotur-header">
          <div class="confotur-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>
            </svg>
          </div>
          <div class="confotur-title">{{ __('Proyecto acogido a CONFOTUR') }}</div>
        </div>
        <div class="confotur-text">{{ __('Exención del impuesto de transferencia (3%) al momento de la compra y exoneración total del Impuesto al Patrimonio Inmobiliario (IPI 1% anual) durante 15 años. Aplica para inversores nacionales y extranjeros.') }}</div>
        <div class="confotur-badges">
          <div class="confotur-badge"><div class="confotur-badge-title">CONFOTUR</div><div class="confotur-badge-sub">{{ __('Exención fiscal') }}</div></div>
          <div class="confotur-badge"><div class="confotur-badge-title">Ley 189-11</div><div class="confotur-badge-sub">{{ __('Fideicomiso bancario') }}</div></div>
          <div class="confotur-badge"><div class="confotur-badge-title">{{ __('RNI Registrado') }}</div><div class="confotur-badge-sub">{{ __('Catastro nacional') }}</div></div>
        </div>
      </div>

      @if((float) $unit->levies > 0)
      <div class="sec-title" style="margin-top:14px">{{ __('Costos mensuales estimados') }}</div>
      <div class="costs-block">
        <div class="costs-row"><span class="costs-dk">{{ __('Cuota de mantenimiento (HOA)') }}</span><span class="costs-dv">${{ number_format((float) $unit->levies, 0) }}</span></div>
      </div>
      @endif
    </div>

    <div>
      @if((float) $unit->est_rental > 0)
      <div class="sec-title">{{ __('Rentabilidad Airbnb estimada') }}</div>
      <div class="airbnb-block">
        <div class="airbnb-header">
          <svg class="airbnb-header-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
          </svg>
          <span class="airbnb-header-lbl">{{ __('Proyección Renta Vacacional') }}</span>
        </div>
        <div class="airbnb-row"><span class="airbnb-dk">{{ __('Tarifa diaria promedio') }}</span><span class="airbnb-dv green">${{ $unit->est_rental ? number_format((float)$unit->est_rental / 30, 0) : '240' }}</span></div>
        <div class="airbnb-row"><span class="airbnb-dk">{{ __('Ocupación anual estimada') }}</span><span class="airbnb-dv">72%</span></div>
        <div class="airbnb-row"><span class="airbnb-dk">{{ __('Gastos operativos (35%)') }}</span><span class="airbnb-dv red">-${{ number_format(((float)($unit->est_rental ?: 7200)) * 12 * 0.35 / 1000, 0) }}K</span></div>
        <div class="airbnb-total">
          <span class="airbnb-total-lbl">{{ __('Ingreso neto anual') }}</span>
          <span class="airbnb-total-val">${{ number_format(((float)($unit->est_rental ?: 7200)) * 12 * 0.65 / 1000, 0) }}K USD</span>
        </div>
      </div>

      @endif

      <div class="sec-title" style="margin-top:14px">{{ __('Ubicación y entorno') }}</div>
      <div class="location-placeholder">{{ __('Cap Cana · Punta Cana · República Dominicana') }}</div>
      <div class="distances-grid">
        <div class="dist-row"><span class="dist-label">{{ __('Playa Juanillo') }}</span><span class="dist-time">3 min</span></div>
        <div class="dist-row"><span class="dist-label">{{ __('Aeropuerto PUJ') }}</span><span class="dist-time">15 min</span></div>
        <div class="dist-row"><span class="dist-label">{{ __('Punta Espada Golf') }}</span><span class="dist-time">5 min</span></div>
        <div class="dist-row"><span class="dist-label">{{ __('Supermercado') }}</span><span class="dist-time">7 min</span></div>
      </div>
    </div>
  </div>
</div>

<!-- AMENITIES -->
<div class="section" style="margin-top:14px">
  <div class="sec-title">{{ __('Amenidades incluidas') }}</div>
  <div class="amenities-list">
    @php
      $amenities = [
        ['label' => 'Piscina infinita', 'path' => '<path d="M2 6c2.5 0 2.5 2 5 2s2.5-2 5-2 2.5 2 5 2 2.5-2 5-2"/><path d="M2 12c2.5 0 2.5 2 5 2s2.5-2 5-2 2.5 2 5 2 2.5-2 5-2"/><path d="M2 18c2.5 0 2.5 2 5 2s2.5-2 5-2 2.5 2 5 2 2.5-2 5-2"/>'],
        ['label' => 'Gimnasio premium', 'path' => '<line x1="8" y1="12" x2="16" y2="12"/><line x1="5" y1="8" x2="5" y2="16"/><line x1="19" y1="8" x2="19" y2="16"/>'],
        ['label' => 'Restaurante', 'path' => '<line x1="8" y1="2" x2="8" y2="22"/><path d="M6 2v5a2 2 0 0 0 4 0V2"/><path d="M18 2v4a4 4 0 0 1-2 3.46V22"/>'],
        ['label' => 'Beach Club', 'path' => '<circle cx="12" cy="7" r="3"/><path d="M2 16c2.5 0 2.5 2 5 2s2.5-2 5-2 2.5 2 5 2 2.5-2 5-2"/>'],
        ['label' => 'Seguridad 24/7', 'path' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>'],
        ['label' => 'Conserjería', 'path' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>'],
        ['label' => 'Parking cubierto', 'path' => '<path d="M5 17H3a1 1 0 0 1-1-1V9l3-6h14l3 6v7a1 1 0 0 1-1 1h-2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>'],
        ['label' => 'Jardines tropicales', 'path' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10z"/>'],
      ];
    @endphp
    @foreach($amenities as $a)
      <div class="amenity-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">{!! $a['path'] !!}</svg>
        {{ $a['label'] }}
      </div>
    @endforeach
  </div>
</div>

<!-- DETAILS -->
<div class="section" style="margin-top:14px">
  <div class="sec-title">{{ __('Ficha completa de la unidad') }}</div>
  <div class="details-grid">
    <div class="details-col">
      <div class="detail-row"><span class="dk">{{ __('Proyecto') }}</span><span class="dv">{{ $projectName }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('Unidad') }}</span><span class="dv">{{ $unitNum }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('Piso') }}</span><span class="dv">{{ $floor ?? '—' }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('Orientación') }}</span><span class="dv">{{ $direction ?? '—' }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('Vista') }}</span><span class="dv">{{ $outlook ?? '—' }}</span></div>
    </div>
    <div class="details-col">
      <div class="detail-row"><span class="dk">{{ __('Precio USD') }}</span><span class="dv">{{ $priceFmt }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('Precio / m²') }}</span><span class="dv">{{ $pricePerM2 }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('ROI estimado') }}</span><span class="dv">{{ $roi }} anual</span></div>
      <div class="detail-row"><span class="dk">{{ __('Entrega estimada') }}</span><span class="dv">{{ $projYear }}</span></div>
      <div class="detail-row"><span class="dk">{{ __('Reserva mínima') }}</span><span class="dv">{{ $reserveAmt }} USD</span></div>
    </div>
  </div>
</div>

<!-- QR -->
<div class="section section-last" style="margin-top:14px">
  <div class="sec-title">{{ __('Canales directos de contacto') }}</div>
  <div class="qr-section">
    <div class="qr-item">
      <div id="qr-whatsapp" class="qr-canvas"></div>
      <div class="qr-text"><div class="qr-label">{{ __('WhatsApp Directo') }}</div><div class="qr-sub">{{ __('Habla con tu asesor ahora') }}</div></div>
    </div>
    <div class="qr-divider"></div>
    <div class="qr-item">
      <div id="qr-project" class="qr-canvas"></div>
      <div class="qr-text"><div class="qr-label">{{ __('Visitar Proyecto') }}</div><div class="qr-sub">{{ parse_url(url('/'), PHP_URL_HOST) }}</div></div>
    </div>
  </div>
</div>

</div><!-- /sheet-inner page 2 -->
<div class="footer">
  <div class="footer-brand">{{ strtoupper($projectName) }} · {{ strtoupper($devName) }}</div>
  <div class="footer-contact">{{ collect([$advisorPhone, $advisorEmail])->filter()->join(' · ') }}<br>{{ __('Cap Cana, Punta Cana · República Dominicana') }}</div>
  <div class="footer-disc">Documento referencial preparado para {{ $recipientName }}. Validez 30 días naturales. Ref: {{ $ref }}</div>
</div>

</div><!-- /sheet page 2 -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
var WA_URL   = 'https://wa.me/{{ $advisorWA }}?text=' + encodeURIComponent('Hola, vi la unidad {{ $unitNum }} y quiero más información');
var PROJ_URL = '{{ url('/') }}';
new QRCode(document.getElementById('qr-whatsapp'), { text: WA_URL, width: 130, height: 130, colorDark: '#111827', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
new QRCode(document.getElementById('qr-project'), { text: PROJ_URL, width: 130, height: 130, colorDark: '#111827', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });

// Each .sheet is one fixed A4 page. Scale its inner content down (only if needed)
// so it always fits within the page without clipping or spilling onto extra pages.
function fitSheetsAndPrint() {
  document.querySelectorAll('.sheet').forEach(function (sheet) {
    var inner = sheet.querySelector('.sheet-inner');
    if (!inner) return;
    var footer = sheet.querySelector('.footer');
    var avail  = sheet.clientHeight - (footer ? footer.offsetHeight : 0);
    var needed = inner.scrollHeight;
    if (needed > avail) {
      var s = avail / needed;
      inner.style.transform = 'scale(' + s + ')';
      inner.style.width = (100 / s) + '%';
    }
  });
  window.print();
}

window.addEventListener('load', function () {
  // Wait for QR codes + web fonts to finish rendering before measuring height.
  setTimeout(fitSheetsAndPrint, 600);
});
</script>
<script>
  // La ficha es un A4 de 794 px: en un móvil se salía por la derecha. En
  // pantalla se escala al ancho disponible; al imprimir no se toca (la regla
  // sólo vale para @media screen).
  (function () {
    var fit = function () { document.documentElement.style.setProperty('--ficha-fit', Math.min(1, (Math.min(window.innerWidth, document.documentElement.clientWidth, screen.width) - 16) / 820)); };
    fit(); window.addEventListener('resize', fit);
  })();
</script>
<style>@media screen and (max-width: 840px) { html { zoom: var(--ficha-fit, 1); } }</style>
</body>
</html>
