<?php

namespace App\Enums;

enum EstrategiaFila: string
{
    case HibridoComAfinidade = 'hibrido_com_afinidade';
    case Alternancia = 'alternancia';
    case PrioridadeAbsoluta = 'prioridade_absoluta';
    case OrdemChegada = 'ordem_chegada';

    public function label(): string
    {
        return match ($this) {
            self::HibridoComAfinidade => 'Híbrido com afinidade e transbordo',
            self::Alternancia => 'Alternância proporcional (N:M)',
            self::PrioridadeAbsoluta => 'Prioridade absoluta (legal)',
            self::OrdemChegada => 'Ordem de chegada (FIFO)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::HibridoComAfinidade => 'Recomendado: guichês têm preferência por um grupo, puxam outra fila quando livres, respeitam 80+ imediatamente e escalonam prioritários em atraso.',
            self::Alternancia => 'Intercala senhas comuns e prioritárias conforme a proporção configurada (ex.: 2 comuns para 1 prioritária), ignorando repetições.',
            self::PrioridadeAbsoluta => 'Chama sempre a senha de maior nível legal (80+ → Prioritário Legal → Doador → Comum), com proteção opcional contra espera excessiva.',
            self::OrdemChegada => 'Atende estritamente por horário de emissão (indicado apenas para triagens ou serviços sem fila preferencial aplicável).',
        };
    }
}
