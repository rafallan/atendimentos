<?php

namespace Database\Factories;

use App\Models\Atendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Atendimento>
 */
class AtendimentoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'senha_id' => Senha::factory(),
            'guiche_id' => Guiche::factory(),
            'user_id' => User::factory(),
            'iniciado_em' => now(),
            'finalizado_em' => null,
            'status' => 'em_atendimento',
            'observacao' => null,
        ];
    }
}
