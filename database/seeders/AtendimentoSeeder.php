<?php

namespace Database\Seeders;

use App\Enums\EstrategiaFila;
use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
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
        GrupoAtendimento::query()->updateOrCreate(
            ['prefixo' => 'A'],
            [
                'nome' => 'Comum',
                'descricao' => 'Fila de atendimento geral por ordem de chegada.',
                'prioridade' => 1,
                'peso_chamada' => 2,
                'eh_prioritario' => false,
                'nivel_prioridade' => NivelPrioridade::Geral,
                'ativo' => true,
            ],
        );

        $prioritario = GrupoAtendimento::query()->updateOrCreate(
            ['prefixo' => 'P'],
            [
                'nome' => 'Prioritário',
                'descricao' => 'Fila preferencial conforme Lei nº 10.048/2000, Lei nº 12.764/2012 e Lei nº 14.626/2023.',
                'prioridade' => 2,
                'peso_chamada' => 1,
                'eh_prioritario' => true,
                'nivel_prioridade' => NivelPrioridade::Legal,
                'ativo' => true,
            ],
        );

        GrupoAtendimento::query()->updateOrCreate(
            ['prefixo' => 'SP'],
            [
                'nome' => 'Especial 80+',
                'descricao' => 'Prioridade especial para pessoas idosas com 80 anos ou mais (Estatuto da Pessoa Idosa — Lei nº 13.466/2017).',
                'prioridade' => 3,
                'peso_chamada' => 1,
                'eh_prioritario' => true,
                'nivel_prioridade' => NivelPrioridade::Especial,
                'ativo' => true,
            ],
        );

        $tipos = [
            [
                'nome' => 'Idoso 80+ (Especial)',
                'descricao' => 'Prioridade especial sobre os demais grupos preferenciais.',
                'nivel_prioridade' => NivelPrioridade::Especial,
                'sigla' => '80+',
                'cor' => 'amber',
                'exige_comprovante' => true,
                'exibir_no_painel' => true,
                'base_legal' => 'Lei nº 10.741/2003 (alterada pela Lei nº 13.466/2017)',
                'ordem' => 1,
                'ativo' => true,
            ],
            [
                'nome' => 'Idoso (60 a 79 anos)',
                'descricao' => 'Pessoas com idade igual ou superior a 60 anos.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'ID',
                'cor' => 'sky',
                'exige_comprovante' => true,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 10.048/2000 e Lei nº 10.741/2003',
                'ordem' => 2,
                'ativo' => true,
            ],
            [
                'nome' => 'Pessoa com Deficiência (PcD)',
                'descricao' => 'Pessoas com deficiência física, sensorial, intelectual ou mental.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'PcD',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 10.048/2000 e Lei nº 13.146/2015',
                'ordem' => 3,
                'ativo' => true,
            ],
            [
                'nome' => 'Transtorno do Espectro Autista (TEA)',
                'descricao' => 'Pessoa com TEA ou acompanhante responsável.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'TEA',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 12.764/2012 e Lei nº 14.626/2023',
                'ordem' => 4,
                'ativo' => true,
            ],
            [
                'nome' => 'Gestante',
                'descricao' => 'Mulher gestante em qualquer período da gravidez.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'GS',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 10.048/2000',
                'ordem' => 5,
                'ativo' => true,
            ],
            [
                'nome' => 'Lactante',
                'descricao' => 'Mãe que amamenta.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'LC',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 10.048/2000',
                'ordem' => 6,
                'ativo' => true,
            ],
            [
                'nome' => 'Pessoa com criança de colo',
                'descricao' => 'Responsável acompanhado de criança de colo.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'CC',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 10.048/2000',
                'ordem' => 7,
                'ativo' => true,
            ],
            [
                'nome' => 'Mobilidade reduzida',
                'descricao' => 'Pessoa com dificuldade temporária ou permanente de locomoção.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'MR',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 14.626/2023',
                'ordem' => 8,
                'ativo' => true,
            ],
            [
                'nome' => 'Pessoa obesa',
                'descricao' => 'Atendimento prioritário previsto em lei federal.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'OB',
                'cor' => 'sky',
                'exige_comprovante' => false,
                'exibir_no_painel' => false,
                'base_legal' => 'Lei nº 10.048/2000',
                'ordem' => 9,
                'ativo' => true,
            ],
            [
                'nome' => 'Doador de sangue',
                'descricao' => 'Comprovante de doação válido por até 120 dias. Atendido após os demais prioritários.',
                'nivel_prioridade' => NivelPrioridade::Subsequente,
                'sigla' => 'DS',
                'cor' => 'violet',
                'exige_comprovante' => true,
                'exibir_no_painel' => true,
                'base_legal' => 'Lei nº 14.626/2023',
                'ordem' => 10,
                'ativo' => true,
            ],
            [
                'nome' => 'Policial',
                'descricao' => 'Opcional — ativar somente se houver legislação local ou política interna aplicável.',
                'nivel_prioridade' => NivelPrioridade::Legal,
                'sigla' => 'PL',
                'cor' => 'neutral',
                'exige_comprovante' => true,
                'exibir_no_painel' => false,
                'base_legal' => 'Legislação local / institucional',
                'ordem' => 20,
                'ativo' => false,
            ],
        ];

        foreach ($tipos as $tipo) {
            TipoPrioridade::query()->updateOrCreate(
                ['nome' => $tipo['nome']],
                $tipo,
            );
        }

        foreach (range(1, 4) as $numero) {
            Guiche::query()->updateOrCreate(
                ['numero' => $numero],
                [
                    'nome' => 'Guichê '.str_pad((string) $numero, 2, '0', STR_PAD_LEFT),
                    'status' => GuicheStatus::Ativo,
                    'grupo_atendimento_id' => $numero === 4 ? $prioritario->id : null,
                    'exclusivo_grupo' => false,
                    'ativo' => true,
                ],
            );
        }

        ConfiguracaoAtendimento::query()->updateOrCreate(
            ['nome' => 'Padrão'],
            [
                'estrategia' => EstrategiaFila::HibridoComAfinidade,
                'quantidade_comum' => 2,
                'quantidade_prioritaria' => 1,
                'tempo_maximo_espera_comum_minutos' => 45,
                'tempo_maximo_espera_prioritario_minutos' => 15,
                'tempo_rechamada_segundos' => 30,
                'maximo_rechamadas' => 3,
                'permitir_rechamada_ausente' => true,
                'quantidade_ultimas_chamadas' => 6,
                'usar_audio' => true,
                'nome_unidade' => 'Atendimento ao Público',
                'mensagem_painel' => 'Atendimento prioritário garantido conforme a Lei nº 10.048/2000, Estatuto da Pessoa Idosa (80+) e Lei nº 14.626/2023.',
                'tema_painel' => 'escuro',
                'exibir_fila_painel' => true,
                'exibir_tempo_estimado_painel' => true,
                'intervalo_atualizacao_segundos' => 3,
                'ativo' => true,
            ],
        );
    }
}
