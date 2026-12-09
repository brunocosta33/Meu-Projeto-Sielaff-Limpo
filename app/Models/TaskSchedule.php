<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Task;
use App\Models\User;


class TaskSchedule extends Model
{
    protected $fillable = [
        'task_id',
        'data_limite',
        'hora_limite',
        'prioridade',
        'activa',
        'grupo',
        'repetir',
        'estado',
        'user_id',
        'description',
        'initial_date',
        'final_date',
        'time',
        'period',
        'days_of_week',
    ];


    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('estado', 'comentarios', 'data_conclusao')
            ->withTimestamps();
    }

    // App\Models\TaskSchedule.php

    protected $casts = [
        'data_limite' => 'date',
        'hora_limite' => 'datetime:H:i', // apenas se quiseres hora como objeto Carbon também
        'initial_date' => 'date',
        'final_date' => 'date',
        'days_of_week' => 'array',

    ];

    /** As tarefas deste utilizador em atraso: ativas, não concluídas por ele e com a data (limite, final ou inicial) já passada. */
    public static function atrasadasDe(User $user)
    {
        return $user->taskSchedules()->get()->filter(function (self $t) {
            $concluida = mb_strtolower((string) ($t->pivot->estado ?? '')) === mb_strtolower('Concluída');
            $data = $t->display_date;

            return $t->activa && !$concluida && $data && \Carbon\Carbon::parse($data)->endOfDay()->lt(now());
        })->values();
    }

    public function getDisplayDateAttribute()
    {
        return $this->data_limite ?: $this->final_date ?: $this->initial_date;
    }

    public function getDisplayTimeAttribute()
    {
        return $this->hora_limite ?: $this->time;
    }




}
