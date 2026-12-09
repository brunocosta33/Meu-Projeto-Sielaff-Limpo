<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Installation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'store_id',
        'team_id',
        'scheduled_date',
        'scheduled_time',
        'tipo_servico',
        'status',
        'observacoes',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class)->withTrashed(); // o histórico mantém a loja mesmo depois de apagada
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

     public function pdfs()
    {
        return $this->hasMany(InstallationPdf::class);
    }

    /** Documentos da pré-visita (com um, a pré-visita está feita). */
    public function preVisitaPdfs()
    {
        return $this->hasMany(InstallationPdf::class)->where('tipo', InstallationPdf::TIPO_PRE_VISITA);
    }
}
