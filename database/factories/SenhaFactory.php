<?php

namespace Database\Factories;

use App\Models\GrupoAtendimento;
use App\Models\Senha;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Senha>
 */
class SenhaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = fake()->unique()->numberBetween(1, 999);

        return [
            'grupo_atendimento_id' => GrupoAtendimento::factory(),
            'tipo_prioridade_id' => null,
            'codigo' => 'A'.str_pad((string) $numero, 3, '0', STR_PAD_LEFT),
            'numero' => $numero,
            'data_referencia' => today(),
            'status' => 'aguardando',
            'emitida_em' => now(),
            'chamada_em' => null,
            'guiche_id' => null,
        ];
    }
}
