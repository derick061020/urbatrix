{{-- Primeros pasos (Miguel, 8 nov): checklist del broker y del personal de la desarrolladora.
     Se incluye en el dashboard del broker y en el escritorio del CRM. --}}
@php
    $ob = auth()->check() ? \App\Support\Onboarding::state(auth()->user()) : null;
@endphp
@if($ob && !($ob['hidden'] && $ob['pct'] === 100))
@php
    $obAccent = config('company.accent', '#2F5D4E');
    $obCirc   = 201;
    $obTitles = $ob['role'] === 'broker'
        ? ['eye' => __('Primeros pasos · Broker'), 'title' => __('Empieza a vender con :brand', ['brand' => config('company.brand', 'Urbatrix')]),
           'sub' => __(':n pasos para cerrar tu primera venta con la herramienta. Opcional, puedes completarlo a tu ritmo.', ['n' => $ob['total']]),
           'cert' => __('¡Eres Broker Certificado!'), 'certDesc' => __('Dominas el panel, el registro de clientes y el cobro de comisiones. Ya estás listo para operar.')]
        : ['eye' => __('Primeros pasos · Desarrolladora'), 'title' => __('Pon en marcha tu proyecto'),
           'sub' => __(':n pasos para dejar tu plataforma lista: inventario, equipo y métricas. Opcional, a tu ritmo.', ['n' => $ob['total']]),
           'cert' => __('¡Tu desarrolladora está activada!'), 'certDesc' => __('Tu proyecto, tu equipo y tus métricas están configurados. Ya puedes comercializar con todo el potencial de la plataforma.')];
@endphp
<style>
  .ob{--ob:{{ $obAccent }};--ob-ink:#20302A;--ob-muted:#6D7B72;--ob-line:#E6E3DA;--ob-soft:#EAF2EC;--ob-soft-line:#D3E3D7;--ob-gold:#B08A43;--ob-ok:#2E7D53;}
  .ob [hidden]{display:none!important;}
  .ob-card{background:#fff;border:1px solid var(--ob-line);border-radius:18px;overflow:hidden;box-shadow:0 10px 30px rgba(32,48,42,.08);color:var(--ob-ink);}
  .ob-top{background:linear-gradient(135deg,var(--ob),color-mix(in srgb,var(--ob) 78%,#fff));color:#fff;padding:20px 22px;display:flex;align-items:center;gap:18px;position:relative;overflow:hidden;}
  .ob-top::after{content:"";position:absolute;top:-30px;right:-20px;width:150px;height:150px;border-radius:50%;background:radial-gradient(circle,rgba(201,162,75,.4),transparent 70%);pointer-events:none;}
  .ob-top .ob-txt{flex:1;min-width:0;z-index:1;}
  .ob-eye{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#E6D9B8;font-weight:700;}
  .ob-top h2{font-size:21px;font-weight:700;margin-top:4px;line-height:1.2;}
  .ob-top p{font-size:12.5px;color:rgba(255,255,255,.82);margin-top:5px;max-width:440px;line-height:1.45;}
  .ob-ring{position:relative;width:72px;height:72px;flex-shrink:0;z-index:1;}
  .ob-ring svg{transform:rotate(-90deg);} .ob-ring .bg{stroke:rgba(255,255,255,.22);} .ob-ring .fg{stroke:#E6D9B8;transition:stroke-dashoffset .5s;}
  .ob-ring .lbl{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;}
  .ob-ring .p{font-size:19px;font-weight:700;line-height:1;} .ob-ring .s{font-size:9px;color:rgba(255,255,255,.75);}
  .ob-meta{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 22px;border-bottom:1px solid var(--ob-line);font-size:12.5px;color:var(--ob-muted);}
  .ob-link{background:none;border:none;color:var(--ob-muted);font-size:12.5px;cursor:pointer;text-decoration:underline;padding:0;font-family:inherit;}
  .ob-step{border-bottom:1px solid var(--ob-line);} .ob-step:last-child{border-bottom:none;}
  .ob-row{display:flex;align-items:center;gap:14px;padding:13px 22px;cursor:pointer;transition:background .15s;}
  .ob-row:hover{background:#FAF9F5;}
  .ob-ck{width:26px;height:26px;border-radius:50%;border:2px solid var(--ob-soft-line);flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all .2s;background:#fff;cursor:pointer;padding:0;}
  .ob-step.done .ob-ck{background:var(--ob-ok);border-color:var(--ob-ok);}
  .ob-ck svg{width:14px;height:14px;stroke:#fff;stroke-width:3;fill:none;opacity:0;} .ob-step.done .ob-ck svg{opacity:1;}
  .ob-sti{flex:1;min-width:0;}
  .ob-sti .h{display:block;font-size:14px;font-weight:600;}
  .ob-step.done .ob-sti .h{color:var(--ob-muted);text-decoration:line-through;}
  .ob-sti .d{display:block;font-size:12px;color:var(--ob-muted);margin-top:2px;}
  .ob-min{font-size:11px;color:var(--ob-muted);background:#F7F5F0;padding:3px 9px;border-radius:20px;white-space:nowrap;flex-shrink:0;}
  .ob-chev{width:17px;height:17px;stroke:var(--ob-muted);stroke-width:2;fill:none;transition:transform .2s;flex-shrink:0;}
  .ob-step.open .ob-chev{transform:rotate(180deg);}
  .ob-body{display:none;padding:0 22px 16px 62px;}
  .ob-step.open .ob-body{display:block;}
  .ob-guide{background:var(--ob-soft);border:1px solid var(--ob-soft-line);border-radius:11px;padding:13px 15px;font-size:12.5px;line-height:1.55;}
  .ob-guide .vt{display:flex;align-items:center;gap:8px;font-weight:700;color:var(--ob);margin-bottom:6px;}
  .ob-guide .vt svg{width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none;}
  .ob-acts{display:flex;flex-wrap:wrap;gap:9px;margin-top:12px;}
  .ob-btn{border:none;border-radius:9px;padding:9px 15px;font-weight:700;font-size:12.5px;cursor:pointer;display:inline-flex;align-items:center;gap:7px;text-decoration:none;font-family:inherit;}
  .ob-btn svg{width:14px;height:14px;stroke-width:2;fill:none;stroke:currentColor;}
  .ob-btn-p{background:var(--ob);color:#fff!important;} .ob-btn-p:hover{filter:brightness(.92);}
  .ob-btn-g{background:#fff;color:var(--ob);border:1.5px solid var(--ob-soft-line);} .ob-btn-g:hover{border-color:var(--ob);}
  .ob-cert{display:none;padding:22px;text-align:center;background:#FBF1DC;border-top:1px solid #EAD6A8;}
  .ob-cert.show{display:block;animation:obFade .4s ease;}
  @keyframes obFade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
  .ob-badge{width:68px;height:68px;margin:0 auto 12px;border-radius:50%;background:#fff;border:2px solid var(--ob-gold);display:flex;align-items:center;justify-content:center;}
  .ob-badge svg{width:34px;height:34px;stroke:var(--ob-gold);stroke-width:1.8;fill:none;}
  .ob-cert h3{font-size:20px;font-weight:700;color:#8A5E13;}
  .ob-cert p{font-size:13px;color:#9A7A3E;margin:7px auto 0;max-width:420px;line-height:1.5;}
  .ob-cert .ob-btn{margin-top:14px;background:var(--ob-gold);color:#fff;}
  .ob-pill{display:inline-flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--ob-line);border-radius:30px;padding:7px 8px 7px 14px;font-size:12.5px;color:var(--ob-muted);}
  .ob-pill b{color:var(--ob-ink);}
  .ob-pill .ob-btn{padding:6px 12px;}
  @media (max-width:640px){
    .ob-top{padding:18px;gap:14px;} .ob-top h2{font-size:18px;} .ob-ring{width:60px;height:60px;}
    .ob-row{padding:12px 16px;gap:11px;} .ob-min{display:none;} .ob-body{padding:0 16px 14px 16px;} .ob-meta{padding:10px 16px;}
  }
</style>

<div class="ob" id="onboarding" data-url-step="{{ route('onboarding.step') }}" data-url-vis="{{ route('onboarding.visibility') }}" data-csrf="{{ csrf_token() }}">
  {{-- Oculta: sólo una píldora para volver a abrirla --}}
  <div class="ob-pill" data-ob-pill @unless($ob['hidden']) hidden @endunless>
    <span>{{ __('Primeros pasos') }} · <b data-ob-done>{{ $ob['done'] }}</b> {{ __('de') }} {{ $ob['total'] }}</span>
    <button type="button" class="ob-btn ob-btn-p" data-ob-show>{{ __('Mostrar') }}</button>
  </div>

  <div class="ob-card" data-ob-card @if($ob['hidden']) hidden @endif>
    <div class="ob-top">
      <div class="ob-ring">
        <svg width="100%" height="100%" viewBox="0 0 76 76"><circle class="bg" cx="38" cy="38" r="32" fill="none" stroke-width="7"/><circle class="fg" data-ob-ring cx="38" cy="38" r="32" fill="none" stroke-width="7" stroke-linecap="round" stroke-dasharray="{{ $obCirc }}" stroke-dashoffset="{{ $obCirc - $obCirc * $ob['pct'] / 100 }}"/></svg>
        <div class="lbl"><span class="p" data-ob-pct>{{ $ob['pct'] }}%</span><span class="s">{{ __('listo') }}</span></div>
      </div>
      <div class="ob-txt">
        <div class="ob-eye">{{ $obTitles['eye'] }}</div>
        <h2>{{ $obTitles['title'] }}</h2>
        <p>{{ $obTitles['sub'] }}</p>
      </div>
    </div>

    <div class="ob-meta">
      <span>{!! __(':a de :b pasos completados', ['a' => '<b data-ob-done>'.$ob['done'].'</b>', 'b' => '<b>'.$ob['total'].'</b>']) !!}</span>
      <button type="button" class="ob-link" data-ob-hide>{{ __('Ocultar por ahora') }}</button>
    </div>

    <div>
      @foreach($ob['steps'] as $s)
        <div class="ob-step {{ $s['done'] ? 'done' : '' }}" data-ob-key="{{ $s['key'] }}">
          <div class="ob-row" data-ob-toggle>
            <button type="button" class="ob-ck" data-ob-check aria-label="{{ __('Marcar como hecho') }}"><svg viewBox="0 0 24 24"><path d="M5 12l5 5L20 7"/></svg></button>
            <span class="ob-sti"><span class="h">{{ $s['h'] }}</span><span class="d">{{ $s['d'] }}</span></span>
            <span class="ob-min">{{ $s['min'] }} min</span>
            <svg class="ob-chev" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
          </div>
          <div class="ob-body">
            <div class="ob-guide">
              <div class="vt"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>{{ __('Qué harás') }}</div>
              {{ $s['guide'] }}
              <div class="ob-acts">
                <a href="{{ $s['url'] }}" class="ob-btn ob-btn-p" data-ob-go><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>{{ $s['cta'] }}</a>
                <button type="button" class="ob-btn ob-btn-g" data-ob-mark>{{ __('Marcar como hecho') }}</button>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="ob-cert {{ $ob['pct'] === 100 ? 'show' : '' }}" data-ob-cert>
      <div class="ob-badge"><svg viewBox="0 0 24 24"><path d="M12 2 4 6v6c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6z"/><path d="m9 12 2 2 4-4"/></svg></div>
      <h3>{{ $obTitles['cert'] }}</h3>
      <p>{{ $obTitles['certDesc'] }}</p>
      <a href="{{ route('onboarding.certificado') }}" target="_blank" class="ob-btn"><svg viewBox="0 0 24 24"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>{{ __('Descargar certificado') }}</a>
    </div>
  </div>
</div>

<script>
(function () {
  var root = document.getElementById('onboarding'); if (!root) return;
  var CIRC = {{ $obCirc }};
  function post(url, body) {
    return fetch(url, { method: 'POST', keepalive: true, credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
      body: JSON.stringify(body) }).catch(function () {});
  }
  function refresh() {
    var steps = root.querySelectorAll('.ob-step'), done = root.querySelectorAll('.ob-step.done').length;
    var pct = steps.length ? Math.round(done / steps.length * 100) : 0;
    root.querySelectorAll('[data-ob-done]').forEach(function (e) { e.textContent = done; });
    root.querySelector('[data-ob-pct]').textContent = pct + '%';
    root.querySelector('[data-ob-ring]').style.strokeDashoffset = CIRC - CIRC * pct / 100;
    root.querySelector('[data-ob-cert]').classList.toggle('show', pct === 100);
  }
  function setDone(step, done) {
    if (step.classList.contains('done') === done) return;
    step.classList.toggle('done', done);
    refresh();
    return post(root.dataset.urlStep, { step: step.dataset.obKey, done: done });
  }
  root.addEventListener('click', function (e) {
    var step = e.target.closest('.ob-step');
    if (e.target.closest('[data-ob-check]')) { e.stopPropagation(); setDone(step, !step.classList.contains('done')); return; }
    if (e.target.closest('[data-ob-mark]')) { setDone(step, true); step.classList.remove('open'); return; }
    if (e.target.closest('[data-ob-go]')) { setDone(step, true); return; } // marca y sigue el enlace
    if (e.target.closest('[data-ob-toggle]')) { step.classList.toggle('open'); return; }
    if (e.target.closest('[data-ob-hide]') || e.target.closest('[data-ob-show]')) {
      var hide = !!e.target.closest('[data-ob-hide]');
      root.querySelector('[data-ob-card]').hidden = hide;
      root.querySelector('[data-ob-pill]').hidden = !hide;
      post(root.dataset.urlVis, { hidden: hide });
    }
  });
})();
</script>
@endif
