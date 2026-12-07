<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Miniaturas JPEG das fotografias, para as listas não puxarem imagens de vários MB.
 * Só para o que o GD sabe ler: um HEIC do iPhone fica sem miniatura.
 */
class Miniatura
{
    public static function criar(string $caminho, string $pastaDestino, int $lado = 320, string $disco = 'local'): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $origem = Storage::disk($disco)->path($caminho);
        $info = @getimagesize($origem);

        if (!$info) {
            return null;
        }

        $imagem = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($origem),
            IMAGETYPE_PNG => @imagecreatefrompng($origem),
            IMAGETYPE_WEBP => @imagecreatefromwebp($origem),
            IMAGETYPE_GIF => @imagecreatefromgif($origem),
            default => null,
        };

        if (!$imagem) {
            return null;
        }

        $escala = min(1, $lado / max($info[0], $info[1]));
        $mini = imagescale($imagem, max(1, (int) round($info[0] * $escala)), max(1, (int) round($info[1] * $escala)));
        imagedestroy($imagem);

        if (!$mini) {
            return null;
        }

        // Fundo branco: um PNG transparente reduzido a JPEG ficaria preto
        $fundo = imagecreatetruecolor(imagesx($mini), imagesy($mini));
        imagefill($fundo, 0, 0, imagecolorallocate($fundo, 255, 255, 255));
        imagecopy($fundo, $mini, 0, 0, 0, 0, imagesx($mini), imagesy($mini));
        imagedestroy($mini);

        $destino = trim($pastaDestino, '/') . '/' . pathinfo($caminho, PATHINFO_FILENAME) . '.jpg';
        Storage::disk($disco)->makeDirectory(trim($pastaDestino, '/'));

        ob_start();
        imagejpeg($fundo, null, 75);
        $conteudo = ob_get_clean();
        imagedestroy($fundo);

        Storage::disk($disco)->put($destino, $conteudo);

        return $destino;
    }
}
