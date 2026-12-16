<?php

namespace App\Http\Controllers;

use App\Models\AlertaStock;
use Illuminate\Http\Request;

/**
 * Alertas de stock: peças gastas que o técnico registou sem as ter no stock da carrinha (no site).
 * Só o coordenador vê; marca como visto quando já tratou (por exemplo, acertou o stock ou falou com o técnico).
 */
class AlertaStockController extends Controller
{
    private function guard(): void
    {
        abort_unless(AlertaStock::podeVer(auth()->user()), 403);
    }

    public function index(Request $request)
    {
        $this->guard();
        $todos = $request->boolean('todos');

        return view('backoffice.stock.alertas.index', [
            'alertas' => AlertaStock::with(['tecnico', 'item', 'vistoPor'])
                ->when(!$todos, fn ($q) => $q->where(fn ($q) => $q->whereNull('visto_em')->orWhere('visto_em', '>=', now()->subDays(30))))
                ->orderByRaw('visto_em IS NOT NULL')->latest()
                ->paginate(50)->withQueryString(),
            'porVer' => AlertaStock::porVer(),
            'todos' => $todos,
        ]);
    }

    public function visto(AlertaStock $alerta)
    {
        $this->guard();
        $alerta->update(['visto_em' => now(), 'visto_por' => auth()->id()]);

        return back();
    }

    public function vistos()
    {
        $this->guard();
        AlertaStock::whereNull('visto_em')->update(['visto_em' => now(), 'visto_por' => auth()->id()]);
        flash(__('Alertas marcados como vistos.'))->success();

        return back();
    }
}
