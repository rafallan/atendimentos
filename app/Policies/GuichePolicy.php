<?php

namespace App\Policies;

use App\Models\Guiche;
use App\Models\User;

class GuichePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Guiche $guiche): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Guiche $guiche): bool
    {
        return $user->isAdmin();
    }

    public function operar(User $user, Guiche $guiche): bool
    {
        return $user->ativo && $guiche->ativo;
    }
}
