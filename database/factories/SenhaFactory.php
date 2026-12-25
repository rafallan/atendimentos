<?php

namespace Database\Factories;

use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Models\GrupoAtendimento;
use App\Models\Senha;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
            'nivel_prioridade' => NivelPrioridade::Geral,
            'codigo' => 'A'.str_pad((string) $numero, 3, '0', STR_PAD_LEFT),
            'token' => Str::random(32),
            'numero' => $numero,
            'data_referencia' => today(),
            'status' => SenhaStatus::Aguardando,
            'emitida_em' => now(),
            'chamada_em' => null,
            'guiche_id' => null,
            'origem_guiche_id' => null,
            'rechamadas_count' => 0,
            'transferida_em' => null,
            'observacao_triagem' => null,
        ];
    }
}
