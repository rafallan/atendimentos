<?php

namespace App\Policies;

use App\Models\Senha;
use App\Models\User;

class SenhaPolicy
{
    public function operar(User $user, Senha $senha, ?int $guicheId): bool
    {
        if (! $user->ativo) {
            return false;
        }

        if ($user->isAdmin() || $senha->guiche_id === null) {
            return true;
        }

        return $guicheId !== null && $senha->guiche_id === $guicheId;
    }

    public function cancelar(User $user, Senha $senha): bool
    {
        return $user->ativo;
    }
}
