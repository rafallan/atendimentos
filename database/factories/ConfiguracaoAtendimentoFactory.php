<?php

namespace Database\Factories;

use App\Enums\EstrategiaFila;
use App\Models\ConfiguracaoAtendimento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConfiguracaoAtendimento>
 */
class ConfiguracaoAtendimentoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->words(3, true),
            'estrategia' => EstrategiaFila::HibridoComAfinidade,
            'quantidade_comum' => 2,
            'quantidade_prioritaria' => 1,
            'tempo_maximo_espera_comum_minutos' => 45,
            'tempo_maximo_espera_prioritario_minutos' => 15,
            'tempo_rechamada_segundos' => 30,
            'maximo_rechamadas' => 3,
            'permitir_rechamada_ausente' => true,
            'quantidade_ultimas_chamadas' => 6,
            'usar_audio' => true,
            'nome_unidade' => 'Atendimento ao Público',
            'mensagem_painel' => null,
            'tema_painel' => 'escuro',
            'exibir_fila_painel' => true,
            'exibir_tempo_estimado_painel' => true,
            'intervalo_atualizacao_segundos' => 3,
            'ativo' => true,
        ];
    }
}
