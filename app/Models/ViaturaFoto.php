<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uma fotografia de um registo mensal (de um ponto da checklist com problema, ou da anomalia). */
class ViaturaFoto extends Model
{
    protected $table = 'viatura_fotos';

    protected $fillable = ['registo_id', 'ponto', 'path', 'thumb_path', 'nome'];

    public function registo()
    {
        return $this->belongsTo(ViaturaRegisto::class, 'registo_id');
    }
}
