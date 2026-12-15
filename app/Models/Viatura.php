<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Uma viatura de um técnico (matrícula e modelo); todos os meses o técnico regista os quilómetros e a checklist. */
class Viatura extends Model
{
    protected $table = 'viaturas';

    protected $fillable = ['matricula', 'modelo', 'user_id', 'ativa', 'observacoes'];

    protected $casts = ['ativa' => 'boolean'];

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function registos()
    {
        return $this->hasMany(ViaturaRegisto::class)->orderByDesc('mes');
    }

    /** O registo de um mês (dia 1 desse mês), se houver. */
    public function registoDe(Carbon $mes): ?ViaturaRegisto
    {
        return $this->registos()->whereDate('mes', $mes->copy()->startOfMonth()->toDateString())->first();
    }

    /** O último registo antes de um mês (para os quilómetros feitos e para não se poder pôr menos). */
    public function registoAntesDe(Carbon $mes): ?ViaturaRegisto
    {
        return $this->registos()->whereDate('mes', '<', $mes->copy()->startOfMonth()->toDateString())->first();
    }

    /** As viaturas ativas de um técnico. */
    public static function doTecnico(?int $userId)
    {
        return $userId ? static::where('user_id', $userId)->where('ativa', true)->orderBy('matricula')->get() : collect();
    }

    /** O utilizador tem alguma viatura em uso atribuída? (técnico ou outro colaborador) */
    public static function temViatura(?int $userId): bool
    {
        return $userId && static::where('user_id', $userId)->where('ativa', true)->exists();
    }

    /** Falta o registo deste mês a alguma viatura do técnico? (o aviso aparece a partir do dia 25) */
    public static function faltaRegistoDoMes(?int $userId): bool
    {
        if (!$userId || now()->day < 25) {
            return false;
        }
        $mes = now()->startOfMonth()->toDateString();

        return static::where('user_id', $userId)->where('ativa', true)
            ->whereDoesntHave('registos', fn ($q) => $q->whereDate('mes', $mes))
            ->exists();
    }
}
