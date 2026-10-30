<?php

namespace App\Http\Controllers;

use App\Models\ReferralVisit;
use App\Models\User;
use App\Support\Referral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    /** /r/{código}: apunta la entrada y lleva a la web (a la página que diga ?a=, si es de la casa). */
    public function go(Request $request, string $code)
    {
        $referrer = User::where('referral_code', $code)->first();
        if (Referral::canRefer($referrer)) Referral::track($request, $referrer);

        $to = (string) $request->query('a', '/');
        if (! str_starts_with($to, '/') || str_starts_with($to, '//')) $to = '/';

        return redirect($to);
    }

    /** CRM → Equipo → Referidos: los enlaces de cada vendedor y quién entró por ellos. */
    public function admin(Request $request)
    {
        $me = Auth::user();
        $sellers = User::whereIn('role', ['broker', 'admin'])->orderBy('role')->orderBy('name')->get();
        $sellers->each(fn ($u) => $u->referralCode());

        $stats = ReferralVisit::select('referrer_id', DB::raw('count(*) as personas'), DB::raw('sum(visits) as entradas'), DB::raw('count(user_id) as con_cuenta'))
            ->groupBy('referrer_id')->get()->keyBy('referrer_id');
        $clientes = User::where('role', 'user')->whereNotNull('referred_by')
            ->select('referred_by', DB::raw('count(*) as n'))->groupBy('referred_by')->pluck('n', 'referred_by');

        $quien = $request->integer('vendedor') ?: null;
        $visitas = ReferralVisit::with(['referrer:id,name', 'user:id,name,email'])
            ->when($quien, fn ($q) => $q->where('referrer_id', $quien))
            ->latest('last_seen_at')->paginate(30)->withQueryString();

        return view('admin.crm.referidos', compact('me', 'sellers', 'stats', 'clientes', 'visitas', 'quien'));
    }
}
