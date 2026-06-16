<?php

namespace Database\Factories;

use App\Models\Chamada;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chamada>
 */
class ChamadaFactory extends Factory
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
            'tipo' => 'chamada',
            'chamada_em' => now(),
        ];
    }
}
