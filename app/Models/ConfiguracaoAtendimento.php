<?php

namespace App\Models;

use App\Enums\EstrategiaFila;
use Carbon\CarbonImmutable;
use Database\Factories\ConfiguracaoAtendimentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nome
 * @property EstrategiaFila $estrategia
 * @property int $quantidade_comum
 * @property int $quantidade_prioritaria
 * @property int $tempo_maximo_espera_comum_minutos
 * @property int $tempo_maximo_espera_prioritario_minutos
 * @property int|null $tempo_rechamada_segundos
 * @property int $maximo_rechamadas
 * @property bool $permitir_rechamada_ausente
 * @property int $quantidade_ultimas_chamadas
 * @property bool $usar_audio
 * @property string $nome_unidade
 * @property string|null $mensagem_painel
 * @property string $tema_painel
 * @property bool $exibir_fila_painel
 * @property bool $exibir_tempo_estimado_painel
 * @property int $intervalo_atualizacao_segundos
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ConfiguracaoAtendimento extends Model
{
    /** @use HasFactory<ConfiguracaoAtendimentoFactory> */
    use HasFactory;

    protected $table = 'configuracoes_atendimento';

    protected $fillable = [
        'nome',
        'estrategia',
        'quantidade_comum',
        'quantidade_prioritaria',
        'tempo_maximo_espera_comum_minutos',
        'tempo_maximo_espera_prioritario_minutos',
        'tempo_rechamada_segundos',
        'maximo_rechamadas',
        'permitir_rechamada_ausente',
        'quantidade_ultimas_chamadas',
        'usar_audio',
        'nome_unidade',
        'mensagem_painel',
        'tema_painel',
        'exibir_fila_painel',
        'exibir_tempo_estimado_painel',
        'intervalo_atualizacao_segundos',
        'ativo',
    ];

    protected $attributes = [
        'estrategia' => EstrategiaFila::HibridoComAfinidade->value,
        'quantidade_comum' => 2,
        'quantidade_prioritaria' => 1,
        'tempo_maximo_espera_comum_minutos' => 45,
        'tempo_maximo_espera_prioritario_minutos' => 15,
        'maximo_rechamadas' => 3,
        'permitir_rechamada_ausente' => true,
        'quantidade_ultimas_chamadas' => 6,
        'usar_audio' => true,
        'nome_unidade' => 'Atendimento ao Público',
        'tema_painel' => 'escuro',
        'exibir_fila_painel' => true,
        'exibir_tempo_estimado_painel' => true,
        'intervalo_atualizacao_segundos' => 3,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estrategia' => EstrategiaFila::class,
            'quantidade_comum' => 'integer',
            'quantidade_prioritaria' => 'integer',
            'tempo_maximo_espera_comum_minutos' => 'integer',
            'tempo_maximo_espera_prioritario_minutos' => 'integer',
            'tempo_rechamada_segundos' => 'integer',
            'maximo_rechamadas' => 'integer',
            'permitir_rechamada_ausente' => 'boolean',
            'quantidade_ultimas_chamadas' => 'integer',
            'usar_audio' => 'boolean',
            'exibir_fila_painel' => 'boolean',
            'exibir_tempo_estimado_painel' => 'boolean',
            'intervalo_atualizacao_segundos' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    public static function ativa(): ?self
    {
        return self::query()
            ->where('ativo', true)
            ->latest('id')
            ->first();
    }
}
