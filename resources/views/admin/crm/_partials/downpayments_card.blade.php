{{-- Downpayments del mes (la maqueta de Miguel, 5 nov). $dp = App\Support\Downpayments::resumen(). --}}
@php $v = $dp['variacion']; @endphp
<a href="{{ route('admin.crm.downpayments', ['mes' => $dp['mes']->format('Y-m')]) }}"
   class="block rounded-2xl overflow-hidden relative text-white px-5 sm:px-6 py-5 hover:shadow-card transition-shadow"
   style="background: radial-gradient(circle at 92% 25%, rgba(214,170,84,.45), transparent 32%), linear-gradient(120deg, #2c5546 0%, #36695a 60%, #2f6152 100%);">
    <div class="flex items-center gap-3">
        <span class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: rgba(255,255,255,.14)"><i class="pi pi-dollar text-[15px]"></i></span>
        <span class="text-[12px] font-semibold uppercase tracking-[0.14em]" style="color:#f0dca8">{{ __('Downpayments del mes') }}</span>
        <span class="ml-auto text-[11px] font-medium rounded-full px-3 py-1" style="background: rgba(255,255,255,.14)">{{ ucfirst($dp['mes']->translatedFormat('F Y')) }}</span>
    </div>
    <div class="mt-3 flex items-baseline gap-2">
        <span class="font-display text-[34px] sm:text-[40px] font-bold leading-none">${{ number_format($dp['total']) }}</span>
        <span class="text-[13px] font-semibold opacity-70">USD</span>
    </div>
    <div class="mt-4 flex flex-wrap gap-x-8 gap-y-2">
        <div><div class="font-display text-[17px] font-bold leading-none">{{ $dp['pagos'] }}</div><div class="text-[11px] opacity-75 mt-1">{{ __('pagos de entrada') }}</div></div>
        <div><div class="font-display text-[17px] font-bold leading-none">{{ $dp['nuevas'] }}</div><div class="text-[11px] opacity-75 mt-1">{{ __('unidades nuevas') }}</div></div>
        <div>
            <div class="font-display text-[17px] font-bold leading-none" style="color: {{ $v === null ? '#fff' : ($v >= 0 ? '#9be3b4' : '#ffb4b4') }}">
                @if($v === null) — @else {{ $v >= 0 ? '↑ +' : '↓ ' }}{{ $v }}% @endif
            </div>
            <div class="text-[11px] opacity-75 mt-1">{{ __('vs. mes anterior') }}</div>
        </div>
    </div>
</a>
