<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Store;
use App\Models\Machine;
use App\Models\User;
use App\Models\TechnicalRequestMachine;
use App\Models\TechnicalRequestFile;

class TechnicalRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'machine_id',
        'created_by',
        'updated_by',
        'assigned_technician_id',
        'origem',
        'tipo_servico',
        'zona',
        'descricao_problema',
        'prioridade',
        'estado',
        'observacoes',
        'data_pedido',
        'data_resolucao',
        'data_agendamento', 
        'store_maintenance_id',
        'manutencao_ano',
        'tipo_avaria',
        'estado_limpeza',
        'os_cliente',
        'call_cliente',
        'contacto_nome',
        'contacto_telefone',
    ];

    /**
     * A categoria do problema, para se poder analisar os pedidos: escolhe-se ao abrir o pedido
     * e o técnico confirma ou corrige ao fechar. Opcional.
     */
    public const TIPOS_AVARIA = [
        'reconhecimento' => 'Reconhecimento (scanner, garrafas ou latas rejeitadas)',
        'encravamento' => 'Encravamento / bloqueio',
        'compactador' => 'Compactador',
        'contentores' => 'Contentores / sorter',
        'sensores' => 'Sensores / circuito de segurança',
        'impressora' => 'Impressora / talões',
        'comunicacao' => 'Comunicação / offline',
        'software' => 'Software / configuração',
        'eletrica' => 'Elétrica / eletrónica (não liga, placas)',
        'porta' => 'Porta / fechadura',
        'limpeza' => 'Limpeza / sujidade',
        'mau_uso' => 'Mau uso / vandalismo',
        'sem_avaria' => 'Sem avaria encontrada',
        'outro' => 'Outro',
    ];

    /**
     * Por onde chegou o pedido (a "Origem"). Guarda-se o texto; os pedidos antigos podem ter outro
     * (às vezes o nome de quem ligou), que se mantém. A pessoa fica no contacto na loja.
     */
    public const ORIGENS = [
        'Hotline' => 'Hotline (telefone)',
        'Email' => 'Email',
        'Portal do cliente' => 'Portal do cliente',
        'Técnico no local' => 'Técnico no local',
        'Manutenções anuais' => 'Manutenção anual',
        'Outro' => 'Outro',
    ];

    /** O estado de limpeza da máquina ao fechar o pedido, de 1 (muito mau) a 5 (muito bom). Opcional. */
    public const ESTADOS_LIMPEZA = [
        1 => 'Muito mau',
        2 => 'Mau',
        3 => 'Normal',
        4 => 'Bom',
        5 => 'Muito bom',
    ];

    protected $casts = [
        'data_pedido' => 'date',
        'data_resolucao' => 'datetime',
        'data_agendamento' => 'datetime',
        'estado_limpeza' => 'integer',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed(); // o histórico mantém a loja mesmo depois de apagada
    }

    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignedTechnician()
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function assignedPersonLabel(): string
    {
        if (!$this->assignedTechnician) {
            return __('Por atribuir');
        }

        return $this->assignedTechnician->name ?: $this->assignedTechnician->email;
    }

    public function assignedPersonTypeLabel(): string
    {
        if (!$this->assignedTechnician) {
            return __('Responsável');
        }

        return $this->assignedTechnician->hasRole('admin')
            || $this->assignedTechnician->hasRole('administrator')
            || $this->assignedTechnician->hasRole('administrador')
                ? __('Pessoa')
                : __('Técnico');
    }

    /** Estados que já não pedem nada ao técnico. */
    public const ESTADOS_FECHADOS = ['concluido', 'cancelado'];

    /**
     * O que o técnico tem à frente: tudo o que está marcado para hoje, mais o que ficou
     * marcado para dias anteriores e ainda não foi fechado.
     */
    public function scopeDeHojeOuPorFechar($query)
    {
        return $query->whereNotNull('data_agendamento')->where(function ($q) {
            $q->whereDate('data_agendamento', today())
                ->orWhere(fn ($antigos) => $antigos
                    ->whereDate('data_agendamento', '<', today())
                    ->whereNotIn('estado', self::ESTADOS_FECHADOS));
        });
    }

    /**
     * O que aparece no quadro da semana entre duas datas: o que está marcado para esses dias
     * (aberto ou já concluído) e, dos concluídos que ficaram sem dia marcado (fechados antes
     * de o dia se manter ao concluir), os que foram fechados nesses dias por um técnico.
     */
    public function scopeDoQuadroEntre($query, $inicio, $fim)
    {
        return $query->where(fn ($q) => $q
            ->whereBetween('data_agendamento', [$inicio, $fim])
            ->orWhere(fn ($f) => $f
                ->whereNull('data_agendamento')
                ->where('estado', 'concluido')
                ->whereNotNull('assigned_technician_id')
                ->whereBetween('data_resolucao', [$inicio, $fim])));
    }

    /** O dia em que o pedido aparece no quadro: o marcado ou, se não houver, o do fecho. */
    public function diaNoQuadro(): ?\Illuminate\Support\Carbon
    {
        $dia = $this->data_agendamento ?? $this->data_resolucao;

        return $dia ? \Illuminate\Support\Carbon::parse($dia) : null;
    }

    public function isConcluido(): bool
    {
        return $this->estado === 'concluido';
    }

    /** Ficou marcado para um dia que já passou e ainda não foi fechado? */
    public function ficouPorFechar(): bool
    {
        return $this->data_agendamento
            && \Illuminate\Support\Carbon::parse($this->data_agendamento)->lt(today())
            && !in_array($this->estado, self::ESTADOS_FECHADOS, true);
    }

    public function machines()
    {
        return $this->hasMany(TechnicalRequestMachine::class, 'technical_request_id');
    }

    /** As visitas em que não ficou concluído (o técnico esteve lá e tem de voltar). */
    public function visitas()
    {
        return $this->hasMany(VisitaPedido::class, 'technical_request_id')->orderBy('data')->orderBy('id');
    }

    public function ultimaVisita()
    {
        return $this->hasOne(VisitaPedido::class, 'technical_request_id')->latestOfMany('data');
    }

    /** As peças gastas neste pedido (só registo: não mexe no stock). */
    public function consumos()
    {
        return $this->hasMany(ConsumoPeca::class, 'technical_request_id')->orderBy('id');
    }

    public function files()
    {
        return $this->hasMany(TechnicalRequestFile::class);
    }

    /** A manutenção anual que este pedido vai fazer (só nos pedidos criados a partir das Manutenções). */
    public function storeMaintenance()
    {
        return $this->belongsTo(StoreMaintenance::class);
    }

    public function isManutencaoAnual(): bool
    {
        return (bool) $this->store_maintenance_id;
    }

    protected static function booted(): void
    {
        // Ao fechar (ou reabrir) um pedido de manutenção anual, as Manutenções acompanham
        static::saved(fn (TechnicalRequest $pedido) => \App\Services\MaintenanceSync::aoGuardarPedido($pedido));
        // Ao fechar (ou reabrir) um pedido, as peças gastas entram (ou saem) da guia do técnico
        static::saved(fn (TechnicalRequest $pedido) => \App\Services\GuiasConsumos::aoGuardarPedido($pedido));
    }
}
