<?php

namespace App\Enums;

enum GuicheStatus: string
{
    case Ativo = 'ativo';
    case Inativo = 'inativo';
    case Pausado = 'pausado';

    public function label(): string
    {
        return match ($this) {
            self::Ativo => 'Ativo',
            self::Inativo => 'Inativo',
            self::Pausado => 'Pausado',
        };
    }
}
