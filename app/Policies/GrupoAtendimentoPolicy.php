<?php

namespace App\Policies;

use App\Models\GrupoAtendimento;
use App\Models\User;

class GrupoAtendimentoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, GrupoAtendimento $grupoAtendimento): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, GrupoAtendimento $grupoAtendimento): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, GrupoAtendimento $grupoAtendimento): bool
    {
        return $user->isAdmin();
    }
}
