<?php

namespace App\Policies;

use App\Models\Atendimento;
use App\Models\User;

class AtendimentoPolicy
{
    public function finalizar(User $user, Atendimento $atendimento, ?int $guicheId): bool
    {
        if (! $user->ativo) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $atendimento->user_id === $user->id
            || ($guicheId !== null && $atendimento->guiche_id === $guicheId);
    }
}
