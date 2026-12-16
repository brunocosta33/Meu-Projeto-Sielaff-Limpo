<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um técnico registou peças gastas que não tinha no stock da carrinha (no site). Ver StockConsumos. */
class AlertaStock extends Model
{
    protected $table = 'alertas_stock';

    protected $fillable = [
        'technician_id', 'item_id', 'consumo_id', 'technical_request_id', 'origem',
        'quantidade', 'tinha', 'created_by', 'visto_em', 'visto_por',
    ];

    protected $casts = ['visto_em' => 'datetime'];

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'technician_id')->withTrashed();
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function vistoPor()
    {
        return $this->belongsTo(User::class, 'visto_por')->withTrashed();
    }

    /** Quantas faltavam no stock da carrinha. */
    public function emFalta(): int
    {
        return max(0, $this->quantidade - max(0, $this->tinha));
    }

    /** Quem recebe os alertas: o coordenador (Recursos Humanos > Colaboradores, ativo). */
    public static function podeVer(?User $user): bool
    {
        return $user && HrStaff::where('user_id', $user->id)
            ->where('ativo', true)
            ->whereIn('funcao', config('hr.stock_alert_functions', ['coordenador']))
            ->exists();
    }

    /** Os alertas ainda por ver (para o número no menu). */
    public static function porVer(): int
    {
        return static::whereNull('visto_em')->count();
    }
}
