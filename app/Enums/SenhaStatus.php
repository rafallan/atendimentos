<?php

namespace App\Enums;

enum SenhaStatus: string
{
    case Aguardando = 'aguardando';
    case Chamada = 'chamada';
    case Atendendo = 'atendendo';
    case Finalizada = 'finalizada';
    case Ausente = 'ausente';
    case Cancelada = 'cancelada';
    case Expirada = 'expirada';

    public function label(): string
    {
        return match ($this) {
            self::Aguardando => 'Aguardando',
            self::Chamada => 'Chamada',
            self::Atendendo => 'Em atendimento',
            self::Finalizada => 'Finalizada',
            self::Ausente => 'Ausente',
            self::Cancelada => 'Cancelada',
            self::Expirada => 'Expirada',
        };
    }
}
