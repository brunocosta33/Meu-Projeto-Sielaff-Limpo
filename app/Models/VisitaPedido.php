<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uma visita em que o pedido não ficou concluído: quem lá esteve, quando, o que fez e porque é que tem de voltar. */
class VisitaPedido extends Model
{
    protected $table = 'visitas_pedido';

    protected $fillable = ['technical_request_id', 'user_id', 'data', 'trabalho', 'motivo', 'voltar_em', 'created_by'];

    protected $casts = [
        'data' => 'datetime',
        'voltar_em' => 'datetime',
    ];

    /** Porque é que é preciso voltar. */
    public const MOTIVOS = [
        'aguarda_peca' => 'Aguarda peça',
        'falta_tempo' => 'Falta de tempo',
        'sem_acesso' => 'Sem acesso à máquina ou à loja',
        'outro_tecnico' => 'Precisa de outro técnico',
        'loja_pediu' => 'A loja pediu outro dia',
        'outro' => 'Outro',
    ];

    public function pedido()
    {
        return $this->belongsTo(TechnicalRequest::class, 'technical_request_id');
    }

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function motivoLabel(): string
    {
        return __(self::MOTIVOS[$this->motivo] ?? $this->motivo);
    }
}
