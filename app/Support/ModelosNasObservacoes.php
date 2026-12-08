<?php

namespace App\Support;

use App\Models\Item;
use Illuminate\Support\HtmlString;

/**
 * Procura no nome e na descrição de uma peça os modelos de máquina que lá foram escritos à mão
 * ("Sicompact 2020", "2020 XL", "ECO", "Mono/DualSort", "todos os modelos"...).
 * Só serve para sugerir: quem gere o catálogo vê o texto realçado e confirma antes de aplicar.
 */
class ModelosNasObservacoes
{
    /** chave de Item::MODELOS (ou 'todos') => expressão. Os nomes de modelo não têm acentos. */
    private const REGRAS = [
        'todos' => '/\b(?:todos\s+os\s+modelos|todas\s+as\s+m[aá]quinas|todos\s+os\s+equipamentos)\b/iu',
        'eco' => '/\b(?:(?:si\s*compact|sc)\s*-?\s*)?eco\b/iu',
        'sc2020xl' => '/\b(?:(?:si\s*compact|sc)\s*-?\s*)?2020\s*-?\s*xl\b|\bxl\b/iu',
        // "2020" sozinho, mas não "2020 XL", nem "SiVario 2020" (é uma DualSort), nem colado a um traço ("BCR-2020")
        'sc2020' => '/(?<!vario\s)(?<!vario)(?<!-)\b(?:(?:si\s*compact|sc)\s*-?\s*)?2020\b(?!\s*-?\s*xl\b)/iu',
        'sort' => '/\b(?:mono\s*\/\s*dual(?:\s*-?\s*sort)?|mono\s*-?\s*sort|dual\s*-?\s*sort|si\s*vario)\b/iu',
    ];

    /** Os modelos encontrados no texto (chaves de Item::MODELOS, pela ordem da lista). */
    public static function detetar(?string $texto): array
    {
        $texto = (string) $texto;
        $achados = [];
        foreach (self::REGRAS as $chave => $regra) {
            if (preg_match($regra, $texto)) {
                $achados = $chave === 'todos' ? array_keys(Item::MODELOS) : array_merge($achados, [$chave]);
            }
        }

        return Item::limparModelos(array_unique($achados)) ?? [];
    }

    /** O texto com os pedaços que deram origem à sugestão realçados (<mark>). */
    public static function realcar(?string $texto): HtmlString
    {
        $texto = (string) $texto;
        $trechos = [];
        foreach (self::REGRAS as $regra) {
            if (preg_match_all($regra, $texto, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as [$achado, $pos]) {
                    $trechos[] = [$pos, $pos + strlen($achado)];
                }
            }
        }
        usort($trechos, fn ($a, $b) => $a[0] <=> $b[0]);

        $html = '';
        $fim = 0;
        foreach ($trechos as [$ini, $ate]) {
            if ($ini < $fim) {
                if ($ate > $fim) {
                    $html .= '<mark>' . e(substr($texto, $fim, $ate - $fim)) . '</mark>';
                    $fim = $ate;
                }
                continue;
            }
            $html .= e(substr($texto, $fim, $ini - $fim)) . '<mark>' . e(substr($texto, $ini, $ate - $ini)) . '</mark>';
            $fim = $ate;
        }

        return new HtmlString($html . e(substr($texto, $fim)));
    }
}
