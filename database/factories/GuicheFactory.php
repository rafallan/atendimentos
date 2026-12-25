<?php

namespace Database\Factories;

use App\Enums\GuicheStatus;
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
            'nome' => 'Guichê '.str_pad((string) fake()->unique()->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
            'numero' => fake()->unique()->numberBetween(1, 99),
            'status' => GuicheStatus::Ativo,
            'motivo_pausa' => null,
            'pausado_em' => null,
            'grupo_atendimento_id' => null,
            'exclusivo_grupo' => false,
            'user_id' => null,
            'ativo' => true,
        ];
    }
}
