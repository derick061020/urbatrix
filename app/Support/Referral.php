<?php

namespace App\Support;

use App\Models\Reservation;
use App\Models\ReferralVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Enlaces de referido (Ernesto, Makai, 29 oct): «cuando un broker o un
 * vendedor le envía a un cliente su link, que me salga reflejado que ese
 * cliente le pertenece a ese vendedor».
 *
 *  - /r/{código} deja dos cookies de 90 días: de quién es el enlace (REF) y un
 *    identificador anónimo del navegador (VISITOR), y apunta la entrada.
 *  - Cuando ese navegador se registra, o entra ya con cuenta, el cliente queda
 *    atribuido al vendedor: users.referred_by y, si estaban vacíos, el broker y
 *    la agencia que se ven en Usuarios y en sus reservas.
 *  - Un cliente que ya tenía vendedor no cambia de dueño por abrir otro enlace.
 */
class Referral
{
    public const REF = 'ux_ref';
    public const VISITOR = 'ux_vid';
    private const DAYS = 90;

    /** Quién puede tener enlace: brokers y el equipo (admins). */
    public static function canRefer(?User $u): bool
    {
        return $u && in_array($u->role, ['broker', 'admin'], true);
    }

    public static function track(Request $request, User $referrer): void
    {
        $vid = (string) $request->cookie(self::VISITOR);
        if (! preg_match('/^[a-z0-9]{32}$/', $vid)) $vid = Str::lower(Str::random(32));
        $min = self::DAYS * 24 * 60;
        Cookie::queue(self::VISITOR, $vid, $min);
        Cookie::queue(self::REF, (string) $referrer->id, $min);

        $visit = ReferralVisit::firstOrNew(['referrer_id' => $referrer->id, 'visitor_key' => $vid]);
        $visit->fill([
            'ip_hash'      => hash('sha256', (string) $request->ip() . config('app.key')),
            'user_agent'   => Str::limit((string) $request->userAgent(), 250, ''),
            'landing'      => Str::limit($request->fullUrl(), 495, ''),
            'last_seen_at' => now(),
        ]);
        if ($visit->exists) {
            $visit->visits++;
        } else {
            $visit->first_seen_at = now();
        }
        if (($u = $request->user()) && ! $visit->user_id) $visit->user_id = $u->id;
        $visit->save();

        if ($u) self::attribute($u, $referrer, $vid);
    }

    /** Atribuye el cliente al vendedor de la cookie, si la hay y aún no tiene vendedor. */
    public static function fromRequest(Request $request, ?User $client): void
    {
        if (! $client || $client->role !== 'user' || $client->referred_by) return;
        $id = (int) $request->cookie(self::REF);
        if (! $id || $id === $client->id) return;
        $referrer = User::find($id);
        if (self::canRefer($referrer)) self::attribute($client, $referrer, (string) $request->cookie(self::VISITOR));
    }

    public static function attribute(User $client, User $referrer, ?string $visitor = null): void
    {
        if ($client->role !== 'user' || $client->referred_by || $client->id === $referrer->id) return;

        $client->forceFill([
            'referred_by' => $referrer->id,
            'referred_at' => now(),
            'broker'      => $client->broker ?: $referrer->name,
            'agency'      => $client->agency ?: self::agencyOf($referrer),
        ])->saveQuietly();

        if ($visitor) {
            ReferralVisit::where('referrer_id', $referrer->id)->where('visitor_key', $visitor)
                ->whereNull('user_id')->update(['user_id' => $client->id]);
        }
        foreach (Reservation::where('user_id', $client->id)->get() as $r) self::fillReservation($r, $client);
    }

    /** Broker y agencia de la reserva, si estaban vacíos, desde el vendedor del cliente. */
    public static function fillReservation(Reservation $r, ?User $client = null): void
    {
        $client ??= $r->user;
        if (! $client || ! $client->referred_by) return;
        $upd = array_filter([
            'broker_name' => blank($r->broker_name) ? $client->broker : null,
            'agency'      => blank($r->agency) ? $client->agency : null,
        ]);
        if ($upd) $r->update($upd);
    }

    /** La agencia del vendedor: la de su ficha si es una agencia, si no la suya. */
    public static function agencyOf(User $u): ?string
    {
        $p = $u->brokerProfile;
        if ($p && $p->kind === 'agency') return trim((string) (($p->data ?? [])['nombre'] ?? '')) ?: $u->agency;

        return $u->agency ?: null;
    }
}
