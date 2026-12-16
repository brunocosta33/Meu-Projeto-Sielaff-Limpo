<?php

namespace App\Services;

use App\Models\ConsumoPeca;
use App\Models\Guia;
use App\Models\GuiaFicheiro;
use App\Models\TechnicalRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * As regras das guias:
 * - as peças de um pedido entram na guia aberta do técnico quando o pedido é concluído
 *   (e saem se for reaberto, a não ser que a guia já tenha fechado);
 * - uma peça acrescentada a um pedido já concluído entra logo na guia aberta;
 * - ao criar uma guia nova para um técnico, a anterior fecha e o Excel dela fica gravado como está;
 *   as peças dele que ainda não estavam em nenhuma guia passam para a nova.
 */
class GuiasConsumos
{
    public const DISCO = 'local';

    /** Chamado sempre que um pedido é gravado (ver TechnicalRequest::booted). */
    public static function aoGuardarPedido(TechnicalRequest $pedido): void
    {
        if (!$pedido->wasRecentlyCreated && !$pedido->wasChanged(['estado', 'assigned_technician_id'])) {
            return;
        }
        if (!ConsumoPeca::where('technical_request_id', $pedido->id)->exists()) {
            return;
        }
        if ($pedido->wasChanged('assigned_technician_id')) {
            // Peças registadas quando o pedido ainda não tinha técnico: saem agora do stock do técnico atribuído
            ConsumoPeca::where('technical_request_id', $pedido->id)->where('conta_stock', true)->whereNull('stock_movement_id')
                ->get()->each(fn ($consumo) => StockConsumos::acertar($consumo));
        }

        $abertas = Guia::whereNull('fechada_em');

        if ($pedido->estado === 'concluido') {
            // As que ainda não têm guia, e as que estavam na guia aberta de outro técnico (mudou o técnico)
            $guia = Guia::abertaDe($pedido->assigned_technician_id);
            ConsumoPeca::where('technical_request_id', $pedido->id)
                ->where(fn ($q) => $q->whereNull('guia_id')
                    ->orWhereIn('guia_id', (clone $abertas)->where('user_id', '!=', (int) $pedido->assigned_technician_id)->select('id')))
                ->update(['guia_id' => $guia?->id]);
        } else {
            // Reaberto (ou cancelado): saem da guia aberta; numa guia fechada ficam, que o Excel dela está gravado.
            // As gastas numa visita (têm a data da visita) também ficam: saíram do stock nesse dia.
            ConsumoPeca::where('technical_request_id', $pedido->id)
                ->whereNull('data')
                ->whereIn('guia_id', (clone $abertas)->select('id'))
                ->update(['guia_id' => null]);
        }
    }

    /** A guia de uma peça acrescentada a um pedido: a aberta do técnico, se o pedido já estiver concluído. */
    public static function guiaParaPecaDoPedido(TechnicalRequest $pedido): ?int
    {
        return $pedido->estado === 'concluido'
            ? Guia::abertaDe($pedido->assigned_technician_id)?->id
            : null;
    }

    /**
     * Uma visita sem concluir: as peças do pedido que ainda não estão em nenhuma guia foram gastas nessa visita.
     * Ficam com a data da visita, a loja e o técnico, e entram já na guia aberta dele (se houver).
     */
    public static function aoRegistarVisita(TechnicalRequest $pedido, int $tecnicoId, \DateTimeInterface $quando): void
    {
        ConsumoPeca::where('technical_request_id', $pedido->id)
            ->whereNull('guia_id')
            ->whereNull('data')
            ->update([
                'data' => $quando,
                'store_id' => $pedido->store_id,
                'user_id' => $tecnicoId,
                'guia_id' => Guia::abertaDe($tecnicoId)?->id,
            ]);
    }

    /** Guia nova para um técnico: fecha a que estava aberta e traz as peças dele que estavam sem guia. */
    public static function abrirGuia(array $dados, array $pdfs): Guia
    {
        return DB::transaction(function () use ($dados, $pdfs) {
            foreach (Guia::where('user_id', $dados['user_id'])->whereNull('fechada_em')->get() as $anterior) {
                self::fecharGuia($anterior);
            }

            $guia = Guia::create($dados + ['created_by' => auth()->id()]);
            foreach ($pdfs as $pdf) {
                self::guardarFicheiro($guia, $pdf);
            }

            // As dele que ainda não estavam em nenhuma guia: de pedidos concluídos, de visitas e as postas à mão
            ConsumoPeca::whereNull('guia_id')
                ->where(fn ($q) => $q
                    ->whereIn('technical_request_id', TechnicalRequest::where('estado', 'concluido')
                        ->where('assigned_technician_id', $guia->user_id)->select('id'))
                    ->orWhere(fn ($m) => $m->whereNotNull('data')->where('user_id', $guia->user_id)))
                ->update(['guia_id' => $guia->id]);

            return $guia;
        });
    }

    /**
     * Fecha uma guia e grava o Excel tal como está agora: fica assim, para sempre. As linhas dos pedidos
     * guardam a data, a loja e o técnico, para a guia não mudar se depois o pedido for reaberto.
     */
    public static function fecharGuia(Guia $guia): void
    {
        foreach ($guia->consumos()->with('pedido')->get() as $consumo) {
            if ($consumo->technical_request_id && $consumo->pedido) {
                $consumo->forceFill([
                    'data' => $consumo->data ?? $consumo->pedido->data_resolucao,
                    'store_id' => $consumo->store_id ?? $consumo->pedido->store_id,
                    'user_id' => $consumo->user_id ?? $consumo->pedido->assigned_technician_id,
                ])->saveQuietly();
            }
        }

        $caminho = 'guias/excel/' . $guia->id . '-' . (Str::slug($guia->codigo) ?: 'guia') . '.xlsx';
        Storage::disk(self::DISCO)->put($caminho, SaidasDeStockExcel::gerar($guia));

        $guia->forceFill(['fechada_em' => now(), 'excel_path' => $caminho])->save();
    }

    public static function guardarFicheiro(Guia $guia, UploadedFile $ficheiro): GuiaFicheiro
    {
        $caminho = $ficheiro->storeAs('guias/pdf', Str::random(40) . '.' . strtolower($ficheiro->getClientOriginalExtension() ?: 'pdf'), self::DISCO);

        return $guia->ficheiros()->create([
            'path' => $caminho,
            'nome' => $ficheiro->getClientOriginalName(),
            'tamanho' => $ficheiro->getSize() ?: 0,
            'created_by' => auth()->id(),
        ]);
    }
}
