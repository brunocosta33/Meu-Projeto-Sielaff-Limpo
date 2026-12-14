<?php

namespace App\Http\Controllers;

use App\Models\TechnicalRequest;
use App\Models\VisitaPedido;
use App\Services\GuiasConsumos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * "Estive lá, falta voltar": o técnico (ou o escritório) regista a visita em que o pedido não ficou concluído.
 * O pedido fica "Aguarda Peça", "Agendado" para o dia de voltar, ou "Pendente" para o escritório agendar;
 * as peças já gastas nessa visita entram logo na guia do técnico.
 */
class VisitaPedidoController extends Controller
{
    private function gere(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('admin') || $user->hasRole('administrator') || $user->hasRole('administrador'));
    }

    public function store(Request $request, $id)
    {
        $pedido = TechnicalRequest::findOrFail($id);
        abort_unless($this->gere() || (int) $pedido->assigned_technician_id === (int) auth()->id(), 403);
        abort_if(in_array($pedido->estado, TechnicalRequest::ESTADOS_FECHADOS, true), 422, __('Este pedido já está fechado.'));

        $dados = $request->validate([
            'trabalho' => ['required', 'string', 'max:2000'],
            'motivo' => ['required', 'in:' . implode(',', array_keys(VisitaPedido::MOTIVOS))],
            'data' => ['nullable', 'date'],
            'voltar_em' => ['nullable', 'date'],
        ], [
            'trabalho.required' => __('Escreva o que foi feito nesta visita.'),
            'motivo.required' => __('Escolha porque é que é preciso voltar.'),
        ]);

        $quando = !empty($dados['data']) ? Carbon::parse($dados['data']) : now();
        // Quem lá esteve: o técnico que regista; se for o escritório, o técnico do pedido
        $tecnicoId = $this->gere() ? ($pedido->assigned_technician_id ?: auth()->id()) : auth()->id();

        VisitaPedido::create([
            'technical_request_id' => $pedido->id,
            'user_id' => $tecnicoId,
            'data' => $quando,
            'trabalho' => $dados['trabalho'],
            'motivo' => $dados['motivo'],
            'voltar_em' => $dados['voltar_em'] ?? null,
            'created_by' => auth()->id(),
        ]);

        // As peças já gastas nesta visita: entram na guia com a data da visita
        GuiasConsumos::aoRegistarVisita($pedido, (int) $tecnicoId, $quando);

        // O estado do pedido: com dia para voltar fica agendado; sem dia, aguarda peça ou pendente
        $estado = !empty($dados['voltar_em']) ? 'agendado' : ($dados['motivo'] === 'aguarda_peca' ? 'aguarda_peca' : 'pendente');
        $pedido->fill([
            'estado' => $estado,
            'data_agendamento' => $estado === 'agendado' ? Carbon::parse($dados['voltar_em']) : null,
            'data_resolucao' => null,
            'updated_by' => auth()->id(),
        ])->save();

        $numero = $pedido->visitas()->count();
        flash(__(':n.ª visita registada. O pedido ficou «:estado».', [
            'n' => $numero,
            'estado' => __(TechnicalRequestController::STATUSES[$estado] ?? $estado),
        ]))->success();

        return redirect()->route('backoffice.technical_requests.show', $pedido->id);
    }
}
