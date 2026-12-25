<?php

namespace App\Enums;

enum AtendimentoStatus: string
{
    case EmAtendimento = 'em_atendimento';
    case Finalizado = 'finalizado';
    case Ausente = 'ausente';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::EmAtendimento => 'Em atendimento',
            self::Finalizado => 'Finalizado',
            self::Ausente => 'Ausente',
            self::Cancelado => 'Cancelado',
        };
    }
}
