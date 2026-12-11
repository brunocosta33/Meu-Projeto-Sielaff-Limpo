<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Uma guia de um técnico: o PDF (um ou mais) e o Excel "Saída de stock" com as peças que ele gastou.
 * Cada técnico tem uma guia aberta; ao criar a seguinte, esta fecha e o Excel dela fica gravado.
 */
class Guia extends Model
{
    protected $table = 'guias';

    protected $fillable = ['user_id', 'codigo', 'viatura', 'observacoes', 'fechada_em', 'excel_path', 'created_by'];

    protected $casts = [
        'fechada_em' => 'datetime',
    ];

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function ficheiros()
    {
        return $this->hasMany(GuiaFicheiro::class)->orderBy('id');
    }

    public function consumos()
    {
        return $this->hasMany(ConsumoPeca::class);
    }

    public function isAberta(): bool
    {
        return $this->fechada_em === null;
    }

    /** A guia aberta de um técnico (a que recebe as peças que ele gasta), se houver. */
    public static function abertaDe(?int $userId): ?self
    {
        return $userId
            ? static::where('user_id', $userId)->whereNull('fechada_em')->latest('id')->first()
            : null;
    }

    /** O nome da folha do Excel: o código, sem o que o Excel não aceita (e com 31 letras no máximo). */
    public function nomeFolha(): string
    {
        $nome = trim(preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $this->codigo));

        return Str::limit($nome !== '' ? $nome : 'Guia', 31, '');
    }

    /** O nome do ficheiro, como o impresso: "Imp 002 Saídas de stock <técnico> - <guia>.xlsx". */
    public function nomeFicheiroExcel(): string
    {
        $nome = 'Imp 002 Saídas de stock ' . ($this->tecnico->name ?? '') . ' - ' . $this->codigo;

        return trim(preg_replace('/[\\\\\/:\*\?"<>\|]+/', ' ', $nome)) . '.xlsx';
    }
}
