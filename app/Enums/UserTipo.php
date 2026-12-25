<?php

namespace App\Enums;

enum UserTipo: string
{
    case Admin = 'admin';
    case Atendente = 'atendente';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Atendente => 'Atendente',
        };
    }
}
