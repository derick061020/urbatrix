{{-- Visita guiada del cliente (Miguel, 8 nov). Sólo en la home; se abre sola la primera
     vez que entra un cliente con sesión y se repite con el botón «?». --}}
@php
    $vgUser = auth()->user();
    $vgNoun = __(config('company.unit_noun', 'residencia'));
    $vgNouns = __(config('company.unit_noun_plural', 'residencias'));
    $vgConfig = [
        'auto'    => $vgUser && $vgUser->role === 'user' && empty(($vgUser->onboarding ?? [])['tour']),
        'seenUrl' => $vgUser ? route('onboarding.tour') : null,
        'csrf'    => csrf_token(),
        't' => [
            'welcome'   => __('Bienvenido a :p', ['p' => config('company.project')]),
            'ask'       => __('¿Qué estás buscando?'),
            'askSub'    => __('Para mostrarte lo que más te importa, cuéntanos tu objetivo.'),
            'live'      => __('Para vivir'),
            'liveSub'   => __('Mi hogar en el Caribe'),
            'invest'    => __('Para invertir'),
            'investSub' => __('Rentabilidad y plusvalía'),
            'browsing'  => __('Sólo estoy mirando →'),
            'prev'      => __('Anterior'),
            'next'      => __('Siguiente'),
            'done'      => __('Entendido'),
            'close'     => __('Cerrar'),
            'again'     => __('Repetir la visita guiada'),
            'steps' => [
                'filtros'  => ['t' => __('Filtra a tu gusto'),
                               'x' => __('Reduce las :u por precio, planta, vista o tipo hasta encontrar justo lo que buscas.', ['u' => $vgNouns])],
                'guardar'  => ['t' => __('Guarda tus favoritas'),
                               'x' => __('Toca el corazón para guardar una :u y volver a ella cuando quieras, sin perderla.', ['u' => $vgNoun])],
                'ficha'    => ['t' => __('Explora cada :u', ['u' => $vgNoun]),
                               'x' => __('Entra en cualquier :u para ver fotos, planos y todos sus detalles.', ['u' => $vgNoun])],
                'invertir' => ['t' => __('Calcula tu plan de pago'),
                               'x' => __('Dentro de cada :u tienes el simulador del plan de pago: elige tu entrada y tu plazo y verás las cuotas al instante.', ['u' => $vgNoun])],
                'vivir'    => ['t' => __('Encuentra tu estilo de vida'),
                               'x' => __('Cada :u indica su vista y lo que la hace especial: mar, jardín, terraza… quédate con la que hará de esta tu hogar.', ['u' => $vgNoun])],
                'vistas'   => ['t' => __('Cuadrícula, lista o mapa'),
                               'x' => __('Cambia la forma de explorar: en cuadrícula, con fotos; en lista, para comparar de un vistazo; o sobre el mapa, para ver dónde está cada una.')],
                'asesor'   => ['t' => __('Habla con un asesor'),
                               'x' => __('¿Dudas? Un asesor está a un toque por WhatsApp o videollamada, cuando lo necesites. Sin prisa.')],
            ],
        ],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('tour/tour.css') }}?v={{ @filemtime(public_path('tour/tour.css')) }}">
<script>window.VG_CONFIG = @json($vgConfig);</script>
<script src="{{ asset('tour/tour.js') }}?v={{ @filemtime(public_path('tour/tour.js')) }}" defer></script>
