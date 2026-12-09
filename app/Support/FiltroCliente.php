<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Filtro "Cliente" (Sonae, Lidl, ...) pela insígnia da loja, como nas Manutenções.
 * Os clientes e as cores vêm de config('maintenance.clients'); "outros" = lojas sem cliente conhecido.
 */
class FiltroCliente
{
    public static function chaves(): array
    {
        return array_keys(config('maintenance.clients', []));
    }

    /** Só as linhas cuja loja é deste cliente. */
    public static function aplicar($query, ?string $cliente, string $relacao = 'store')
    {
        $chaves = self::chaves();

        if (in_array($cliente, $chaves, true)) {
            return $query->whereHas($relacao, fn ($q) => $q->whereRaw('LOWER(insignia) LIKE ?', ['%' . $cliente . '%']));
        }

        if ($cliente === 'outros') {
            return $query->whereHas($relacao, function ($q) use ($chaves) {
                $q->where(function ($q) use ($chaves) {
                    $q->whereNull('insignia')->orWhere(function ($q) use ($chaves) {
                        foreach ($chaves as $chave) {
                            $q->whereRaw('LOWER(insignia) NOT LIKE ?', ['%' . $chave . '%']);
                        }
                    });
                });
            });
        }

        return $query;
    }

    /** Quantas linhas há de cada cliente (para os números nos botões). */
    public static function contar(Collection $linhas, string $relacao = 'store'): array
    {
        return $linhas->countBy(fn ($linha) => $linha->{$relacao}?->clienteKey() ?? 'outros')->all();
    }
}
