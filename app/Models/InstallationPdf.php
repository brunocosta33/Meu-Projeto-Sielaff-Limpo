<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstallationPdf extends Model
{
    protected $fillable = [
        'installation_id',
        'file_path',
        'file_name',
        'tipo',
    ];

    public const TIPO_PRE_VISITA = 'pre_visita';

    /** O documento da pré-visita (anexá-lo fecha a pré-visita). */
    public function isPreVisita(): bool
    {
        return $this->tipo === self::TIPO_PRE_VISITA;
    }

    public function installation()
    {
        return $this->belongsTo(Installation::class);
    }

    public function isImage(): bool
    {
        return in_array(strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    public function isPdf(): bool
    {
        return strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION)) === 'pdf';
    }
}
