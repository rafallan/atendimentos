<?php

namespace Database\Factories;

use App\Models\TipoPrioridade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TipoPrioridade>
 */
class TipoPrioridadeFactory extends Factory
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
            'descricao' => fake()->sentence(),
            'ativo' => true,
        ];
    }
}
