<?php

namespace Database\Factories;

use App\Models\Guiche;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guiche>
 */
class GuicheFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => 'Guiche '.fake()->unique()->numberBetween(1, 99),
            'numero' => fake()->unique()->numberBetween(1, 99),
            'status' => 'ativo',
            'grupo_atendimento_id' => null,
            'user_id' => null,
            'ativo' => true,
        ];
    }
}
