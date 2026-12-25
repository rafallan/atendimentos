<?php

namespace App\Enums;

enum NivelPrioridade: int
{
    case Especial = 1;
    case Legal = 2;
    case Subsequente = 3;
    case Geral = 4;

    public function label(): string
    {
        return match ($this) {
            self::Especial => 'Especial (80+)',
            self::Legal => 'Prioridade legal',
            self::Subsequente => 'Prioridade subsequente (Doador)',
            self::Geral => 'Geral (Comum)',
        };
    }

    public function publicLabel(): string
    {
        return match ($this) {
            self::Especial => 'Especial 80+',
            self::Legal => 'Prioritário',
            self::Subsequente => 'Prioritário (Doador)',
            self::Geral => 'Comum',
        };
    }

    public function isPrioritario(): bool
    {
        return $this !== self::Geral;
    }
}
