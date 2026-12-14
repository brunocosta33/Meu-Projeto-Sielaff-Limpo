<?php

namespace App\Support;

/**
 * Um PDF simples com fotografias (A4, duas por página), feito aqui para não precisar de bibliotecas
 * no servidor: as fotografias entram como JPEG e o texto em Helvetica (letra que todos os leitores têm).
 * Serve para juntar as fotografias de uma manutenção num só ficheiro, para enviar ao cliente.
 */
class PdfFotografias
{
    private const LARGURA = 595.28; // A4, em pontos
    private const ALTURA = 841.89;
    private const MARGEM = 40;

    /**
     * Lê uma imagem (JPEG, PNG, WebP, GIF ou AVIF), endireita-a pela orientação guardada pelo telemóvel,
     * reduz o lado maior a $lado píxeis e devolve-a em JPEG. Um HEIC do iPhone dá null: o GD não o lê.
     *
     * @return array{jpeg: string, w: int, h: int}|null
     */
    public static function imagem(string $caminho, int $lado = 1400): ?array
    {
        if (!extension_loaded('gd') || !is_file($caminho)) {
            return null;
        }

        $info = @getimagesize($caminho);
        if (!$info) {
            return null;
        }

        $tipo = $info[2];
        $original = false;
        if ($tipo === IMAGETYPE_JPEG) {
            $original = @imagecreatefromjpeg($caminho);
        } elseif ($tipo === IMAGETYPE_PNG) {
            $original = @imagecreatefrompng($caminho);
        } elseif ($tipo === IMAGETYPE_GIF) {
            $original = @imagecreatefromgif($caminho);
        } elseif ($tipo === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            $original = @imagecreatefromwebp($caminho);
        } elseif (defined('IMAGETYPE_AVIF') && $tipo === IMAGETYPE_AVIF && function_exists('imagecreatefromavif')) {
            $original = @imagecreatefromavif($caminho);
        }

        if (!$original) {
            return null;
        }

        // Reduz primeiro (é o que gasta memória) e só depois endireita
        $escala = min(1, $lado / max(imagesx($original), imagesy($original)));
        $w = max(1, (int) round(imagesx($original) * $escala));
        $h = max(1, (int) round(imagesy($original) * $escala));
        $img = imagecreatetruecolor($w, $h);
        // Fundo branco: um PNG transparente ficaria preto
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagecopyresampled($img, $original, 0, 0, 0, 0, $w, $h, imagesx($original), imagesy($original));
        imagedestroy($original);

        $img = self::endireitar($img, $tipo === IMAGETYPE_JPEG ? $caminho : null);

        ob_start();
        imagejpeg($img, null, 80);
        $jpeg = ob_get_clean();
        $resultado = ['jpeg' => $jpeg, 'w' => imagesx($img), 'h' => imagesy($img)];
        imagedestroy($img);

        return $resultado;
    }

    /** O telemóvel guarda a foto deitada e diz à parte (EXIF) como a rodar: roda-se aqui. */
    private static function endireitar(\GdImage $img, ?string $jpeg): \GdImage
    {
        $orientacao = $jpeg && function_exists('exif_read_data')
            ? (int) (@exif_read_data($jpeg)['Orientation'] ?? 1)
            : 1;

        switch ($orientacao) {
            case 2: imageflip($img, IMG_FLIP_HORIZONTAL); break;
            case 3: $img = imagerotate($img, 180, 0); break;
            case 4: imageflip($img, IMG_FLIP_VERTICAL); break;
            case 5: $img = imagerotate($img, -90, 0); imageflip($img, IMG_FLIP_HORIZONTAL); break;
            case 6: $img = imagerotate($img, -90, 0); break;
            case 7: $img = imagerotate($img, 90, 0); imageflip($img, IMG_FLIP_HORIZONTAL); break;
            case 8: $img = imagerotate($img, 90, 0); break;
        }

        return $img;
    }

    /**
     * O PDF de uma só secção: na primeira página o logótipo, o título, as linhas (a primeira em destaque)
     * e os avisos; nas seguintes, uma linha curta no topo. Duas fotografias por página e "Página n de total" em baixo.
     *
     * @param string[] $linhas   por baixo do título
     * @param string $topo       a linha do topo das páginas seguintes
     * @param array[] $imagens   o que imagem() devolve, pela ordem em que aparecem
     * @param array|null $logo   idem, para o canto da primeira página
     * @param string[] $avisos   a vermelho, por baixo das linhas
     * @param string $paginaDe   ex.: "Página :n de :total"
     */
    public static function gerar(string $titulo, array $linhas, string $topo, array $imagens, ?array $logo = null, array $avisos = [], string $paginaDe = ':n / :total'): string
    {
        return self::gerarSeccoes([compact('titulo', 'linhas', 'topo', 'imagens', 'avisos')], $logo, $paginaDe);
    }

    /**
     * Várias secções no mesmo PDF (ex.: uma viatura por página): cada secção começa numa página nova,
     * com o logótipo, o título, as linhas e os avisos; a numeração das páginas é a do ficheiro todo.
     *
     * @param array[] $seccoes  cada uma com titulo, linhas, topo, imagens e avisos (como em gerar())
     */
    public static function gerarSeccoes(array $seccoes, ?array $logo = null, string $paginaDe = ':n / :total'): string
    {
        $W = self::LARGURA;
        $H = self::ALTURA;
        $M = self::MARGEM;
        $larguraUtil = $W - 2 * $M;

        $objetos = [];
        $novo = function (string $corpo) use (&$objetos): int {
            $objetos[] = $corpo;

            return count($objetos);
        };
        $imagemPdf = fn (array $i) => $novo(sprintf(
            "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n",
            $i['w'], $i['h'], strlen($i['jpeg'])
        ) . $i['jpeg'] . "\nendstream");

        $novo('<< /Type /Catalog /Pages 2 0 R >>');
        $novo(''); // a lista das páginas, preenchida no fim
        $novo('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');      // F1
        $novo('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'); // F2
        $logoId = $logo ? $imagemPdf($logo) : null;

        // As páginas de todas as secções, pela ordem: cada secção tem pelo menos uma
        $folhas = [];
        foreach (array_values($seccoes) as $seccao) {
            foreach (array_chunk(array_values($seccao['imagens'] ?? []), 2) ?: [[]] as $p => $doGrupo) {
                $folhas[] = ['seccao' => $seccao, 'primeira' => $p === 0, 'imagens' => $doGrupo];
            }
        }
        $total = count($folhas);
        $paginas = [];

        foreach ($folhas as $n => $folha) {
            $seccao = $folha['seccao'];
            $c = '';
            $usadas = [];
            $topoY = $H - $M;

            if ($folha['primeira']) {
                $larguraTexto = $larguraUtil;
                if ($logoId) {
                    $lh = 34;
                    $lw = $lh * $logo['w'] / $logo['h'];
                    if ($lw > 150) {
                        $lw = 150;
                        $lh = $lw * $logo['h'] / $logo['w'];
                    }
                    $c .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Lg Do Q\n", $lw, $lh, $W - $M - $lw, $topoY - $lh);
                    $usadas['Lg'] = $logoId;
                    $larguraTexto -= $lw + 14;
                }

                $y = $topoY - 17;
                $c .= self::texto($M, $y, $seccao['titulo'] ?? '', 2, 17, '0.11 0.15 0.22', $larguraTexto);
                foreach (array_values($seccao['linhas'] ?? []) as $k => $linha) {
                    $y -= $k === 0 ? 20 : 14;
                    $c .= $k === 0
                        ? self::texto($M, $y, $linha, 2, 11, '0.20 0.25 0.33', $larguraTexto)
                        : self::texto($M, $y, $linha, 1, 9.5, '0.39 0.45 0.53', $larguraUtil);
                }
                foreach ($seccao['avisos'] ?? [] as $aviso) {
                    $y -= 14;
                    $c .= self::texto($M, $y, $aviso, 1, 9, '0.72 0.16 0.12', $larguraUtil);
                }
                $linhaY = min($y, $topoY - 40) - 12;
            } else {
                $c .= self::texto($M, $topoY - 9, $seccao['topo'] ?? '', 1, 8.5, '0.45 0.50 0.58', $larguraUtil);
                $linhaY = $topoY - 18;
            }
            $c .= sprintf("q 0.86 0.89 0.93 RG 0.8 w %.2F %.2F m %.2F %.2F l S Q\n", $M, $linhaY, $W - $M, $linhaY);

            // Duas fotografias por página, cada uma do maior tamanho que caiba no seu espaço
            $cima = $linhaY - 14;
            $baixo = 46;
            $intervalo = 14;
            $alturaEspaco = ($cima - $baixo - $intervalo) / 2;
            foreach ($folha['imagens'] as $k => $img) {
                $id = $imagemPdf($img);
                $usadas['Im' . $id] = $id;
                $escala = min($larguraUtil / $img['w'], $alturaEspaco / $img['h']);
                $w = $img['w'] * $escala;
                $h = $img['h'] * $escala;
                $x = $M + ($larguraUtil - $w) / 2;
                $y = $cima - $k * ($alturaEspaco + $intervalo) - ($alturaEspaco + $h) / 2;
                $c .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im%d Do Q\n", $w, $h, $x, $y, $id);
                $c .= sprintf("q 0.85 0.88 0.92 RG 0.6 w %.2F %.2F %.2F %.2F re S Q\n", $x, $y, $w, $h);
            }

            $rodape = str_replace([':n', ':total'], [(string) ($n + 1), (string) $total], $paginaDe);
            $c .= self::texto($W - $M - self::largura($rodape, 8), 24, $rodape, 1, 8, '0.55 0.60 0.67');

            $conteudo = $novo(sprintf("<< /Length %d >>\nstream\n", strlen($c)) . $c . "\nendstream");
            $recursos = '/Font << /F1 3 0 R /F2 4 0 R >>';
            if ($usadas) {
                $recursos .= ' /XObject << ' . implode(' ', array_map(fn ($nome, $id) => "/$nome $id 0 R", array_keys($usadas), $usadas)) . ' >>';
            }
            $paginas[] = $novo(sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << %s >> /Contents %d 0 R >>',
                $W, $H, $recursos, $conteudo
            ));
        }

        $objetos[1] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', array_map(fn ($id) => "$id 0 R", $paginas)), count($paginas));
        $primeira = $seccoes[array_key_first($seccoes)] ?? [];
        $info = $novo(sprintf(
            '<< /Title <FEFF%s> /Producer (Sielaff) /CreationDate (D:%s) >>',
            strtoupper(bin2hex(mb_convert_encoding(trim(($primeira['titulo'] ?? '') . ' - ' . ($primeira['topo'] ?? ''), ' -'), 'UTF-16BE', 'UTF-8'))),
            date('YmdHis')
        ));

        // O ficheiro: cabeçalho, objetos, a tabela com a posição de cada um e o fim
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posicoes = [];
        foreach ($objetos as $i => $corpo) {
            $posicoes[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n" . $corpo . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n0000000000 65535 f \n";
        foreach ($posicoes as $posicao) {
            $pdf .= sprintf("%010d 00000 n \n", $posicao);
        }
        $pdf .= sprintf("trailer\n<< /Size %d /Root 1 0 R /Info %d 0 R >>\nstartxref\n%d\n%%%%EOF\n", count($objetos) + 1, $info, $xref);

        return $pdf;
    }

    /** Uma linha de texto; se não couber na largura, é cortada com reticências. */
    private static function texto(float $x, float $y, string $s, int $fonte, float $tamanho, string $cor, ?float $largura = null): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));
        if ($largura) {
            $cortado = false;
            while ($s !== '' && self::largura($s . ($cortado ? '…' : ''), $tamanho, $fonte === 2) > $largura) {
                $s = rtrim(mb_substr($s, 0, -1));
                $cortado = true;
            }
            $s .= $cortado ? '…' : '';
        }

        // A Helvetica do PDF usa a codificação do Windows (acentos portugueses incluídos)
        $s = (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);

        return sprintf("BT /F%d %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET\n", $fonte, $tamanho, $cor, $x, $y, $s);
    }

    /** Largura aproximada de um texto em Helvetica, em pontos (para cortar e para alinhar à direita). */
    private static function largura(string $s, float $tamanho, bool $negrito = false): float
    {
        $unidades = 0;
        foreach (mb_str_split($s) as $ch) {
            $unidades += match (true) {
                $ch === ' ' => 278,
                ctype_digit($ch) => 556,
                str_contains('ijl.,:;!|\'', $ch) => 240,
                str_contains('ftr()-/', $ch) => 333,
                str_contains('mwMW', $ch) => 800,
                mb_strtoupper($ch) === $ch && mb_strtolower($ch) !== $ch => 690,
                default => 545,
            };
        }

        return $unidades * $tamanho / 1000 * ($negrito ? 1.07 : 1);
    }
}
