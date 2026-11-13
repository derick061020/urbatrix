{{--
    Admin-side Plan de Pagos card — placed in the Documentos tab.
    Lets the admin configure the plan, save as draft, send to client, and reply to client observations.
--}}
@php
    $r = $reservation;
    $observations = $r->budget_observations ?? [];
    $config = \App\Helpers\PaymentPlanHelper::getPlanConfiguration($r->payment_method ?? 'A');
    // Pull existing reservation values or fall back to plan defaults
    $initial      = $r->payment_initial_percentage      ?? $config['payment_initial_percentage'];
    $construction = $r->payment_construction_percentage ?? $config['payment_construction_percentage'];
    $delivery     = $r->payment_delivery_percentage     ?? $config['payment_delivery_percentage'];
    $installments = $r->payment_installments            ?? $config['payment_installments'];
    $legal        = $r->legal_costs                     ?? $config['legal_costs'];
    $intervalo    = \App\Helpers\PaymentPlanHelper::intervalo($r);
    $hitos        = array_values((array) ($r->payment_milestones ?? []));
    $reservaPagada = \App\Helpers\PaymentPlanHelper::reservaPagada($r);
    $isSent       = $r->isBudgetSent();
    $planDocSigned = (bool) $r->documents->first(fn ($d) => $d->document_type === 'payment_plan' && in_array($d->status, ['signed', 'approved']));
    // "Aceptado" covers: client clicked Conforme (budget_status='approved'),
    // the contract is fully signed (status='contract_signed'/'signed'),
    // or the payment plan document itself was already signed by the client.
    $isAccepted   = $r->budget_status === 'approved'
        || in_array($r->status, ['contract_signed', 'signed'])
        || $planDocSigned;
    // The form is locked once the client accepted — admin can no longer edit…
    $isLocked     = $isAccepted;
    // …salvo los administradores con permiso (Usuarios → Editar usuario), que
    // pueden reabrirlo y rehacer el calendario (reunión del 5 nov).
    $canReopen    = $isLocked && auth()->user() && method_exists(auth()->user(), 'canEditPaymentPlan') && auth()->user()->canEditPaymentPlan();
    // Distinguish a real pending observation from a stale acceptance entry.
    $lastObs      = ! empty($observations) ? end($observations) : null;
    $awaitingAdmin = $lastObs && ($lastObs['from'] ?? '') === 'client' && ($lastObs['kind'] ?? null) !== 'accept';

    if ($isAccepted) {
        $stateLabel = ['Aceptado por el cliente', 'ok'];
    } elseif ($isSent && $awaitingAdmin) {
        $stateLabel = ['Cliente envió observación', 'warn'];
    } elseif ($isSent) {
        $stateLabel = ['Enviado · esperando respuesta del cliente', 'info'];
    } elseif ($awaitingAdmin) {
        $stateLabel = ['Cliente envió observación', 'warn'];
    } else {
        $stateLabel = ['Borrador', 'ink-500'];
    }
@endphp

<div class="crm-card overflow-hidden">
    <div class="px-4 py-3 bg-ink-50 border-b border-ink-100 flex items-center gap-3">
        <i class="pi pi-calculator text-ink-500"></i>
        <div class="text-[13px] font-bold text-ink-700">{{ __('Plan de pagos') }}</div>
        <span class="crm-pill bg-{{ $stateLabel[1] }}-soft text-{{ $stateLabel[1] }} ml-2">{{ $stateLabel[0] }}</span>
        <div class="ml-auto flex items-center gap-3">
            <button onclick="openWireTransferModal()" class="text-[11px] text-ink-600 hover:text-brand flex items-center gap-1">
                <i class="pi pi-building-columns"></i> Datos transferencia
            </button>
            <span class="text-[11px] text-ink-500">
                Total contrato: <b class="text-ink-900">${{ number_format((float) $r->unit_price, 0) }}</b>
            </span>
        </div>
    </div>

    @if(! empty($observations))
        <div class="px-5 py-4 bg-warn-soft/30 border-b border-warn/20 space-y-2">
            <div class="text-[11px] uppercase tracking-wide font-semibold text-warn-dark">{{ __('Conversación con el cliente') }}</div>
            <div class="space-y-2 max-h-48 overflow-y-auto">
                @foreach($observations as $o)
                    @php
                        $fromAdmin = ($o['from'] ?? '') === 'admin';
                        $isAcceptEntry = ($o['kind'] ?? null) === 'accept';
                    @endphp
                    <div class="flex {{ $fromAdmin ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[80%] rounded-xl px-3 py-2 text-[12px] {{ $isAcceptEntry ? 'bg-ok-soft border border-ok/30 text-ok-dark' : ($fromAdmin ? 'bg-brand text-white' : 'bg-white border border-ink-200 text-ink-800') }}">
                            <div class="text-[10px] uppercase tracking-wide opacity-70 mb-1 flex items-center gap-1">
                                @if($isAcceptEntry)<i class="pi pi-check-circle text-[10px]"></i>@endif
                                {{ $o['author'] ?? ($fromAdmin ? 'Asesor' : 'Cliente') }} · {{ \Carbon\Carbon::parse($o['at'] ?? now())->diffForHumans() }}
                                @if($isAcceptEntry)<span class="font-bold ml-1">{{ __('Aceptación') }}</span>@endif
                            </div>
                            <div>{{ $o['message'] ?? '' }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Desglose del plan. Los costos legales NO se suman al pago inicial:
         son un concepto propio, tanto acá como en el calendario de cuotas. --}}
    @php
        $price       = (float) $r->unit_price;
        $sumInitial  = $price * $initial / 100;
        $sumConstr   = $price * $construction / 100;
        $sumDelivery = $price * $delivery / 100;
        $sumCuota    = $installments > 0 ? $sumConstr / $installments : 0;
        $money       = fn ($n) => '$'.number_format((float) $n, 2);
        $pctTxt      = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.').'%';
        // Reserva ya pagada: es parte del % inicial pactado (1,23 % + 23,77 % = 25 %).
        $pctReserva  = $price > 0 ? round($reservaPagada / $price * 100, 2) : 0;
        $intervaloTxt = \App\Helpers\PaymentPlanHelper::intervaloTexto($intervalo);
    @endphp
    <div class="px-5 pt-5" id="pp-summary-{{ $r->id }}">
        <div class="rounded-xl border border-ink-200 overflow-hidden">
            <div class="px-4 py-2.5 bg-ink-50 border-b border-ink-100 flex items-center justify-between gap-3">
                <span class="text-[11px] uppercase tracking-wide font-semibold text-ink-500">{{ __('Desglose del plan') }}</span>
                <span class="text-[11px] text-ink-400">{{ __('Los costos legales se cobran como cuota aparte') }}</span>
            </div>
            <div class="divide-y divide-ink-100">
                @if($reservaPagada > 0)
                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                    <span class="text-[12px] text-ink-600">{{ __('Reserva (ya pagada)') }} <span class="text-ink-400">{{ $pctTxt($pctReserva) }}</span></span>
                    <span class="text-[13px] font-semibold text-ok-dark">{{ $money($reservaPagada) }}</span>
                </div>
                @endif
                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                    <span class="text-[12px] text-ink-600">{{ __('Pago inicial') }} <span class="text-ink-400" data-pp="initial-pct">{{ $pctTxt(max(0, $initial - $pctReserva)) }}</span>
                        @if($reservaPagada > 0)<span class="text-ink-400" data-pp="initial-total">· {{ __(':pct con la reserva', ['pct' => $pctTxt($initial)]) }}</span>@endif
                    </span>
                    <span class="text-[13px] font-semibold text-ink-900" data-pp="initial">{{ $money(max(0, $sumInitial - $reservaPagada)) }}</span>
                </div>
                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                    <span class="text-[12px] text-ink-600">{{ __('Costos legales') }} <span class="text-ink-400">{{ __('(fuera del precio de la unidad)') }}</span></span>
                    <span class="text-[13px] font-semibold text-ink-900" data-pp="legal">{{ $money($legal) }}</span>
                </div>
                <div class="px-4 py-2.5 flex items-center justify-between gap-3 bg-brand/5">
                    <span class="text-[12px] font-semibold text-ink-700">{{ __('Total a pagar al firmar') }}</span>
                    <span class="text-[13px] font-bold text-brand" data-pp="signing">{{ $money(max(0, $sumInitial - $reservaPagada) + (float) $legal) }}</span>
                </div>
                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                    <span class="text-[12px] text-ink-600">
                        {{ __('Durante construcción') }} <span class="text-ink-400" data-pp="construction-pct">{{ $pctTxt($construction) }}</span>
                        <span class="text-ink-400" data-pp="installments">{{ $installments > 0 ? '· '.$installments.' × '.$money($sumCuota).' '.$intervaloTxt : '· '.__('pago único') }}</span>
                    </span>
                    <span class="text-[13px] font-semibold text-ink-900" data-pp="construction">{{ $money($sumConstr) }}</span>
                </div>
                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                    <span class="text-[12px] text-ink-600">{{ __('A la entrega') }} <span class="text-ink-400" data-pp="delivery-pct">{{ $pctTxt($delivery) }}</span></span>
                    <span class="text-[13px] font-semibold text-ink-900" data-pp="delivery">{{ $money($sumDelivery) }}</span>
                </div>
                <div class="px-4 py-2.5 flex items-center justify-between gap-3 bg-ink-50">
                    <span class="text-[12px] font-semibold text-ink-700">{{ __('Total contrato') }} <span class="font-normal text-ink-400">{{ __('+ legales') }}</span></span>
                    <span class="text-[13px] font-bold text-ink-900">
                        {{ $money($price) }} <span class="text-ink-400 font-normal">+</span> <span data-pp="legal-total">{{ $money($legal) }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    @if($isLocked)
        <div class="p-5">
            <div class="rounded-lg border border-ok/30 bg-ok-soft/40 px-4 py-3 flex items-center gap-3">
                <i class="pi pi-check-circle text-ok"></i>
                <div class="text-[12px] text-ok-dark">
                    <div class="font-semibold">{{ __('Plan de pagos firmado por el cliente') }}</div>
                    <div class="opacity-80">{{ __('El presupuesto quedó cerrado. La pestaña "Plan de Pagos" ya está habilitada.') }}</div>
                </div>
                @if($canReopen)
                    <button type="button" class="crm-btn crm-btn-ghost ml-auto" onclick="document.getElementById('plan-reabrir-{{ $r->id }}').classList.toggle('hidden')"><i class="pi pi-pencil"></i> {{ __('Modificar plan') }}</button>
                @endif
            </div>
        </div>
    @endif
    @if(! $isLocked || $canReopen)
    <form method="POST" action="{{ route('admin.crm.budget.save', $r->id) }}" @if($canReopen) id="plan-reabrir-{{ $r->id }}" @endif class="p-5 space-y-4 m-0 {{ $canReopen ? 'hidden border-t border-ink-100' : '' }}"
          oninput="planSummary(this, {{ (float) $r->unit_price }}, '{{ $r->id }}', {{ (float) $reservaPagada }})" onchange="planSummary(this, {{ (float) $r->unit_price }}, '{{ $r->id }}', {{ (float) $reservaPagada }})" data-pp-form>
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Plan base') }}</label>
                <select name="payment_method" onchange="planAutofill(this)" class="crm-input pl-3 mt-1" >
                    @foreach(['A' => 'Plan A — 30/40/30', 'B' => 'Plan B — 40/30/30 + cuotas', 'C' => 'Plan C — 50/20/30 + cuotas', 'custom' => 'Personalizado'] as $val => $label)
                        <option value="{{ $val }}" {{ ($r->payment_method ?? 'A') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">% Inicial</label>
                <div class="relative mt-1">
                    <input type="number" step="0.01" min="0" max="100" name="payment_initial_percentage" value="{{ $initial }}"  class="crm-input pl-3 pr-7">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[12px] text-ink-400">%</span>
                </div>
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('% Construcción') }}</label>
                <div class="relative mt-1">
                    <input type="number" step="0.01" min="0" max="100" name="payment_construction_percentage" value="{{ $construction }}"  class="crm-input pl-3 pr-7">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[12px] text-ink-400">%</span>
                </div>
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">% Entrega</label>
                <div class="relative mt-1">
                    <input type="number" step="0.01" min="0" max="100" name="payment_delivery_percentage" value="{{ $delivery }}"  class="crm-input pl-3 pr-7">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[12px] text-ink-400">%</span>
                </div>
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Cuotas (construcción)') }}</label>
                <input type="number" min="0" max="120" name="payment_installments" value="{{ $installments }}"  class="crm-input pl-3 mt-1">
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Intervalo de cuotas') }}</label>
                <select name="payment_interval" class="crm-input pl-3 mt-1">
                    @foreach(\App\Helpers\PaymentPlanHelper::intervaloOpciones() as $val => $label)
                        <option value="{{ $val }}" @selected($intervalo === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Fecha de inicio') }}</label>
                <input type="date" name="payment_start_date" value="{{ optional($r->payment_start_date)->format('Y-m-d') }}"  class="crm-input pl-3 mt-1">
                <span class="text-[10px] text-ink-400">{{ __('Puede ser anterior a hoy. Define el arranque de las cuotas.') }}</span>
            </div>
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Costos legales') }}</label>
                <div class="relative mt-1">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[12px] text-ink-500">$</span>
                    <input type="number" step="0.01" min="0" name="legal_costs" value="{{ $legal }}"  class="crm-input pl-7">
                </div>
            </div>
        </div>

        {{-- Por hitos de obra: un hito por cuota, con su nombre y fecha estimada. --}}
        <div data-pp-hitos class="{{ $intervalo === 'hitos' ? '' : 'hidden' }} rounded-lg border border-ink-200 bg-ink-50/60 p-4">
            <div class="text-[12px] font-semibold text-ink-700">{{ __('Hitos de obra') }}</div>
            <div class="text-[11px] text-ink-500 mb-3">{{ __('Una cuota por hito. Si no pones fecha, se estima un mes después del hito anterior.') }}</div>
            <div class="space-y-2" data-pp-hitos-list></div>
            <template data-pp-hito-tpl>
                <div class="grid grid-cols-[auto_1fr_160px] gap-2 items-center">
                    <span class="text-[11px] font-semibold text-ink-500 w-14" data-n></span>
                    <input type="text" maxlength="120" class="crm-input pl-3" data-k="nombre" placeholder="{{ __('Ej.: Fin de estructura') }}">
                    <input type="date" class="crm-input pl-3" data-k="fecha">
                </div>
            </template>
            <script type="application/json" data-pp-hitos-json>@json($hitos)</script>
        </div>

        <div>
            <label class="text-[12px] font-semibold text-ink-700">{{ __('Notas (visible al cliente)') }}</label>
            <textarea name="budget_notes" rows="2"  class="crm-input pl-3 pt-2 mt-1 h-auto resize-none" placeholder="{{ __('Detalles, vencimientos, condiciones especiales…') }}">{{ $r->budget_notes }}</textarea>
        </div>

        @if(! empty($observations) && ! $isLocked)
            <div>
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Respuesta al cliente') }}</label>
                <textarea name="admin_reply" rows="2" class="crm-input pl-3 pt-2 mt-1 h-auto resize-none" placeholder="{{ __('Tu respuesta a la última observación del cliente (opcional)…') }}"></textarea>
            </div>
        @endif

        @unless($canReopen)
        {{-- Saltar confirmación del cliente: el archivo firmado es un campo más de
             este mismo formulario. Al subirlo se guarda la configuración actual
             (porcentajes, cuotas, etc.) junto con el documento aprobado. --}}
        <div class="rounded-lg border border-ink-200 bg-ink-50/60 p-4">
            <label class="flex items-start gap-2 cursor-pointer select-none">
                <input type="checkbox" class="mt-0.5" onchange="document.getElementById('manual-plan-fields-{{ $r->id }}').classList.toggle('hidden', !this.checked)">
                <span>
                    <span class="text-[12px] font-semibold text-ink-700">{{ __('Saltar la confirmación del cliente') }}</span>
                    <span class="block text-[11px] text-ink-500">{{ __('Sube el plan de pagos ya firmado. Se guardará con esta misma configuración (porcentajes y cuotas) y quedará aprobado sin esperar al cliente.') }}</span>
                </span>
            </label>
            <div id="manual-plan-fields-{{ $r->id }}" class="hidden mt-3">
                <label class="text-[12px] font-semibold text-ink-700">{{ __('Plan de pagos firmado') }}</label>
                {{-- El pill sólo elige/muestra el archivo; la subida la dispara
                     el botón "Subir firmado y aprobar" de la fila de acciones. --}}
                <div class="mt-1.5" data-signed-plan-morph></div>
                <input type="file" name="signed_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="hidden">
            </div>
        </div>
        @endunless

        @if($canReopen)
        <div class="flex flex-wrap items-center gap-2 justify-end pt-2 border-t border-ink-100">
            <span class="text-[11px] text-ink-500 mr-auto">{{ __('Se rehace el calendario: se conservan los pagos ya hechos y se descuentan de las cuotas nuevas.') }}</span>
            <button type="submit" name="action" value="apply" class="crm-btn crm-btn-primary" onclick="return confirm({{ Js::from(__('¿Guardar los cambios y rehacer el calendario de pagos de este plan aceptado?')) }});"><i class="pi pi-check"></i> {{ __('Guardar y rehacer calendario') }}</button>
        </div>
        @else
        <div class="flex flex-wrap items-center gap-2 justify-end pt-2 border-t border-ink-100">
            <button type="submit" name="action" value="save" class="crm-btn crm-btn-ghost"><i class="pi pi-save"></i> {{ __('Guardar borrador') }}</button>
            <button type="submit" name="action" value="send" class="crm-btn crm-btn-primary"><i class="pi pi-send"></i> {{ $isSent ? 'Reenviar al cliente' : 'Enviar al cliente' }}</button>
            <button type="button" onclick="submitSignedPlan(this)" data-url="{{ route('admin.crm.payment-plan.manual-sign', $r->id) }}" class="crm-btn crm-btn-primary"><i class="pi pi-upload"></i> {{ __('Subir firmado y aprobar') }}</button>
            @if($isSent)
                <form method="POST" action="{{ route('admin.crm.budget.revert', $r->id) }}" class="m-0" onclick="event.stopPropagation();">
                    @csrf
                    <button type="submit" class="crm-btn crm-btn-ghost text-err" onclick="return confirm({{ Js::from(__('¿Revertir a borrador? El cliente dejará de verlo.')) }});"><i class="pi pi-undo"></i> {{ __('Revertir') }}</button>
                </form>
            @endif
        </div>
        @endif
    </form>
    @endif
</div>

<script>
// Autocompleta porcentajes y cuotas al elegir un plan base (A/B/C).
// "Personalizado" no toca los valores para permitir edición manual.
window.planAutofill = function (sel) {
    const plans = {
        A: { initial: 30, construction: 40, delivery: 30, installments: 0 },
        B: { initial: 40, construction: 30, delivery: 30, installments: 5 },
        C: { initial: 50, construction: 20, delivery: 30, installments: 8 },
    };
    const p = plans[sel.value];
    if (!p) return; // custom: no modificar
    const form = sel.closest('form');
    if (!form) return;
    const set = (name, val) => { const el = form.querySelector('[name=' + name + ']'); if (el) el.value = val; };
    set('payment_initial_percentage', p.initial);
    set('payment_construction_percentage', p.construction);
    set('payment_delivery_percentage', p.delivery);
    set('payment_installments', p.installments);
    form.dispatchEvent(new Event('input', { bubbles: true }));
};

// Mantiene el desglose de arriba en sincronía con el formulario. Los costos
// legales se muestran como línea propia (no sumados al pago inicial) para que
// el asesor vea exactamente lo mismo que verá el cliente.
const PP_INTERVALOS = @json(collect(\App\Helpers\PaymentPlanHelper::INTERVALOS)->keys()->mapWithKeys(fn ($k) => [$k => \App\Helpers\PaymentPlanHelper::intervaloTexto($k)]));
const PP_HITO = @json(__('Hito'));

// Filas de hitos: tantas como cuotas, conservando lo ya escrito.
window.planHitos = function (form) {
    const box = form.querySelector('[data-pp-hitos]');
    if (!box) return;
    const sel = form.querySelector('[name=payment_interval]');
    const on = sel && sel.value === 'hitos';
    box.classList.toggle('hidden', !on);
    const list = box.querySelector('[data-pp-hitos-list]');
    const tpl = box.querySelector('[data-pp-hito-tpl]');
    if (!list.dataset.init) {
        list.dataset.init = '1';
        try { list._datos = JSON.parse(box.querySelector('[data-pp-hitos-json]').textContent) || []; } catch (e) { list._datos = []; }
    }
    // guarda lo escrito antes de redibujar
    list.querySelectorAll('[data-i]').forEach(function (row) {
        const i = +row.dataset.i;
        list._datos[i] = { nombre: row.querySelector('[data-k=nombre]').value, fecha: row.querySelector('[data-k=fecha]').value };
    });
    const n = on ? Math.max(0, Math.min(120, Math.round(parseFloat(form.querySelector('[name=payment_installments]').value) || 0))) : 0;
    if (list.children.length === n) return;
    list.innerHTML = '';
    for (let i = 0; i < n; i++) {
        const row = tpl.content.firstElementChild.cloneNode(true);
        const d = list._datos[i] || {};
        row.dataset.i = i;
        row.querySelector('[data-n]').textContent = PP_HITO + ' ' + (i + 1);
        const nom = row.querySelector('[data-k=nombre]'), fec = row.querySelector('[data-k=fecha]');
        nom.name = 'payment_milestones[' + i + '][nombre]'; nom.value = d.nombre || '';
        fec.name = 'payment_milestones[' + i + '][fecha]';  fec.value = d.fecha || '';
        list.appendChild(row);
    }
};
document.querySelectorAll('[data-pp-form]').forEach(function (f) { planHitos(f); });

window.planSummary = function (form, price, rid, reserva) {
    planHitos(form);
    const box = document.getElementById('pp-summary-' + rid);
    if (!box) return;
    reserva = reserva || 0;

    const num = (name) => {
        const el = form.querySelector('[name=' + name + ']');
        const v = el ? parseFloat(el.value) : 0;
        return isNaN(v) ? 0 : v;
    };
    const money = (n) => '$' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const pct   = (n) => (Math.round(n * 100) / 100) + '%';
    const put   = (key, text) => { const el = box.querySelector('[data-pp="' + key + '"]'); if (el) el.textContent = text; };

    const pInitial = num('payment_initial_percentage');
    const pConstr  = num('payment_construction_percentage');
    const pDeliv   = num('payment_delivery_percentage');
    const legal    = num('legal_costs');
    const nCuotas  = Math.max(0, Math.round(num('payment_installments')));

    const initial = Math.max(0, price * pInitial / 100 - reserva);
    const pctRes  = price > 0 ? Math.round(reserva / price * 10000) / 100 : 0;
    const sel = form.querySelector('[name=payment_interval]');
    const intervaloTxt = PP_INTERVALOS[sel ? sel.value : 'mensual'] || '';
    const constr  = price * pConstr / 100;
    const deliv   = price * pDeliv / 100;

    put('initial-pct', pct(Math.max(0, pInitial - pctRes)));
    put('initial-total', '· ' + @json(__(':pct con la reserva', ['pct' => '__PCT__'])).replace('__PCT__', pct(pInitial)));
    put('initial', money(initial));
    put('legal', money(legal));
    put('legal-total', money(legal));
    put('signing', money(initial + legal));
    put('construction-pct', pct(pConstr));
    put('construction', money(constr));
    put('installments', nCuotas > 0 ? '· ' + nCuotas + ' × ' + money(constr / nCuotas) + ' ' + intervaloTxt : '· ' + @json(__('pago único')));
    put('delivery-pct', pct(pDeliv));
    put('delivery', money(deliv));
};

// Sube el plan de pagos firmado por chunks (evita el 413) ENVIANDO TAMBIÉN la
// configuración actual del formulario (plan, porcentajes, cuotas, fecha, legales,
// notas) para que se persista junto con el documento aprobado.
// Monta el pill sobre cada input de plan firmado. El botón propio del pill
// sólo reabre el selector; la subida real la dispara submitSignedPlan.
(function () {
    if (!window.UploadMorph) return;
    function mountAll() {
        document.querySelectorAll('[data-signed-plan-morph]').forEach(function (slot) {
            if (slot.dataset.mounted) return;
            var input = slot.parentNode.querySelector('[name=signed_file]');
            if (!input) return;
            slot.dataset.mounted = '1';
            UploadMorph.mount(input, {
                into: slot,
                cancelable: false,
                label: @json(__('Cambiar')),
                emptyName: @json(__('Seleccionar plan firmado')),
                emptySub: @json(__('o arrástralo aquí · PDF, DOC o imagen')),
                onSubmit: function () { input.click(); }
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountAll);
    else mountAll();
})();

window.submitSignedPlan = async function (btn) {
    const form      = btn.closest('form');
    const fileInput = form.querySelector('[name=signed_file]');
    const morph     = window.UploadMorph ? UploadMorph.of(fileInput) : null;
    const file      = fileInput && fileInput.files ? fileInput.files[0] : null;
    const url       = btn.dataset.url;
    const token     = form.querySelector('input[name=_token]')?.value
                      || document.querySelector('meta[name=csrf-token]')?.content;

    if (!file) {
        document.getElementById('manual-plan-fields-' + '{{ $r->id }}')?.classList.remove('hidden');
        if (window.crmToast) crmToast(@json(__('Selecciona el archivo firmado.')), 'err');
        return;
    }
    const okConfirm = window.crmConfirm
        ? await crmConfirm({
            title: 'Subir plan de pagos firmado',
            body: 'Se guardará esta configuración (porcentajes y cuotas) y el plan firmado quedará aprobado sin esperar la confirmación del cliente. ¿Continuar?',
            ok: 'Subir y aprobar',
            icon: 'pi-upload',
        })
        : confirm(@json(__('¿Subir el plan de pagos firmado con esta configuración y aprobarlo sin la confirmación del cliente?')));
    if (!okConfirm) return;

    // Campos de configuración que deben guardarse junto al archivo.
    const cfgNames = ['payment_method', 'payment_initial_percentage', 'payment_construction_percentage',
                      'payment_delivery_percentage', 'payment_installments', 'payment_start_date',
                      'legal_costs', 'budget_notes', 'payment_interval'];
    const cfg = {};
    cfgNames.forEach(n => { const el = form.querySelector('[name=' + n + ']'); cfg[n] = el ? el.value : ''; });
    // Los hitos viajan como JSON (la subida por trozos manda campos planos).
    const hitos = [];
    form.querySelectorAll('[data-pp-hitos-list] [data-i]').forEach(function (row) {
        hitos.push({ nombre: row.querySelector('[data-k=nombre]').value, fecha: row.querySelector('[data-k=fecha]').value });
    });
    cfg.payment_milestones = JSON.stringify(hitos);

    const original = btn.innerHTML;
    btn.disabled = true;

    try {
        await UploadMorph.chunked(morph, file, url, cfg, token);
        morph.done(@json(__('Plan firmado y aprobado')));
        // deja correr la elevación antes de recargar
        setTimeout(function () { window.location.reload(); }, 1200);
    } catch (e) {
        const msg = e.message || 'No se pudo subir el archivo.';
        if (window.crmToast) crmToast(msg, 'err');
        if (morph) morph.fail(msg, function () { submitSignedPlan(btn); });
        btn.disabled = false;
        btn.innerHTML = original;
    }
};
</script>
