<?php

namespace App\Support;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\TechnicianItemStock;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Os ficheiros de stock que vêm da Alemanha ("Lagerbestand_<armazém>_<data>.csv"), um por armazém:
 * o Armazém PT ou a carrinha de um técnico. Importar deixa esse stock igual ao ficheiro: o que lá está
 * fica com a quantidade do ficheiro e o resto passa a 0.
 * A Alemanha já desconta as peças gastas até à hora do ficheiro; as que o técnico registou no site
 * depois dessa hora voltam a sair, porque o ficheiro ainda não as tinha.
 * Os nomes e as fotografias das peças não mudam; as peças novas entram no catálogo com o nome em inglês.
 */
class Lagerbestand
{
    public const ARMAZEM = 'armazem';

    /** Lê o ficheiro; null se não for um Lagerbestand (sem as colunas ArtikelNr e Stückzahl). */
    public static function ler(string $caminho, string $nomeOriginal): ?array
    {
        $extensao = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
        $linhas = in_array($extensao, ['csv', 'txt'], true)
            ? self::lerCsv($caminho)
            : (Excel::toArray(new \stdClass(), $caminho)[0] ?? []);
        if (!$linhas) {
            return null;
        }

        $chave = fn ($t) => preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii((string) $t)));
        $col = [];
        foreach (array_shift($linhas) as $i => $titulo) {
            $col[$chave($titulo)] ??= $i;
        }
        if (!isset($col['artikelnr'], $col['stuckzahl'])) {
            return null;
        }

        $texto = fn ($l, $nome) => isset($col[$nome]) ? trim(preg_replace('/\s+/u', ' ', (string) ($l[$col[$nome]] ?? ''))) : '';
        $pecas = [];
        $problemas = [];
        $lagerorts = [];
        foreach ($linhas as $n => $l) {
            $codigo = $texto($l, 'artikelnr');
            $qtd = str_replace(' ', '', $texto($l, 'stuckzahl'));
            if ($codigo === '' && $qtd === '') {
                continue;
            }
            if (str_contains($qtd, ',')) {
                $qtd = str_replace(['.', ','], ['', '.'], $qtd); // 1.234,000 à alemã
            }
            if ($codigo === '' || !is_numeric($qtd)) {
                $problemas[] = __('Linha :n: :erro', ['n' => $n + 2, 'erro' => $codigo === ''
                    ? __('sem código')
                    : __('a quantidade ":q" não é um número', ['q' => $texto($l, 'stuckzahl')])]);
                continue;
            }
            if (($lagerort = $texto($l, 'lagerort')) !== '') {
                $lagerorts[$lagerort] = true;
            }
            $pecas[$codigo] ??= [
                'qtd' => 0,
                'en' => trim($texto($l, 'artikelname1en') . ' ' . $texto($l, 'artikelname2en')),
                'de' => trim($texto($l, 'artikelname1de') . ' ' . $texto($l, 'artikelname2de')),
            ];
            $pecas[$codigo]['qtd'] += (int) round((float) $qtd);
        }

        preg_match('/Lagerbestand_(\d+)/i', $nomeOriginal, $m);
        $lagerort = count($lagerorts) === 1 ? (string) array_key_first($lagerorts) : ($m[1] ?? null);
        if (count($lagerorts) > 1) {
            $problemas[] = __('O ficheiro tem mais do que um armazém (:lista).', ['lista' => implode(', ', array_keys($lagerorts))]);
            $lagerort = null;
        }
        // A hora do ficheiro é a da Alemanha
        $data = preg_match('/(\d{4})-(\d{2})-(\d{2})[_ T](\d{2})[_:-](\d{2})/', $nomeOriginal, $d)
            ? Carbon::create((int) $d[1], (int) $d[2], (int) $d[3], (int) $d[4], (int) $d[5], 0, 'Europe/Berlin')->setTimezone(config('app.timezone'))
            : null;

        return ['lagerort' => $lagerort, 'data' => $data, 'pecas' => $pecas, 'problemas' => $problemas];
    }

    /** Para onde vai: o Armazém PT, o técnico com esse número de armazém, ou null (ainda não se sabe). */
    public static function destinoDe(?string $lagerort): int|string|null
    {
        if ($lagerort === null) {
            return null;
        }
        if ($lagerort === (string) config('stock.lagerort_armazem')) {
            return self::ARMAZEM;
        }

        return User::where('lagerort', $lagerort)->value('id');
    }

    /** Os técnicos que podem ter carrinha (os mesmos da página Stock por técnico). */
    public static function tecnicos()
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'user'))->orderBy('name')->get(['id', 'name', 'email', 'lagerort']);
    }

    public static function nomeDestino(int|string|null $destino): ?string
    {
        if ($destino === self::ARMAZEM) {
            return __('Armazém PT');
        }

        return $destino ? User::withTrashed()->find($destino)?->name : null;
    }

    /**
     * O que muda num destino, peça a peça (só as que mudam), e os totais. Não grava nada.
     * As peças que ainda não existem no catálogo aparecem como novas.
     */
    public static function prever(array $lido, int|string $destino): array
    {
        $itens = self::itensDosCodigos(array_keys($lido['pecas']));
        $alvo = [];
        $info = [];
        foreach ($lido['pecas'] as $codigo => $peca) {
            $item = $itens[(string) $codigo] ?? null;
            $k = $item ? $item->id : 'novo:' . $codigo;
            $alvo[$k] = ($alvo[$k] ?? 0) + $peca['qtd'];
            $info[$k] = $item
                ? ['codigo' => (string) $item->reference, 'nome' => (string) $item->name, 'novo' => false]
                : ['codigo' => (string) $codigo, 'nome' => $peca['en'] ?: $peca['de'], 'novo' => true];
        }

        if ($destino === self::ARMAZEM) {
            $antes = Item::where('warehouse_stock', '!=', 0)->pluck('warehouse_stock', 'id')->map(fn ($q) => (int) $q)->all();
            $gastas = [];
        } else {
            $antes = TechnicianItemStock::where('technician_id', $destino)->where('quantity', '!=', 0)
                ->pluck('quantity', 'item_id')->map(fn ($q) => (int) $q)->all();
            $gastas = $lido['data']
                ? StockMovement::where('movement_type', 'consumed')->where('technician_id', $destino)->where('created_at', '>', $lido['data'])
                    ->groupBy('item_id')->selectRaw('item_id, SUM(quantity) AS q')->pluck('q', 'item_id')->map(fn ($q) => (int) $q)->all()
                : [];
        }

        $semInfo = array_diff(array_keys($antes + $gastas), array_keys($info));
        foreach (Item::whereIn('id', $semInfo)->get(['id', 'reference', 'name']) as $item) {
            $info[$item->id] = ['codigo' => (string) $item->reference, 'nome' => (string) $item->name, 'novo' => false];
        }

        $linhas = [];
        $depoisTodos = [];
        foreach (array_keys($antes + $alvo + $gastas) as $k) {
            $a = $antes[$k] ?? 0;
            $g = $gastas[$k] ?? 0;
            $d = max(0, ($alvo[$k] ?? 0) - $g);
            $depoisTodos[$k] = $d;
            if ($a !== $d) {
                $linhas[] = ['chave' => $k, 'antes' => $a, 'depois' => $d, 'gastas' => $g] + ($info[$k] ?? ['codigo' => '#' . $k, 'nome' => '', 'novo' => false]);
            }
        }
        usort($linhas, fn ($x, $y) => strnatcmp($x['codigo'], $y['codigo']));

        $total = fn (array $m) => ['pecas' => count(array_filter($m, fn ($q) => $q !== 0)), 'unidades' => array_sum($m)];

        return [
            'linhas' => $linhas,
            'antes' => $total($antes),
            'depois' => $total($depoisTodos),
            'sobem' => count(array_filter($linhas, fn ($l) => $l['depois'] > $l['antes'])),
            'descem' => count(array_filter($linhas, fn ($l) => $l['depois'] < $l['antes'] && $l['depois'] !== 0)),
            'zeram' => count(array_filter($linhas, fn ($l) => $l['depois'] === 0)),
            'novas' => count(array_filter($info, fn ($i) => $i['novo'])),
            'gastas' => count(array_filter($gastas)),
        ];
    }

    /** Grava um ficheiro no seu destino (chamar dentro de uma transação). Devolve quantas peças mudaram. */
    public static function aplicar(array $lido, int|string $destino, string $nomeFicheiro): int
    {
        // As peças que ainda não existem entram no catálogo
        $itens = self::itensDosCodigos(array_keys($lido['pecas']));
        foreach ($lido['pecas'] as $codigo => $peca) {
            if (!isset($itens[(string) $codigo])) {
                Item::create([
                    'reference' => (string) $codigo,
                    'name' => $peca['en'] ?: ($peca['de'] ?: (string) $codigo),
                    'description' => implode(' | ', array_filter([$peca['de'] ? 'DE: ' . $peca['de'] : null, $peca['en'] ? 'EN: ' . $peca['en'] : null])) ?: null,
                    'warehouse_stock' => 0,
                    'is_active' => true,
                ]);
            }
        }

        $previsao = self::prever($lido, $destino);
        $nomeDestino = self::nomeDestino($destino);
        $nota = 'Lagerbestand ' . $lido['lagerort']
            . ($lido['data'] ? ' ' . __('de') . ' ' . $lido['data']->copy()->setTimezone('Europe/Berlin')->format('d/m/Y H:i') : '') . ' (' . $nomeFicheiro . ')';

        foreach ($previsao['linhas'] as $linha) {
            $item = $linha['chave'];
            if ($destino === self::ARMAZEM) {
                Item::where('id', $item)->update(['warehouse_stock' => $linha['depois']]);
            } elseif ($linha['depois'] === 0) {
                TechnicianItemStock::where('technician_id', $destino)->where('item_id', $item)->delete();
            } else {
                TechnicianItemStock::updateOrCreate(['technician_id' => $destino, 'item_id' => $item], ['quantity' => $linha['depois']]);
            }

            StockMovement::create([
                'item_id' => $item,
                'part_id' => $item,
                'technician_id' => $destino === self::ARMAZEM ? null : $destino,
                'movement_type' => 'adjustment',
                'quantity' => $linha['depois'] - $linha['antes'],
                'source' => __('Importação (Alemanha)'),
                'destination' => $nomeDestino,
                'notes' => $nota,
                'moved_at' => now(),
                'created_by' => auth()->id(),
            ]);
        }

        // Fica a saber-se de quem é este número de armazém, para a próxima vez
        if ($destino !== self::ARMAZEM) {
            User::withTrashed()->where('lagerort', $lido['lagerort'])->where('id', '!=', $destino)->update(['lagerort' => null]);
            User::where('id', $destino)->update(['lagerort' => $lido['lagerort']]);
        }

        return count($previsao['linhas']);
    }

    /** As peças do catálogo pelos códigos: o código exato, ou escrito de outra forma (com espaços, pontos…). */
    private static function itensDosCodigos(array $codigos): array
    {
        $compacto = fn ($c) => strtoupper(preg_replace('/[\s.\-\/]+/', '', trim((string) $c)));
        $exatos = [];
        $parecidos = [];
        foreach (Item::get(['id', 'reference', 'name']) as $item) {
            $exatos[trim((string) $item->reference)] = $item;
            $parecidos[$compacto($item->reference)][] = $item;
        }

        $encontrados = [];
        foreach ($codigos as $codigo) {
            $codigo = (string) $codigo;
            $item = $exatos[$codigo] ?? (count($parecidos[$compacto($codigo)] ?? []) === 1 ? $parecidos[$compacto($codigo)][0] : null);
            if ($item) {
                $encontrados[$codigo] = $item;
            }
        }

        return $encontrados;
    }

    /** CSV à mão: deteta o separador e a codificação (o Excel português grava com ponto e vírgula). */
    private static function lerCsv(string $caminho): array
    {
        $conteudo = (string) file_get_contents($caminho);
        if (!mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
        }
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);

        $primeira = strtok($conteudo, "\r\n") ?: '';
        $contagens = [';' => substr_count($primeira, ';'), ',' => substr_count($primeira, ','), "\t" => substr_count($primeira, "\t")];
        $separador = array_search(max($contagens), $contagens, true);

        $linhas = [];
        foreach (preg_split('/\r\n|\r|\n/', $conteudo) as $linha) {
            if (trim($linha) !== '') {
                $linhas[] = str_getcsv($linha, $separador);
            }
        }

        return $linhas;
    }
}
