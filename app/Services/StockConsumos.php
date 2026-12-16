<?php

namespace App\Services;

use App\Models\ConsumoPeca;
use App\Models\StockMovement;
use App\Models\TechnicianItemStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * As peças gastas (nos pedidos e as postas à mão nas guias) saem do stock do técnico.
 *
 * Cada linha tem no máximo um movimento "Consumido", e é ele que diz quanto saiu e de quem
 * (o técnico fica o mesmo, mesmo que o pedido passe para outro). Mudar a quantidade acerta o stock
 * e apagar a linha devolve as peças.
 * Só contam as linhas registadas depois de isto existir (conta_stock); as antigas não mexem no stock.
 * O técnico não pode registar mais do que tem no stock do site: dá erro e não grava (o stock nunca fica negativo).
 */
class StockConsumos
{
    /** O que devia ter saído do stock por esta linha: [técnico, peça, quantidade], ou null. */
    private static function devido(ConsumoPeca $consumo, ?StockMovement $movimento): ?array
    {
        if (!$consumo->conta_stock || !$consumo->item_id) {
            return null;
        }
        // Depois de sair do stock de um técnico, a linha fica dele
        $tecnico = $movimento ? (int) $movimento->technician_id : $consumo->tecnicoId();
        // O stock conta peças inteiras: meia peça gasta já não volta para a carrinha
        $quantidade = (int) ceil(round((float) $consumo->quantidade, 2));

        return $tecnico && $quantidade > 0 ? [(int) $tecnico, (int) $consumo->item_id, $quantidade] : null;
    }

    /** Antes de gravar uma linha: o técnico tem de ter a peça no stock (o que já saiu por esta linha conta como dele). */
    public static function verificar(ConsumoPeca $consumo): void
    {
        $movimento = $consumo->stock_movement_id ? StockMovement::find($consumo->stock_movement_id) : null;
        $devido = self::devido($consumo, $movimento);
        if (!$devido) {
            return;
        }

        [$tecnico, $item, $quantidade] = $devido;
        $jaSaiu = $movimento && (int) $movimento->technician_id === $tecnico && (int) $movimento->item_id === $item ? (int) $movimento->quantity : 0;
        $tem = max(0, (int) TechnicianItemStock::where('technician_id', $tecnico)->where('item_id', $item)->value('quantity'));
        if ($quantidade <= $tem + $jaSaiu) {
            return;
        }

        $proprio = (int) auth()->id() === $tecnico;
        $nome = User::withTrashed()->find($tecnico)?->name;
        throw ValidationException::withMessages(['quantidade' => $tem <= 0
            ? ($proprio ? __('Não tem esta peça no seu stock.') : __(':nome não tem esta peça no stock.', ['nome' => $nome]))
            : ($proprio ? __('Só tem :n desta peça no seu stock.', ['n' => $tem]) : __(':nome só tem :n desta peça no stock.', ['nome' => $nome, 'n' => $tem]))]);
    }

    /** Depois de gravar uma linha: tira do stock o que falta tirar (ou devolve o que já não se gastou). */
    public static function acertar(ConsumoPeca $consumo): void
    {
        DB::transaction(function () use ($consumo) {
            $movimento = $consumo->stock_movement_id ? StockMovement::find($consumo->stock_movement_id) : null;
            $devido = self::devido($consumo, $movimento);
            $feito = $movimento ? [(int) $movimento->technician_id, (int) $movimento->item_id, (int) $movimento->quantity] : null;

            if ($devido === $feito) {
                return;
            }
            if ($movimento) {
                self::mexer((int) $movimento->technician_id, (int) $movimento->item_id, (int) $movimento->quantity);
            }

            if ($devido) {
                [$tecnico, $item, $quantidade] = $devido;
                self::mexer($tecnico, $item, -$quantidade);
                $dados = self::movimento($consumo, $tecnico, $item, $quantidade);
                if ($movimento) {
                    $movimento->update($dados);
                } else {
                    $movimento = StockMovement::create($dados + ['created_by' => auth()->id()]);
                }
            } elseif ($movimento) {
                $movimento->delete();
                $movimento = null;
            }

            if ((int) $consumo->stock_movement_id !== (int) $movimento?->id) {
                $consumo->stock_movement_id = $movimento?->id;
                $consumo->saveQuietly();
            }
        });
    }

    /** Linha apagada: as peças voltam ao stock de quem as tinha gasto. */
    public static function desfazer(ConsumoPeca $consumo): void
    {
        if (!$consumo->stock_movement_id) {
            return;
        }

        DB::transaction(function () use ($consumo) {
            if ($movimento = StockMovement::find($consumo->stock_movement_id)) {
                self::mexer((int) $movimento->technician_id, (int) $movimento->item_id, (int) $movimento->quantity);
                $movimento->delete();
            }
        });
    }

    /** Soma (ou tira, se negativo) ao stock do técnico; a linha a zero desaparece, como no resto do Stock. */
    private static function mexer(int $tecnico, int $item, int $delta): void
    {
        if ($delta === 0) {
            return;
        }

        $linha = TechnicianItemStock::where('technician_id', $tecnico)->where('item_id', $item)->lockForUpdate()->first();
        $novo = (int) ($linha->quantity ?? 0) + $delta;

        if ($linha) {
            $novo === 0 ? $linha->delete() : $linha->update(['quantity' => $novo]);
        } elseif ($novo !== 0) {
            TechnicianItemStock::create(['technician_id' => $tecnico, 'item_id' => $item, 'quantity' => $novo]);
        }
    }

    private static function movimento(ConsumoPeca $consumo, int $tecnico, int $item, int $quantidade): array
    {
        $pedido = $consumo->pedido;
        $loja = $consumo->lojaSaida();
        $onde = $loja ? trim(($loja->codigo_loja ? $loja->codigo_loja . ' - ' : '') . $loja->nome_loja) : null;
        $origem = $pedido ? __('Pedido') . ' #' . $pedido->id : ($consumo->guia ? __('Guia') . ' ' . $consumo->guia->codigo : null);
        $nome = User::withTrashed()->find($tecnico);

        return [
            'item_id' => $item,
            'part_id' => $item,
            'technician_id' => $tecnico,
            'machine_id' => $pedido?->machine_id,
            'movement_type' => 'consumed',
            'quantity' => $quantidade,
            'source' => $nome ? ($nome->name ?: $nome->email) : null,
            'destination' => implode(' · ', array_filter([$onde, $origem])) ?: null,
            'notes' => $origem,
            'moved_at' => $consumo->dataSaida() ?? now(),
        ];
    }
}
