<?php

namespace Database\Factories;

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
            'quantidade_comum' => 2,
            'quantidade_prioritaria' => 1,
            'tempo_rechamada_segundos' => 30,
            'quantidade_ultimas_chamadas' => 5,
            'usar_audio' => true,
            'ativo' => true,
        ];
    }
}
