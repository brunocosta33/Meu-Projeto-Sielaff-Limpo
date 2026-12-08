<?php

namespace App\Support;

use Laratrust\Checkers\User\UserDefaultChecker;

/**
 * O verificador do Laratrust, mas a lembrar os perfis e as permissões do utilizador
 * durante o pedido: o menu pergunta dezenas de vezes "é técnico?", "pode ver X?" e cada
 * pergunta era uma consulta à base de dados. Quando os perfis mudam (attach/sync), o
 * Laratrust chama currentUserFlushCache() e a memória é limpa.
 */
class MemoUserChecker extends UserDefaultChecker
{
    private ?array $roles = null;

    private ?array $permissions = null;

    protected function userCachedRoles(): array
    {
        return $this->roles ??= parent::userCachedRoles();
    }

    public function userCachedPermissions(): array
    {
        return $this->permissions ??= parent::userCachedPermissions();
    }

    public function currentUserFlushCache()
    {
        $this->roles = $this->permissions = null;

        return parent::currentUserFlushCache();
    }
}
