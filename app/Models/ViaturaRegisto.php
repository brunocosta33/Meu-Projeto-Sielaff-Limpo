<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O registo mensal de uma viatura: os quilómetros totais, a checklist e alguma anomalia a reportar. */
class ViaturaRegisto extends Model
{
    protected $table = 'viatura_registos';

    protected $fillable = ['viatura_id', 'mes', 'km', 'checklist', 'anomalia', 'foto_km_path', 'foto_km_thumb', 'user_id'];

    protected $casts = [
        'mes' => 'date',
        'km' => 'integer',
        'checklist' => 'array',
    ];

    /** Os pontos da checklist: o nome e o que se verifica. */
    public const PONTOS = [
        'pneus' => ['Pneus', 'desgaste e pressão'],
        'danos' => ['Danos exteriores', 'riscos, amolgadelas, vidros'],
        'luzes' => ['Luzes', 'faróis, piscas, travões'],
        'painel' => ['Avisos no painel e níveis', 'óleo, água'],
    ];

    public function viatura()
    {
        return $this->belongsTo(Viatura::class);
    }

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function fotos()
    {
        return $this->hasMany(ViaturaFoto::class, 'registo_id')->orderBy('id');
    }

    public function pontoOk(string $ponto): bool
    {
        return (bool) ($this->checklist[$ponto]['ok'] ?? true);
    }

    public function pontoNota(string $ponto): ?string
    {
        return $this->checklist[$ponto]['nota'] ?? null;
    }

    /** Os pontos com problema (e a anomalia, se houver): para os avisos a vermelho. */
    public function problemas(): array
    {
        $lista = [];
        foreach (self::PONTOS as $ponto => [$nome]) {
            if (!$this->pontoOk($ponto)) {
                $lista[$ponto] = __($nome) . ($this->pontoNota($ponto) ? ': ' . $this->pontoNota($ponto) : '');
            }
        }

        return $lista;
    }

    public function temProblemas(): bool
    {
        return (bool) $this->problemas() || filled($this->anomalia);
    }
}
