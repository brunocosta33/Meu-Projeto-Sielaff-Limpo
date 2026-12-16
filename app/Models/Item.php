<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'name',
        'description',
        'warehouse_stock',
        'minimum_stock',
        'is_active',
        'imagem_path',
        'imagem_thumb_path',
        'modelos',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'modelos' => 'array',
    ];

    /**
     * Os modelos de máquina: chave => [nome completo, nome curto].
     * A chave é o que fica guardado em items.modelos; para um modelo novo basta acrescentá-lo aqui.
     */
    public const MODELOS = [
        'eco' => ['SiCompact ECO', 'ECO'],
        'sc2020' => ['SiCompact 2020', '2020'],
        'sc2020xl' => ['SiCompact 2020 XL', '2020 XL'],
        'sort' => ['Mono/DualSort', 'Mono/DualSort'],
    ];

    /** Só chaves conhecidas, pela ordem de MODELOS; null quando não fica nenhuma. */
    public static function limparModelos($lista): ?array
    {
        $lista = array_values(array_intersect(array_keys(self::MODELOS), (array) $lista));

        return $lista ?: null;
    }

    /** Os nomes curtos dos modelos desta peça (ex.: ['2020', '2020 XL']). */
    public function modelosCurtos(): array
    {
        return array_map(fn ($k) => self::MODELOS[$k][1], self::limparModelos($this->modelos) ?? []);
    }

    public function serveEmTodosOsModelos(): bool
    {
        return count(self::limparModelos($this->modelos) ?? []) === count(self::MODELOS);
    }

    /** Filtro por modelo: uma chave de MODELOS, ou 'sem' para as peças ainda sem modelo. */
    public function scopeDoModelo($query, ?string $modelo)
    {
        if ($modelo === 'sem') {
            return $query->whereNull('modelos');
        }

        return isset(self::MODELOS[$modelo]) ? $query->whereJsonContains('modelos', $modelo) : $query;
    }

    public function temImagem(): bool
    {
        return (bool) $this->imagem_path;
    }

    /**
     * Pesquisa por código, nome ou descrição.
     * - várias palavras, por qualquer ordem ("cabo motor tapete");
     * - o código com ou sem espaços, pontos ou traços ("699 705 1500" = "6997051500");
     * - sem ligar a maiúsculas nem acentos (a base de dados já compara assim).
     * Quando há texto, o código exato vem primeiro, depois os que começam por ele.
     */
    public function scopePesquisa($query, ?string $texto)
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        $codigo = "REPLACE(REPLACE(REPLACE(REPLACE(reference, ' ', ''), '.', ''), '-', ''), '/', '')";
        $compactar = fn (string $s) => preg_replace('/[\s.\-\/]+/u', '', $s);
        $like = fn (string $s) => '%' . addcslashes($s, '%_\\') . '%';
        $palavras = preg_split('/\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY);
        $tudoJunto = $compactar($texto);

        $query->where(function ($q) use ($palavras, $tudoJunto, $codigo, $compactar, $like) {
            $q->where(function ($q) use ($palavras, $codigo, $compactar, $like) {
                foreach ($palavras as $palavra) {
                    $q->where(function ($q) use ($palavra, $codigo, $compactar, $like) {
                        $q->where('reference', 'like', $like($palavra))
                            ->orWhere('name', 'like', $like($palavra))
                            ->orWhere('description', 'like', $like($palavra));
                        if (($p = $compactar($palavra)) !== '' && $p !== $palavra) {
                            $q->orWhereRaw("$codigo LIKE ?", [$like($p)]);
                        }
                    });
                }
            });
            if (mb_strlen($tudoJunto) >= 4) {
                $q->orWhereRaw("$codigo LIKE ?", [$like($tudoJunto)]);
            }
        });

        return $query->orderByRaw(
            "CASE WHEN $codigo = ? THEN 0 WHEN $codigo LIKE ? THEN 1 ELSE 2 END",
            [$tudoJunto, addcslashes($tudoJunto, '%_\\') . '%']
        );
    }

    /** Só as peças que têm stock: no armazém ou na carrinha de algum técnico. */
    public function scopeComStock($query)
    {
        return $query->where(fn ($q) => $q->where('warehouse_stock', '>', 0)
            ->orWhereHas('technicianStocks', fn ($t) => $t->where('quantity', '>', 0)));
    }

    public function technicianStocks()
    {
        return $this->hasMany(TechnicianItemStock::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
