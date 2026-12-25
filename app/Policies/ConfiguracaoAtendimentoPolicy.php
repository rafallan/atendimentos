<?php

namespace App\Policies;

use App\Models\ConfiguracaoAtendimento;
use App\Models\User;

class ConfiguracaoAtendimentoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ConfiguracaoAtendimento $configuracaoAtendimento): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, ConfiguracaoAtendimento $configuracaoAtendimento): bool
    {
        return $user->isAdmin();
    }
}
