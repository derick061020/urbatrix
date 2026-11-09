<?php

namespace App\Support;

use App\Models\Agent;
use App\Models\BrokerProfile;
use App\Models\Deal;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * «Primeros pasos» (Miguel, 8 nov): checklist de formación para el broker y
 * para el personal de la desarrolladora. Opcional, con progreso; al 100 %
 * certifica. Contenido fijo de Urbatrix; aquí sólo se enlaza cada paso con
 * la pantalla real que enseña.
 *
 * Estado en users.onboarding (json):
 *   done      => [clave => fecha]  pasos marcados (a mano o al pulsar el CTA)
 *   hidden    => bool              «Ocultar por ahora»
 *   certified => fecha             primera vez que llegó al 100 %
 *   tour      => fecha             el cliente ya vio la visita guiada
 */
class Onboarding
{
    /** broker | owner (personal de la desarrolladora) | null (clientes). */
    public static function roleFor(?User $user): ?string
    {
        return match ($user?->role) {
            'broker' => 'broker',
            'admin'  => 'owner',
            default  => null,
        };
    }

    /** Pasos del rol, con el enlace ya resuelto. Se quitan los que no tengan pantalla. */
    public static function steps(string $role): array
    {
        $steps = $role === 'broker' ? self::brokerSteps() : self::ownerSteps();

        return array_values(array_filter(array_map(function ($s) {
            if (! Route::has($s['route'])) return null;
            $s['url'] = route($s['route']).($s['hash'] ?? '');
            return $s;
        }, $steps)));
    }

    private static function brokerSteps(): array
    {
        return [
            ['key' => 'perfil', 'route' => 'broker.alta', 'min' => 3,
             'h' => __('Completa tu perfil y verifícate'),
             'd' => __('Sube tus documentos KYC para quedar activo.'),
             'guide' => __('Tu alta pasa a revisión del equipo. Una vez verificado, se desbloquean todas las funciones de broker.'),
             'cta' => __('Ir a mi perfil'),
             'auto' => fn (User $u) => $u->verification_status === 'approved'
                 || BrokerProfile::where('user_id', $u->id)->whereNotNull('submitted_at')->exists()],

            ['key' => 'panel', 'route' => 'broker.dashboard', 'hash' => '#kpis', 'min' => 2,
             'h' => __('Conoce tu panel en 2 minutos'),
             'd' => __('Un recorrido rápido por tu dashboard.'),
             'guide' => __('Tu panel reúne tus comisiones cobradas y por liberar, tus clientes activos, tu conversión y tu meta del trimestre. Aquí ves de un vistazo cómo vas.'),
             'cta' => __('Ver mi panel')],

            ['key' => 'cliente', 'route' => 'broker.registro', 'min' => 2,
             'h' => __('Registra tu primer cliente'),
             'd' => __('Da de alta a un prospecto y protégelo con la atribución.'),
             'guide' => __('Al registrar un cliente queda asignado a ti: protege tu comisión. Registrar un cliente no bloquea la unidad; eso sólo ocurre con una reserva.'),
             'cta' => __('Registrar cliente'),
             'auto' => fn (User $u) => ($a = self::agent($u)) && Deal::where('agent_id', $a->id)->exists()],

            ['key' => 'comision', 'route' => 'broker.calculadora', 'min' => 1,
             'h' => __('Calcula una comisión'),
             'd' => __('Mira cuánto ganarías con una unidad.'),
             'guide' => __('En la calculadora eliges una unidad y ves cuánto cobrarías si la cierras, con tu tasa ya aplicada.'),
             'cta' => __('Abrir la calculadora')],

            ['key' => 'propuesta', 'route' => 'broker.herramientas', 'min' => 2,
             'h' => __('Genera una propuesta para un cliente'),
             'd' => __('Crea un PDF con la unidad y su plan de pago.'),
             'guide' => __('Genera una propuesta personalizada con la marca del proyecto, la unidad y su plan de pago. Tu comisión nunca aparece en el documento del cliente.'),
             'cta' => __('Crear propuesta')],

            ['key' => 'referido', 'route' => 'broker.herramientas', 'min' => 1,
             'h' => __('Comparte tu link de referido'),
             'd' => __('Invita clientes con tu enlace único.'),
             'guide' => __('Cada cliente que entre por tu link queda vinculado a ti automáticamente. Compártelo por WhatsApp, email o redes.'),
             'cta' => __('Copiar mi link')],

            ['key' => 'acuerdo', 'route' => 'broker.contrato', 'min' => 3,
             'h' => __('Firma tu acuerdo de colaboración'),
             'd' => __('Revisa tus condiciones para activar tus comisiones.'),
             'guide' => __('En «Mi contrato» tienes tu acuerdo con tu tasa, la frecuencia de pago y los documentos que te suba el equipo. Una vez firmado por ambas partes, tus comisiones se liquidan según lo pactado.'),
             'cta' => __('Ver mi acuerdo')],
        ];
    }

    private static function ownerSteps(): array
    {
        return [
            ['key' => 'inventario', 'route' => 'admin.units', 'min' => 8,
             'h' => __('Configura tu proyecto e inventario'),
             'd' => __('Carga unidades, tipologías, precios y estados.'),
             'guide' => __('Define tu masterplan: etapas, tipologías, precios y estado de cada unidad (disponible, reservada, vendida, bloqueada). Es la base de todo.'),
             'cta' => __('Configurar inventario'),
             'auto' => fn () => self::memo('units', fn () => Unit::exists())],

            ['key' => 'metricas', 'route' => 'admin.crm.dashboard', 'hash' => '#kpis', 'min' => 3,
             'h' => __('Conoce tu dashboard de métricas'),
             'd' => __('Un recorrido por tus KPIs de ventas y leads.'),
             'guide' => __('Tu escritorio muestra expedientes, aprobaciones pendientes, tareas, los downpayments del mes y la actividad del equipo. Es tu centro de mando.'),
             'cta' => __('Ver mi escritorio')],

            ['key' => 'equipo', 'route' => 'admin.profiles', 'min' => 4,
             'h' => __('Invita a tu equipo y asigna roles'),
             'd' => __('Agentes internos con sus permisos.'),
             'guide' => __('Añade a tus agentes y define qué puede ver y hacer cada uno. Los permisos por rol protegen tus datos sensibles (precios, comisiones).'),
             'cta' => __('Invitar equipo'),
             'auto' => fn () => self::memo('team', fn () => User::where('role', 'admin')->count() > 1)],

            ['key' => 'pipeline', 'route' => 'admin.crm.expedientes', 'min' => 2,
             'h' => __('Revisa el pipeline de clientes'),
             'd' => __('Mira cada expediente y en qué fase está.'),
             'guide' => __('Expedientes muestra a cada cliente por fase, lo que lleva pagado y lo que le falta. Desde ahí tu equipo prioriza a quién llamar.'),
             'cta' => __('Abrir expedientes')],

            ['key' => 'pagos', 'route' => 'admin.crm.proyectos', 'min' => 5,
             'h' => __('Configura el plan de pago y CONFOTUR'),
             'd' => __('Define entradas, cuotas y beneficios fiscales.'),
             'guide' => __('Establece el esquema de pago (reserva, inicial, cuotas de obra, contra entrega) y los beneficios CONFOTUR. Esto alimenta el simulador y los downpayments.'),
             'cta' => __('Configurar pagos')],

            ['key' => 'broker', 'route' => 'admin.crm.aprobaciones', 'min' => 3,
             'h' => __('Aprueba a tu primer broker'),
             'd' => __('Verifica el KYC de un profesional.'),
             'guide' => __('Los brokers se registran y quedan en revisión. Revisa sus documentos y apruébalos o recházalos. Sólo los verificados pueden operar.'),
             'cta' => __('Ir a aprobaciones'),
             'auto' => fn () => self::memo('broker', fn () => User::where('role', 'broker')->where('verification_status', 'approved')->exists())],

            ['key' => 'informe', 'route' => 'admin.data-export', 'min' => 2,
             'h' => __('Genera tu primer informe'),
             'd' => __('Exporta un reporte de ventas o cobranza.'),
             'guide' => __('Exporta con código de autorización el reporte que necesites: ventas, pagos, clientes. Listo para tu contabilidad o tu junta.'),
             'cta' => __('Crear informe')],
        ];
    }

    /** Estado completo para pintar la tarjeta. null si el usuario no tiene checklist. */
    public static function state(User $user): ?array
    {
        $role = self::roleFor($user);
        if (! $role) return null;

        $data   = $user->onboarding ?? [];
        $manual = $data['done'] ?? [];
        $steps  = array_map(function ($s) use ($user, $manual) {
            $s['done'] = isset($manual[$s['key']]) || (isset($s['auto']) && (bool) ($s['auto'])($user));
            unset($s['auto']);
            return $s;
        }, self::steps($role));

        $done  = count(array_filter($steps, fn ($s) => $s['done']));
        $total = count($steps);
        $pct   = $total ? (int) round($done / $total * 100) : 0;

        if ($pct === 100 && empty($data['certified'])) {
            $data['certified'] = now()->toDateTimeString();
            $user->forceFill(['onboarding' => $data])->saveQuietly();
        }

        return [
            'role'      => $role,
            'steps'     => $steps,
            'done'      => $done,
            'total'     => $total,
            'pct'       => $pct,
            'hidden'    => (bool) ($data['hidden'] ?? false),
            'certified' => $data['certified'] ?? null,
        ];
    }

    public static function mark(User $user, string $key, bool $done = true): void
    {
        $role = self::roleFor($user);
        if (! $role || ! in_array($key, array_column(self::steps($role), 'key'), true)) return;

        $data = $user->onboarding ?? [];
        if ($done) $data['done'][$key] = now()->toDateTimeString();
        else unset($data['done'][$key]);
        $user->forceFill(['onboarding' => $data])->saveQuietly();
    }

    public static function set(User $user, string $field, $value): void
    {
        $data = $user->onboarding ?? [];
        $data[$field] = $value;
        $user->forceFill(['onboarding' => $data])->saveQuietly();
    }

    private static function agent(User $user): ?Agent
    {
        return Agent::where('email', $user->email)->first();
    }

    /** Las comprobaciones globales (inventario, equipo…) se hacen una vez por petición. */
    private static array $memo = [];

    private static function memo(string $key, \Closure $fn)
    {
        return self::$memo[$key] ??= $fn();
    }
}
