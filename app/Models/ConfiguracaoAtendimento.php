<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfiguracaoAtendimento extends Model
{
    /** @use HasFactory<\Database\Factories\ConfiguracaoAtendimentoFactory> */
    use HasFactory;

    protected $table = 'configuracoes_atendimento';

    protected $fillable = [
        'nome',
        'quantidade_comum',
        'quantidade_prioritaria',
        'tempo_rechamada_segundos',
        'quantidade_ultimas_chamadas',
        'usar_audio',
        'ativo',
    ];

    protected $attributes = [
        'quantidade_comum' => 2,
        'quantidade_prioritaria' => 1,
        'quantidade_ultimas_chamadas' => 5,
        'usar_audio' => true,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantidade_comum' => 'integer',
            'quantidade_prioritaria' => 'integer',
            'tempo_rechamada_segundos' => 'integer',
            'quantidade_ultimas_chamadas' => 'integer',
            'usar_audio' => 'boolean',
            'ativo' => 'boolean',
        ];
    }
}
