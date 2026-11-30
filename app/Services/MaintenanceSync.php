<?php

namespace App\Services;

use App\Models\StoreMaintenance;
use App\Models\StoreMaintenanceFile;
use App\Models\StoreMaintenanceRecord;
use App\Models\TechnicalRequest;
use App\Models\TechnicalRequestFile;
use App\Support\RegionResolver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A ponte entre as Manutenções anuais e os pedidos dos técnicos:
 * - passar uma manutenção ao técnico cria um pedido "Manutenção" ligado a ela;
 * - fechar esse pedido (Concluído) marca a manutenção como feita, com a data, o técnico,
 *   a resolução e os anexos; reabri-lo volta a pô-la por fazer;
 * - do lado das Manutenções, "Marcar feita" e "Anular" fazem o mesmo ao pedido (no controlador).
 */
class MaintenanceSync
{
    /** Os anexos dos pedidos estão no disco público; os das manutenções, no privado. */
    private const DISCO_PEDIDOS = 'public';
    private const DISCO_MANUTENCOES = 'local';

    public const ORIGEM = 'Manutenções anuais';

    /**
     * Cria um pedido por manutenção. Salta as que já estão feitas nesse ano e as que já têm
     * um pedido aberto. Devolve quantos se criaram e quantos se saltaram (e porquê).
     */
    public static function passarAoTecnico(iterable $manutencoes, int $ano, ?int $tecnicoId, ?string $dia, ?string $observacoes): array
    {
        $resultado = ['criados' => 0, 'feitas' => 0, 'ja_passadas' => 0];
        $dia = $dia ? Carbon::parse($dia)->startOfDay() : null;

        foreach ($manutencoes as $m) {
            if (StoreMaintenanceRecord::where('store_maintenance_id', $m->id)->where('ano', $ano)->exists()) {
                $resultado['feitas']++;
                continue;
            }
            if (self::pedidoAberto($m->id, $ano)) {
                $resultado['ja_passadas']++;
                continue;
            }

            $maquinas = $m->store?->machines()->whereNull('deleted_at')->orderBy('serial_number')->get() ?? collect();
            $descricao = __('Manutenção anual :ano (:mes)', [
                'ano' => $ano,
                'mes' => Str::ucfirst($m->dueDate($ano)->translatedFormat('F')),
            ]);
            if ($maquinas->isNotEmpty()) {
                $descricao .= "\n" . __('Máquinas') . ': ' . $maquinas
                    ->map(fn ($q) => trim($q->serial_number . ' ' . ($q->descricao ?: $q->modelo)))
                    ->implode('; ');
            }

            TechnicalRequest::create([
                'store_id' => $m->store_id,
                'machine_id' => $maquinas->count() === 1 ? $maquinas->first()->id : null,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
                'assigned_technician_id' => $tecnicoId,
                'origem' => self::ORIGEM,
                'tipo_servico' => 'manutencao',
                'zona' => RegionResolver::fromStoreId($m->store_id),
                'descricao_problema' => $descricao,
                'prioridade' => 'media',
                'estado' => $dia ? 'agendado' : 'pendente',
                'observacoes' => $observacoes,
                'data_pedido' => today(),
                'data_agendamento' => $dia,
                'store_maintenance_id' => $m->id,
                'manutencao_ano' => $ano,
            ]);
            $resultado['criados']++;
        }

        return $resultado;
    }

    /** O pedido ainda por fechar de uma manutenção nesse ano, se houver. */
    public static function pedidoAberto(int $manutencaoId, int $ano): ?TechnicalRequest
    {
        return TechnicalRequest::where('store_maintenance_id', $manutencaoId)
            ->where('manutencao_ano', $ano)
            ->whereNotIn('estado', TechnicalRequest::ESTADOS_FECHADOS)
            ->latest('id')
            ->first();
    }

    /** Chamado sempre que um pedido é gravado (ver TechnicalRequest::booted). */
    public static function aoGuardarPedido(TechnicalRequest $pedido): void
    {
        if (!$pedido->store_maintenance_id || !$pedido->manutencao_ano) {
            return;
        }
        if (!$pedido->wasRecentlyCreated && !$pedido->wasChanged(['estado', 'data_resolucao', 'assigned_technician_id', 'observacoes'])) {
            return;
        }

        $pedido->estado === 'concluido' ? self::registarFeita($pedido) : self::desfazerFeita($pedido);
    }

    /** Chamado quando se anexa um ficheiro a um pedido (ver TechnicalRequestFile::booted). */
    public static function aoAnexarAoPedido(TechnicalRequestFile $ficheiro): void
    {
        $pedido = $ficheiro->technicalRequest;
        if (!$pedido?->store_maintenance_id || $pedido->estado !== 'concluido') {
            return;
        }

        $registo = StoreMaintenanceRecord::where('technical_request_id', $pedido->id)->first();
        if ($registo) {
            self::copiarAnexo($registo, $ficheiro);
        }
    }

    /** O pedido foi fechado: a manutenção desse ano fica feita, com o que o técnico registou. */
    private static function registarFeita(TechnicalRequest $pedido): void
    {
        if (!StoreMaintenance::whereKey($pedido->store_maintenance_id)->exists()) {
            return;
        }

        $registo = StoreMaintenanceRecord::where('store_maintenance_id', $pedido->store_maintenance_id)
            ->where('ano', $pedido->manutencao_ano)
            ->first();

        // Já tinha sido marcada à mão (sem este pedido): o registo que lá está é que conta
        if ($registo && (int) $registo->technical_request_id !== (int) $pedido->id) {
            return;
        }

        $feitaEm = $pedido->data_resolucao ? Carbon::parse($pedido->data_resolucao) : now();
        $dados = [
            'data_realizada' => $feitaEm->isFuture() ? today() : $feitaEm->startOfDay(),
            'user_id' => $pedido->assigned_technician_id,
            'observacoes' => Str::limit(trim((string) $pedido->observacoes), 1000, '…') ?: null,
        ];

        if ($registo) {
            $registo->update($dados);
        } else {
            $registo = StoreMaintenanceRecord::create($dados + [
                'store_maintenance_id' => $pedido->store_maintenance_id,
                'ano' => $pedido->manutencao_ano,
                'created_by' => $pedido->updated_by ?? auth()->id(),
                'technical_request_id' => $pedido->id,
            ]);
        }

        foreach ($pedido->files()->get() as $ficheiro) {
            self::copiarAnexo($registo, $ficheiro);
        }
    }

    /**
     * O pedido foi reaberto (ou cancelado): a manutenção volta a ficar por fazer.
     * Se entretanto se anexou alguma coisa diretamente nas Manutenções, o registo fica
     * (não se apaga o que não veio do pedido); só deixa de estar ligado a ele.
     */
    private static function desfazerFeita(TechnicalRequest $pedido): void
    {
        $registo = StoreMaintenanceRecord::with('files')->where('technical_request_id', $pedido->id)->first();
        if (!$registo) {
            return;
        }

        $copias = $registo->files->whereNotNull('technical_request_file_id');
        foreach ($copias as $copia) {
            Storage::disk(self::DISCO_MANUTENCOES)->delete(array_filter([$copia->path, $copia->thumb_path]));
            $copia->delete();
        }

        if ($registo->files->count() > $copias->count()) {
            $registo->update(['technical_request_id' => null]);
        } else {
            $registo->delete();
        }
    }

    /** Copia um anexo do pedido para a manutenção (folha de serviço, ou fotografia se for imagem). */
    private static function copiarAnexo(StoreMaintenanceRecord $registo, TechnicalRequestFile $ficheiro): void
    {
        if (StoreMaintenanceFile::where('record_id', $registo->id)->where('technical_request_file_id', $ficheiro->id)->exists()) {
            return;
        }
        if (!$ficheiro->file_path || !Storage::disk(self::DISCO_PEDIDOS)->exists($ficheiro->file_path)) {
            return;
        }

        $extensao = strtolower(pathinfo($ficheiro->file_name ?: $ficheiro->file_path, PATHINFO_EXTENSION));
        $destino = 'maintenance_files/' . Str::random(40) . ($extensao ? '.' . $extensao : '');
        Storage::disk(self::DISCO_MANUTENCOES)->put($destino, Storage::disk(self::DISCO_PEDIDOS)->get($ficheiro->file_path));

        StoreMaintenanceFile::create([
            'record_id' => $registo->id,
            'tipo' => $ficheiro->isImage() ? 'foto' : 'folha',
            'path' => $destino,
            'thumb_path' => self::miniatura($destino),
            'nome' => $ficheiro->file_name ?: basename($ficheiro->file_path),
            'tamanho' => Storage::disk(self::DISCO_MANUTENCOES)->size($destino),
            'created_by' => auth()->id(),
            'technical_request_file_id' => $ficheiro->id,
        ]);
    }

    /**
     * Miniatura de 320px para as fotografias, para a lista não puxar imagens de 5 MB.
     * Só para o que o GD sabe ler: um HEIC do iPhone fica sem miniatura e mostra o ícone.
     */
    public static function miniatura(string $caminho): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $origem = Storage::disk(self::DISCO_MANUTENCOES)->path($caminho);
        $info = @getimagesize($origem);

        if (!$info) {
            return null;
        }

        $imagem = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($origem),
            IMAGETYPE_PNG => @imagecreatefrompng($origem),
            IMAGETYPE_WEBP => @imagecreatefromwebp($origem),
            IMAGETYPE_GIF => @imagecreatefromgif($origem),
            default => null,
        };

        if (!$imagem) {
            return null;
        }

        $lado = 320;
        $escala = min(1, $lado / max($info[0], $info[1]));
        $mini = imagescale($imagem, max(1, (int) round($info[0] * $escala)), max(1, (int) round($info[1] * $escala)));
        imagedestroy($imagem);

        if (!$mini) {
            return null;
        }

        // Fundo branco: um PNG transparente reduzido a JPEG ficaria preto
        $fundo = imagecreatetruecolor(imagesx($mini), imagesy($mini));
        imagefill($fundo, 0, 0, imagecolorallocate($fundo, 255, 255, 255));
        imagecopy($fundo, $mini, 0, 0, 0, 0, imagesx($mini), imagesy($mini));
        imagedestroy($mini);

        $destino = 'maintenance_files/thumbs/' . pathinfo($caminho, PATHINFO_FILENAME) . '.jpg';
        Storage::disk(self::DISCO_MANUTENCOES)->makeDirectory('maintenance_files/thumbs');

        ob_start();
        imagejpeg($fundo, null, 72);
        $conteudo = ob_get_clean();
        imagedestroy($fundo);

        Storage::disk(self::DISCO_MANUTENCOES)->put($destino, $conteudo);

        return $destino;
    }
}
