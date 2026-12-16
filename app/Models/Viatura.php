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

    /** A partir deste dia do mês avisa-se que falta o registo mensal (ao técnico e ao coordenador). */
    public const DIA_AVISO = 25;

    /** Falta o registo deste mês a alguma viatura do técnico? (o aviso aparece a partir do dia 25) */
    public static function faltaRegistoDoMes(?int $userId): bool
    {
        if (!$userId || now()->day < self::DIA_AVISO) {
            return false;
        }
        $mes = now()->startOfMonth()->toDateString();

        return static::where('user_id', $userId)->where('ativa', true)
            ->whereDoesntHave('registos', fn ($q) => $q->whereDate('mes', $mes))
            ->exists();
    }

    /** As viaturas em uso, atribuídas a alguém, a que ainda falta o registo deste mês (só a partir do dia 25). */
    public static function emFaltaNoMes()
    {
        if (now()->day < self::DIA_AVISO) {
            return collect();
        }
        $mes = now()->startOfMonth()->toDateString();

        return static::with('tecnico')->where('ativa', true)->whereNotNull('user_id')
            ->whereDoesntHave('registos', fn ($q) => $q->whereDate('mes', $mes))
            ->orderBy('matricula')->get();
    }

    /** Recebe o alerta das viaturas sem registo no fim do mês? (o coordenador, em Recursos Humanos > Colaboradores) */
    public static function recebeAlerta(?User $user): bool
    {
        return $user && HrStaff::where('user_id', $user->id)->where('ativo', true)
            ->whereIn('funcao', config('hr.viatura_alert_functions', ['coordenador']))->exists();
    }

    /** "Hoje é o último dia do mês" ou "Faltam N dias para o fim do mês". */
    public static function prazoDoMes(): string
    {
        $dias = (int) now()->startOfDay()->diffInDays(now()->endOfMonth()->startOfDay());

        return $dias === 0
            ? __('Hoje é o último dia do mês.')
            : trans_choice('{1} Falta :n dia para o fim do mês.|[2,*] Faltam :n dias para o fim do mês.', $dias, ['n' => $dias]);
    }
}
