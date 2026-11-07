<?php

namespace App\Http\Controllers;

use App\Support\Downpayments;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DownpaymentController extends Controller
{
    /** CRM → Downpayments: lo que entró como reserva + inicial, mes a mes. */
    public function index(Request $request)
    {
        abort_if(Auth::user()->role === 'broker', 403);

        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mes'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('mes').'-01')->startOfMonth()
            : now()->startOfMonth();

        return view('admin.crm.downpayments', [
            'resumen'   => Downpayments::resumen($mes),
            'historico' => Downpayments::historico(12),
        ]);
    }
}
