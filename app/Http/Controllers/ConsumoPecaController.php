<?php

namespace App\Http\Controllers;

use App\Models\ConsumoPeca;
use App\Models\Item;
use App\Models\TechnicalRequest;
use App\Services\GuiasConsumos;
use Illuminate\Http\Request;

/**
 * As peças gastas num pedido: procurar no Catálogo de Peças, acrescentar, mudar a quantidade e tirar.
 * Pode o escritório e o técnico do pedido, também depois de o pedido estar concluído;
 * não se mexe nas que já estão numa guia fechada (o Excel dessa guia ficou gravado).
 */
class ConsumoPecaController extends Controller
{
    private function gere(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('admin') || $user->hasRole('administrator') || $user->hasRole('administrador'));
    }

    private function podeNoPedido(TechnicalRequest $pedido): bool
    {
        return $this->gere() || (int) $pedido->assigned_technician_id === (int) auth()->id();
    }

    private function podeNaLinha(ConsumoPeca $consumo): bool
    {
        if (!$consumo->editavel()) {
            return false;
        }

        return $consumo->technical_request_id
            ? ($consumo->pedido && $this->podeNoPedido($consumo->pedido))
            : ($this->gere() || (int) $consumo->user_id === (int) auth()->id());
    }

    /** Procurar peças no catálogo (para a caixa de pesquisa do pedido e da guia). */
    public function pesquisar(Request $request)
    {
        $texto = trim((string) $request->input('q'));
        if (mb_strlen($texto) < 2) {
            return response()->json([]);
        }

        $itens = Item::where('is_active', true)->pesquisa($texto)->orderBy('name')->limit(12)
            ->get(['id', 'reference', 'name', 'imagem_thumb_path', 'updated_at']);

        return response()->json($itens->map(fn ($i) => [
            'id' => $i->id,
            'referencia' => (string) $i->reference,
            'nome' => (string) $i->name,
            'foto' => $i->imagem_thumb_path
                ? route('backoffice.stock.items.image.thumb', $i) . '?v=' . optional($i->updated_at)->timestamp
                : null,
        ]));
    }

    public function adicionarAoPedido(Request $request, $id)
    {
        $pedido = TechnicalRequest::findOrFail($id);
        abort_unless($this->podeNoPedido($pedido), 403);

        $dados = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantidade' => ['required', 'numeric', 'min:0.01', 'max:99999'],
        ]);
        $item = Item::findOrFail($dados['item_id']);

        // A mesma peça outra vez soma à linha que já lá está (se ainda se puder mexer e não for de uma visita anterior)
        // (só numa linha que já conta para o stock: as registadas antes de 16/12 não mexem no stock)
        $existente = $pedido->consumos()->where('item_id', $item->id)->get()->first(fn ($c) => $c->editavel() && !$c->data && $c->conta_stock);
        if ($existente) {
            $existente->update(['quantidade' => $existente->quantidade + $dados['quantidade'], 'updated_by' => auth()->id()]);
        } else {
            ConsumoPeca::create([
                'technical_request_id' => $pedido->id,
                'guia_id' => GuiasConsumos::guiaParaPecaDoPedido($pedido),
                'item_id' => $item->id,
                'referencia' => (string) $item->reference,
                'descricao' => (string) $item->name,
                'quantidade' => $dados['quantidade'],
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
        }

        return $this->resposta($request, $pedido, __('Peça registada no pedido.'));
    }

    public function atualizar(Request $request, ConsumoPeca $consumo)
    {
        abort_unless($this->podeNaLinha($consumo), 403);

        $dados = $request->validate(['quantidade' => ['required', 'numeric', 'min:0.01', 'max:99999']]);
        $consumo->update(['quantidade' => $dados['quantidade'], 'updated_by' => auth()->id()]);

        return $this->resposta($request, $consumo->pedido, __('Quantidade atualizada.'));
    }

    public function apagar(Request $request, ConsumoPeca $consumo)
    {
        abort_unless($this->podeNaLinha($consumo), 403);
        $pedido = $consumo->pedido;
        $consumo->delete();

        return $this->resposta($request, $pedido, __('Peça retirada.'));
    }

    /** Na caixa do pedido responde com a lista atualizada; na página da guia, volta para trás. */
    private function resposta(Request $request, ?TechnicalRequest $pedido, string $mensagem)
    {
        // Sem stock na carrinha: gravou na mesma, mas avisa (o coordenador recebeu um alerta)
        $aviso = \App\Services\StockConsumos::$aviso;

        if ($request->expectsJson() && $pedido) {
            return response()->json(['html' => view('backoffice.technical_requests.partials.pecas_lista', [
                'pedido' => $pedido->fresh(),
                'consumos' => $pedido->consumos()->with('guia')->get(),
                'podePecas' => $this->podeNoPedido($pedido),
            ])->render(), 'aviso' => $aviso]);
        }

        $aviso ? flash($aviso)->warning()->important() : flash($mensagem)->success();

        return back();
    }
}
