<?php

namespace App\Enums;

enum ChamadaTipo: string
{
    case Chamada = 'chamada';
    case Repeticao = 'repeticao';

    public function label(): string
    {
        return match ($this) {
            self::Chamada => 'Chamada',
            self::Repeticao => 'Rechamada',
        };
    }
}
