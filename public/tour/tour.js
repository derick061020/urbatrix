/*
 * Visita guiada del cliente (Miguel, 8 nov) — coach marks sobre la home real.
 *  · Se abre sola la primera vez que entra un cliente con sesión (users.onboarding.tour
 *    + localStorage); saltable en cualquier paso.
 *  · Pregunta antes vivir / invertir y adapta un paso: el del plan de pago (invertir)
 *    o el de la vista (vivir). No empuja a ninguna acción al final.
 *  · Botón «?» para repetirla.
 *  · Cada paso apunta a una lista de selectores: se usa el primero visible y, si no hay
 *    ninguno (p. ej. la portada de tipologías no tiene corazones), el paso se salta.
 * Config: window.VG_CONFIG (lo pinta partials/client-tour.blade.php).
 */
(function () {
  'use strict';
  var C = window.VG_CONFIG; if (!C) return;
  var T = C.t, KEY = 'vg_tour_visto';

  var STEPS = {
    filtros:  { sel: ['.fg-filter-bar', '#filtersGroup'] },
    guardar:  { sel: ['.fg-card .fg-add-to-list', '.fg-card .heart'] },
    ficha:    { sel: ['.fg-card', '.fg-type-band', '.lx-portada'] },
    invertir: { sel: ['.fg-card .fg-card-price', '.fg-card .price'] },
    vivir:    { sel: ['.fg-card .lx-rasgo', '.fg-card .lx-card-rasgos', '.fg-card .fg-card-subtitle'] },
    vistas:   { sel: ['.fg-toggle-bar .fg-toggle-container', '.fg-toggle-bar'] },
    asesor:   { sel: ['.fg-wa-float', 'button[onclick*="wa.me"]', 'a[href*="wa.me"]'] }
  };
  var ORDER = { base: ['filtros', 'guardar', 'ficha'], invertir: ['invertir'], vivir: ['vivir'], tail: ['vistas', 'asesor'] };

  var root = document.createElement('div'); root.className = 'vg';
  var steps = [], cur = 0, target = null, els = {};

  function h(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function visible(e) {
    if (!e) return false;
    var r = e.getBoundingClientRect();
    if (r.width < 4 || r.height < 4) return false;
    var cs = getComputedStyle(e);
    return cs.visibility !== 'hidden' && cs.opacity !== '0';
  }
  function find(key) {
    var sels = STEPS[key].sel;
    for (var i = 0; i < sels.length; i++) {
      var list = document.querySelectorAll(sels[i]);
      for (var j = 0; j < list.length; j++) if (visible(list[j])) return list[j];
    }
    return null;
  }

  /* ---------- pregunta de intención ---------- */
  function intent() {
    end(true);
    var ov = h('div', 'vg-intent');
    ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
    ov.innerHTML =
      '<div class="vg-box"><div class="vg-h"><div class="vg-eye">' + esc(T.welcome) + '</div>' +
      '<h2>' + esc(T.ask) + '</h2><p>' + esc(T.askSub) + '</p></div>' +
      '<div class="vg-opts">' +
        '<button type="button" class="vg-io" data-i="vivir"><div class="vg-ic"><svg viewBox="0 0 24 24"><path d="M3 11.5 12 4l9 7.5"/><path d="M5 10v9h14v-9"/><path d="M10 19v-5h4v5"/></svg></div><b>' + esc(T.live) + '</b><span>' + esc(T.liveSub) + '</span></button>' +
        '<button type="button" class="vg-io" data-i="invertir"><div class="vg-ic"><svg viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8M14 7h7v7"/></svg></div><b>' + esc(T.invest) + '</b><span>' + esc(T.investSub) + '</span></button>' +
      '</div><div class="vg-foot"><button type="button" data-i="neutro">' + esc(T.browsing) + '</button></div></div>';
    ov.addEventListener('click', function (e) {
      var b = e.target.closest('[data-i]');
      if (b) { ov.remove(); start(b.getAttribute('data-i')); }
      else if (e.target === ov) { ov.remove(); seen(); }
    });
    root.appendChild(ov); els.intent = ov;
    setTimeout(function () { var f = ov.querySelector('.vg-io'); f && f.focus(); }, 50);
  }

  /* ---------- recorrido ---------- */
  function start(kind) {
    var keys = ORDER.base.concat(ORDER[kind] || [], ORDER.tail);
    steps = keys.filter(function (k) { return find(k); });
    if (!steps.length) { seen(); return; }
    els.block = h('div', 'vg-block'); els.spot = h('div', 'vg-spot'); els.bubble = h('div', 'vg-bubble');
    els.block.addEventListener('click', function (e) { e.preventDefault(); });
    root.appendChild(els.block); root.appendChild(els.spot); root.appendChild(els.bubble);
    els.bubble.addEventListener('click', function (e) {
      if (e.target.closest('.vg-x')) end();
      else if (e.target.closest('.vg-prev')) go(cur - 1);
      else if (e.target.closest('.vg-next')) cur < steps.length - 1 ? go(cur + 1) : end();
    });
    addEventListener('scroll', place, true); addEventListener('resize', place);
    document.addEventListener('keydown', keys_);
    go(0);
  }
  function keys_(e) {
    if (!els.bubble) return;
    if (e.key === 'Escape') end();
    else if (e.key === 'ArrowRight') cur < steps.length - 1 ? go(cur + 1) : end();
    else if (e.key === 'ArrowLeft' && cur > 0) go(cur - 1);
  }
  function go(i) {
    cur = i;
    var k = steps[i];
    target = find(k);
    if (!target) { steps.splice(i, 1); return steps.length ? go(Math.min(i, steps.length - 1)) : end(); }
    var fixed = false;
    for (var p = target; p && p !== document.body; p = p.parentElement) {
      var pos = getComputedStyle(p).position; if (pos === 'fixed' || pos === 'sticky') { fixed = true; break; }
    }
    if (!fixed) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    var s = T.steps[k], last = i === steps.length - 1, dots = '';
    for (var d = 0; d < steps.length; d++) dots += '<i' + (d === i ? ' class="on"' : '') + '></i>';
    els.bubble.innerHTML =
      '<button type="button" class="vg-x" aria-label="' + esc(T.close) + '">&times;</button>' +
      '<div class="vg-bt"><span class="vg-n">' + (i + 1) + '</span><span>' + esc(s.t) + '</span></div>' +
      '<div class="vg-bx">' + esc(s.x) + '</div>' +
      '<div class="vg-nav"><div class="vg-dots">' + dots + '</div><div class="vg-bb">' +
        (i > 0 ? '<button type="button" class="vg-prev">' + esc(T.prev) + '</button>' : '') +
        '<button type="button" class="vg-next">' + esc(last ? T.done : T.next) + '</button></div></div>';
    place();
    // tras el scroll suave, recolocar
    clearTimeout(go._t); go._t = setTimeout(place, 450);
    setTimeout(function () { var n = els.bubble && els.bubble.querySelector('.vg-next'); n && n.focus({ preventScroll: true }); }, 60);
  }
  var raf = 0;
  function place() {
    if (raf) return;
    raf = requestAnimationFrame(function () {
      raf = 0;
      if (!target || !els.spot) return;
      var r = target.getBoundingClientRect(), pad = 6, vw = innerWidth, vh = innerHeight;
      var top = Math.max(r.top - pad, 4), left = Math.max(r.left - pad, 4);
      var bottom = Math.min(r.bottom + pad, vh - 4), right = Math.min(r.right + pad, vw - 4);
      els.spot.style.top = top + 'px'; els.spot.style.left = left + 'px';
      els.spot.style.width = Math.max(right - left, 0) + 'px'; els.spot.style.height = Math.max(bottom - top, 0) + 'px';
      var b = els.bubble, bw = b.offsetWidth, bh = b.offsetHeight, gap = 14;
      var bt = bottom + gap, bl = left;
      if (bt + bh > vh - 10) bt = top - bh - gap;                       // arriba si no cabe abajo
      if (bt < 10) {                                                     // ni arriba: al lado o centrado
        bt = Math.max(10, Math.min(vh - bh - 10, top));
        bl = right + gap + bw < vw ? right + gap : left - bw - gap;
        if (bl < 10) { bl = (vw - bw) / 2; bt = vh - bh - 16; }
      }
      if (bl + bw > vw - 10) bl = vw - bw - 10;
      if (bl < 10) bl = 10;
      b.style.top = bt + 'px'; b.style.left = bl + 'px';
    });
  }
  function end(silent) {
    ['block', 'spot', 'bubble', 'intent'].forEach(function (k) { if (els[k]) { els[k].remove(); els[k] = null; } });
    removeEventListener('scroll', place, true); removeEventListener('resize', place);
    document.removeEventListener('keydown', keys_);
    target = null;
    if (!silent) seen();
  }
  function seen() {
    try { localStorage.setItem(KEY, '1'); } catch (e) {}
    if (C.seenUrl && !seen.done) {
      seen.done = true;
      fetch(C.seenUrl, { method: 'POST', credentials: 'same-origin', keepalive: true,
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf } }).catch(function () {});
    }
  }

  /* ---------- arranque ---------- */
  function boot() {
    document.body.appendChild(root);
    var help = h('button', 'vg-help', '?');
    help.type = 'button'; help.title = T.again; help.setAttribute('aria-label', T.again);
    help.addEventListener('click', intent);
    root.appendChild(help);

    var visto = false; try { visto = localStorage.getItem(KEY) === '1'; } catch (e) {}
    if (!C.auto || visto) return;
    // espera a que no haya nada encima (registro de invitado, cargador, fichas abiertas)
    var tries = 0;
    (function wait() {
      var busy = document.querySelector('.lx-reg.is-open, #makaiLoader, .modal.show, [aria-modal="true"]:not(.vg-intent)');
      if (busy && visible(busy) && tries++ < 40) return setTimeout(wait, 750);
      if (!busy || !visible(busy)) intent();
    })();
  }
  if (document.readyState === 'complete') setTimeout(boot, 1200);
  else addEventListener('load', function () { setTimeout(boot, 1200); });

  window.VGTour = { open: intent, close: end };
})();
