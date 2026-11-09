<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Onboarding;
use Illuminate\Http\Request;

/** «Primeros pasos» del broker y del personal, y la visita guiada del cliente. */
class OnboardingController extends Controller
{
    /** Marca o desmarca un paso (el CTA lo marca al pulsarlo). */
    public function step(Request $request)
    {
        $data = $request->validate(['step' => 'required|string|max:40', 'done' => 'nullable|boolean']);
        Onboarding::mark($request->user(), $data['step'], $data['done'] ?? true);

        return response()->json(Onboarding::state($request->user()->fresh()) ? ['ok' => true] : ['ok' => false]);
    }

    /** «Ocultar por ahora» / volver a mostrar la tarjeta. */
    public function visibility(Request $request)
    {
        Onboarding::set($request->user(), 'hidden', $request->boolean('hidden'));

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    /** El cliente ya vio (o saltó) la visita guiada: no se le vuelve a abrir sola. */
    public function tour(Request $request)
    {
        Onboarding::set($request->user(), 'tour', now()->toDateTimeString());

        return response()->json(['ok' => true]);
    }

    /** Certificado imprimible (sólo al 100 %). */
    public function certificado(Request $request)
    {
        $user  = $request->user();
        $state = Onboarding::state($user);
        abort_unless($state && $state['pct'] === 100, 404);

        return view('onboarding.certificado', ['user' => $user, 'state' => $state]);
    }

    /** CRM → Equipo → Formación: el progreso de cada broker y de cada miembro del equipo. */
    public function admin()
    {
        $rows = User::whereIn('role', ['broker', 'admin'])
            ->orderByRaw("role = 'broker' desc")->orderBy('name')
            ->get()
            ->map(fn ($u) => ['user' => $u, 'state' => Onboarding::state($u)])
            ->filter(fn ($r) => $r['state'])
            ->sortByDesc(fn ($r) => $r['state']['pct'])
            ->values();

        return view('admin.crm.formacion', [
            'activeRoute' => 'crm.formacion',
            'rows'        => $rows,
        ]);
    }
}
