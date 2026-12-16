<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Uma peça gasta: num pedido (a loja, o técnico e a data vêm do pedido) ou posta à mão numa guia.
 * Guarda a referência e o nome como estavam no catálogo, para o registo não mudar depois.
 */
class ConsumoPeca extends Model
{
    protected $table = 'consumos_pecas';

    protected $fillable = [
        'technical_request_id', 'guia_id', 'item_id', 'referencia', 'descricao', 'quantidade',
        'user_id', 'store_id', 'data', 'created_by', 'updated_by', 'conta_stock', 'stock_movement_id',
    ];

    protected $casts = [
        'quantidade' => 'decimal:2',
        'data' => 'datetime',
        'conta_stock' => 'boolean',
    ];

    /**
     * As peças registadas daqui para a frente saem do stock do técnico (ver StockConsumos);
     * as que já estavam registadas antes não mexem no stock. Sem stock no site, não deixa gravar.
     */
    protected static function booted(): void
    {
        static::saving(function (ConsumoPeca $consumo) {
            if (!$consumo->exists) {
                $consumo->conta_stock = true;
            }
            \App\Services\StockConsumos::verificar($consumo);
        });
        static::saved(fn (ConsumoPeca $consumo) => \App\Services\StockConsumos::acertar($consumo));
        static::deleted(fn (ConsumoPeca $consumo) => \App\Services\StockConsumos::desfazer($consumo));
    }

    public function pedido()
    {
        return $this->belongsTo(TechnicalRequest::class, 'technical_request_id');
    }

    public function guia()
    {
        return $this->belongsTo(Guia::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function loja()
    {
        return $this->belongsTo(Store::class, 'store_id')->withTrashed();
    }

    /**
     * A data da saída: a que se pôs à mão (ou a que ficou gravada quando a guia fechou);
     * senão, a da resolução do pedido.
     */
    public function dataSaida(): ?\Illuminate\Support\Carbon
    {
        $data = $this->data ?? ($this->technical_request_id ? $this->pedido?->data_resolucao : null);

        return $data ? \Illuminate\Support\Carbon::parse($data) : null;
    }

    /** A loja: a escolhida à mão (ou gravada quando a guia fechou); senão, a do pedido. */
    public function lojaSaida(): ?Store
    {
        return $this->store_id ? $this->loja : $this->pedido?->store;
    }

    /** O técnico: o da linha posta à mão (ou gravado quando a guia fechou); senão, o do pedido. */
    public function tecnicoId(): ?int
    {
        return $this->user_id ?? $this->pedido?->assigned_technician_id;
    }

    /** 2 e não 2,00; 1,5 fica 1,5. */
    public function quantidadeLegivel(): string
    {
        $q = (float) $this->quantidade;

        return floor($q) == $q
            ? (string) (int) $q
            : rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ',');
    }

    /** Ainda se pode mexer? Não, se está numa guia fechada (o Excel dessa guia ficou gravado). */
    public function editavel(): bool
    {
        return !$this->guia_id || ($this->guia && $this->guia->isAberta());
    }
}
