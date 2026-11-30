<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreMaintenanceRecord extends Model
{
    protected $fillable = [
        'store_maintenance_id',
        'ano',
        'data_realizada',
        'user_id',
        'observacoes',
        'documento_path',
        'documento_nome',
        'created_by',
        'technical_request_id',
    ];

    protected $casts = [
        'data_realizada' => 'date',
    ];

    public function maintenance()
    {
        return $this->belongsTo(StoreMaintenance::class, 'store_maintenance_id');
    }

    /** Anexos: folhas de serviço e fotografias. */
    public function files()
    {
        return $this->hasMany(StoreMaintenanceFile::class, 'record_id')->orderBy('tipo')->orderBy('id');
    }

    public function folhas()
    {
        return $this->files()->where('tipo', 'folha');
    }

    public function fotos()
    {
        return $this->files()->where('tipo', 'foto');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** O pedido do técnico que fechou esta manutenção (se foi por aí). */
    public function technicalRequest()
    {
        return $this->belongsTo(TechnicalRequest::class)->withTrashed();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
