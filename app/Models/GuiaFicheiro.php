<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um PDF de uma guia (a guia de transporte que o técnico leva na viatura). */
class GuiaFicheiro extends Model
{
    protected $table = 'guia_ficheiros';

    protected $fillable = ['guia_id', 'path', 'nome', 'tamanho', 'created_by'];

    public function guia()
    {
        return $this->belongsTo(Guia::class);
    }

    public function tamanhoLegivel(): string
    {
        $bytes = (int) $this->tamanho;

        if ($bytes <= 0) {
            return '';
        }

        return $bytes >= 1048576
            ? round($bytes / 1048576, 1) . ' MB'
            : max(1, round($bytes / 1024)) . ' KB';
    }
}
