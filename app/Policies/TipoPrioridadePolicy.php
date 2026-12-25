<?php

namespace App\Policies;

use App\Models\TipoPrioridade;
use App\Models\User;

class TipoPrioridadePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, TipoPrioridade $tipoPrioridade): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, TipoPrioridade $tipoPrioridade): bool
    {
        return $user->isAdmin();
    }
}
