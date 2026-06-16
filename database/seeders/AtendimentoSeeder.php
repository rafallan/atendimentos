<?php

namespace Database\Seeders;

use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\TipoPrioridade;
use Illuminate\Database\Seeder;

class AtendimentoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $comum = GrupoAtendimento::query()->updateOrCreate(
            ['prefixo' => 'A'],
            [
                'nome' => 'Comum',
                'descricao' => 'Fila de atendimento geral.',
                'prioridade' => 1,
                'peso_chamada' => 2,
                'ativo' => true,
            ],
        );

        $prioritario = GrupoAtendimento::query()->updateOrCreate(
            ['prefixo' => 'P'],
            [
                'nome' => 'Prioritario',
                'descricao' => 'Fila para atendimentos preferenciais.',
                'prioridade' => 2,
                'peso_chamada' => 1,
                'ativo' => true,
            ],
        );

        foreach (['Idoso', 'PcD', 'Autista', 'Pessoa com crianca de colo', 'Policial'] as $nome) {
            TipoPrioridade::query()->updateOrCreate(
                ['nome' => $nome],
                ['ativo' => true],
            );
        }

        foreach (range(1, 4) as $numero) {
            Guiche::query()->updateOrCreate(
                ['numero' => $numero],
                [
                    'nome' => 'Guiche '.str_pad((string) $numero, 2, '0', STR_PAD_LEFT),
                    'status' => 'ativo',
                    'grupo_atendimento_id' => $numero === 4 ? $prioritario->id : $comum->id,
                    'ativo' => true,
                ],
            );
        }

        ConfiguracaoAtendimento::query()->updateOrCreate(
            ['nome' => 'Padrao'],
            [
                'quantidade_comum' => 2,
                'quantidade_prioritaria' => 1,
                'tempo_rechamada_segundos' => 30,
                'quantidade_ultimas_chamadas' => 5,
                'usar_audio' => true,
                'ativo' => true,
            ],
        );
    }
}
