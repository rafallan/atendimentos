<?php

namespace Database\Factories;

use App\Enums\NivelPrioridade;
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
            'nivel_prioridade' => NivelPrioridade::Legal,
            'sigla' => 'PR',
            'cor' => 'sky',
            'exige_comprovante' => false,
            'exibir_no_painel' => false,
            'base_legal' => 'Lei nº 10.048/2000',
            'ordem' => 10,
            'ativo' => true,
        ];
    }
}
