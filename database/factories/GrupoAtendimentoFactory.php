<?php

namespace Database\Factories;

use App\Models\GrupoAtendimento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrupoAtendimento>
 */
class GrupoAtendimentoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->words(2, true),
            'prefixo' => mb_strtoupper(fake()->unique()->lexify('?')),
            'descricao' => fake()->sentence(),
            'prioridade' => fake()->numberBetween(1, 5),
            'peso_chamada' => fake()->numberBetween(1, 3),
            'ativo' => true,
        ];
    }
}
