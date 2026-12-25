<?php

namespace Database\Seeders;

use App\Enums\AtendimentoStatus;
use App\Enums\ChamadaTipo;
use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Enums\UserTipo;
use App\Models\Atendimento;
use App\Models\Chamada;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AtendimentoDemoSeeder extends Seeder
{
    /**
     * Popula um cenário demonstrativo completo com múltiplos guichês, atendentes,
     * todos os públicos previstos em lei e senhas em todos os status do fluxo.
     */
    public function run(): void
    {
        $this->call(AtendimentoSeeder::class);

        $hoje = today();
        $agora = CarbonImmutable::now();

        $comum = GrupoAtendimento::query()->where('prefixo', 'A')->firstOrFail();
        $prioritario = GrupoAtendimento::query()->where('prefixo', 'P')->firstOrFail();
        $especial = GrupoAtendimento::query()->where('prefixo', 'SP')->firstOrFail();

        $tipos = TipoPrioridade::query()->get()->keyBy('nome');

        $atendentes = $this->seedAtendentes();
        $guiches = $this->seedGuiches($atendentes, $prioritario, $especial);

        // Senhas expiradas de ontem (demonstra o comando atendimento:encerrar-dia)
        $this->upsertSenha(
            grupo: $comum,
            numero: 91,
            data: $hoje->subDay(),
            status: SenhaStatus::Expirada,
            nivel: NivelPrioridade::Geral,
            emitidaEm: $hoje->subDay()->setTime(16, 40),
            observacao: 'Não chamada até o encerramento do expediente anterior.',
        );
        $this->upsertSenha(
            grupo: $prioritario,
            numero: 24,
            data: $hoje->subDay(),
            status: SenhaStatus::Expirada,
            nivel: NivelPrioridade::Legal,
            tipo: $tipos->get('Idoso (60 a 79 anos)'),
            emitidaEm: $hoje->subDay()->setTime(17, 5),
        );

        // ============================================================
        // 1. SENHAS JÁ ATENDIDAS / AUSENTES / CANCELADAS HOJE
        //    (preenchem Dashboard TME/TMA/gráfico por hora e Últimas Chamadas da TV)
        // ============================================================
        $historico = [
            [
                'grupo' => $comum, 'numero' => 1, 'tipo' => null, 'nivel' => NivelPrioridade::Geral,
                'guiche' => $guiches[1], 'atendente' => $atendentes[0],
                'emitida_min' => 155, 'espera_min' => 8, 'duracao_min' => 6,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Emissão de 2ª via concluída.',
            ],
            [
                'grupo' => $prioritario, 'numero' => 1, 'tipo' => $tipos->get('Idoso (60 a 79 anos)'), 'nivel' => NivelPrioridade::Legal,
                'guiche' => $guiches[4], 'atendente' => $atendentes[3],
                'emitida_min' => 140, 'espera_min' => 3, 'duracao_min' => 8,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Atualização cadastral realizada.',
            ],
            [
                'grupo' => $comum, 'numero' => 2, 'tipo' => null, 'nivel' => NivelPrioridade::Geral,
                'guiche' => $guiches[2], 'atendente' => $atendentes[1],
                'emitida_min' => 125, 'espera_min' => 11, 'duracao_min' => 5,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Protocolo entregue.',
            ],
            [
                'grupo' => $especial, 'numero' => 1, 'tipo' => $tipos->get('Idoso 80+ (Especial)'), 'nivel' => NivelPrioridade::Especial,
                'guiche' => $guiches[5], 'atendente' => $atendentes[4],
                'emitida_min' => 110, 'espera_min' => 1, 'duracao_min' => 9,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Atendimento especial concluído com acompanhante.',
            ],
            [
                'grupo' => $comum, 'numero' => 3, 'tipo' => null, 'nivel' => NivelPrioridade::Geral,
                'guiche' => $guiches[3], 'atendente' => $atendentes[2],
                'emitida_min' => 98, 'espera_min' => 10, 'duracao_min' => 2,
                'status' => SenhaStatus::Ausente, 'rechamadas' => 3,
                'obs' => 'Não compareceu após 3 rechamadas.',
            ],
            [
                'grupo' => $prioritario, 'numero' => 2, 'tipo' => $tipos->get('Gestante'), 'nivel' => NivelPrioridade::Legal,
                'guiche' => $guiches[4], 'atendente' => $atendentes[3],
                'emitida_min' => 86, 'espera_min' => 4, 'duracao_min' => 2,
                'status' => SenhaStatus::Ausente, 'rechamadas' => 2,
                'obs' => 'Ausente no momento da chamada.',
            ],
            [
                'grupo' => $prioritario, 'numero' => 3, 'tipo' => $tipos->get('Pessoa com Deficiência (PcD)'), 'nivel' => NivelPrioridade::Legal,
                'guiche' => $guiches[4], 'atendente' => $atendentes[3],
                'emitida_min' => 74, 'espera_min' => 3, 'duracao_min' => 7,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Atendimento acessível finalizado.',
            ],
            [
                'grupo' => $comum, 'numero' => 4, 'tipo' => null, 'nivel' => NivelPrioridade::Geral,
                'guiche' => $guiches[1], 'atendente' => $atendentes[0],
                'emitida_min' => 62, 'espera_min' => 14, 'duracao_min' => 6,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Solicitação registrada no sistema.',
            ],
            [
                'grupo' => $prioritario, 'numero' => 4, 'tipo' => $tipos->get('Doador de sangue'), 'nivel' => NivelPrioridade::Subsequente,
                'guiche' => $guiches[2], 'atendente' => $atendentes[1],
                'emitida_min' => 48, 'espera_min' => 6, 'duracao_min' => 5,
                'status' => SenhaStatus::Finalizada, 'obs' => 'Comprovante de doação conferido (válido — 120 dias).',
            ],
            [
                'grupo' => $comum, 'numero' => 5, 'tipo' => null, 'nivel' => NivelPrioridade::Geral,
                'guiche' => null, 'atendente' => null,
                'emitida_min' => 40, 'espera_min' => 0, 'duracao_min' => 0,
                'status' => SenhaStatus::Cancelada, 'obs' => 'Cidadão cancelou pelo celular.',
            ],
        ];

        foreach ($historico as $item) {
            $emitida = $agora->subMinutes($item['emitida_min']);
            $chamada = $item['guiche'] ? $emitida->addMinutes($item['espera_min']) : null;
            $finalizada = $chamada ? $chamada->addMinutes($item['duracao_min']) : null;
            $rechamadas = $item['rechamadas'] ?? 0;

            $senha = $this->upsertSenha(
                grupo: $item['grupo'],
                numero: $item['numero'],
                data: $hoje,
                status: $item['status'],
                nivel: $item['nivel'],
                tipo: $item['tipo'],
                emitidaEm: $emitida,
                chamadaEm: $chamada,
                guiche: $item['guiche'],
                rechamadas: $rechamadas,
            );

            if ($item['guiche'] !== null) {
                $this->resetChamadas($senha, $item['guiche'], $item['atendente'], $chamada, $rechamadas);

                $atendimentoStatus = $item['status'] === SenhaStatus::Ausente
                    ? AtendimentoStatus::Ausente
                    : AtendimentoStatus::Finalizado;

                Atendimento::query()->updateOrCreate(
                    ['senha_id' => $senha->id],
                    [
                        'guiche_id' => $item['guiche']->id,
                        'user_id' => $item['atendente']->id,
                        'iniciado_em' => $chamada->addSeconds(20),
                        'finalizado_em' => $finalizada,
                        'status' => $atendimentoStatus,
                        'observacao' => $item['obs'],
                    ],
                );
            }
        }

        // ============================================================
        // 2. SENHAS EM ATENDIMENTO AGORA (Guichês 01 e 02)
        // ============================================================
        $emAtendimento1 = $this->upsertSenha(
            grupo: $comum,
            numero: 6,
            data: $hoje,
            status: SenhaStatus::Atendendo,
            nivel: NivelPrioridade::Geral,
            emitidaEm: $agora->subMinutes(22),
            chamadaEm: $agora->subMinutes(7),
            guiche: $guiches[1],
        );
        $this->resetChamadas($emAtendimento1, $guiches[1], $atendentes[0], $agora->subMinutes(7));
        Atendimento::query()->updateOrCreate(
            ['senha_id' => $emAtendimento1->id],
            [
                'guiche_id' => $guiches[1]->id,
                'user_id' => $atendentes[0]->id,
                'iniciado_em' => $agora->subMinutes(6),
                'finalizado_em' => null,
                'status' => AtendimentoStatus::EmAtendimento,
                'observacao' => null,
            ],
        );

        $emAtendimento2 = $this->upsertSenha(
            grupo: $prioritario,
            numero: 5,
            data: $hoje,
            status: SenhaStatus::Atendendo,
            nivel: NivelPrioridade::Legal,
            tipo: $tipos->get('Transtorno do Espectro Autista (TEA)'),
            emitidaEm: $agora->subMinutes(16),
            chamadaEm: $agora->subMinutes(4),
            guiche: $guiches[2],
            observacao: 'Atendimento em ambiente calmo.',
        );
        $this->resetChamadas($emAtendimento2, $guiches[2], $atendentes[1], $agora->subMinutes(4));
        Atendimento::query()->updateOrCreate(
            ['senha_id' => $emAtendimento2->id],
            [
                'guiche_id' => $guiches[2]->id,
                'user_id' => $atendentes[1]->id,
                'iniciado_em' => $agora->subMinutes(3),
                'finalizado_em' => null,
                'status' => AtendimentoStatus::EmAtendimento,
                'observacao' => null,
            ],
        );

        // ============================================================
        // 3. CHAMADA ATUAL NO PAINEL PÚBLICO / TV (Guichê 04 — Especial 80+)
        // ============================================================
        $chamadaAtual = $this->upsertSenha(
            grupo: $especial,
            numero: 2,
            data: $hoje,
            status: SenhaStatus::Chamada,
            nivel: NivelPrioridade::Especial,
            tipo: $tipos->get('Idoso 80+ (Especial)'),
            emitidaEm: $agora->subMinutes(4),
            chamadaEm: $agora->subSeconds(25),
            guiche: $guiches[4],
            rechamadas: 1,
            observacao: 'Prioridade especial — conferir documento.',
        );
        $this->resetChamadas($chamadaAtual, $guiches[4], $atendentes[3], $agora->subSeconds(25), 1);

        // ============================================================
        // 4. FILA AGUARDANDO — TODOS OS PÚBLICOS LEGAIS + AGING + TRANSFERIDA
        // ============================================================
        $fila = [
            // Nível 1 — Especial 80+
            [
                'grupo' => $especial, 'numero' => 3, 'nivel' => NivelPrioridade::Especial,
                'tipo' => $tipos->get('Idoso 80+ (Especial)'), 'espera_min' => 2,
                'obs' => 'Acompanhado de familiar.',
            ],
            // Nível 2 — Todos os grupos da prioridade legal federal
            [
                'grupo' => $prioritario, 'numero' => 6, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Idoso (60 a 79 anos)'), 'espera_min' => 11,
            ],
            [
                'grupo' => $prioritario, 'numero' => 7, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Pessoa com Deficiência (PcD)'), 'espera_min' => 9,
            ],
            [
                'grupo' => $prioritario, 'numero' => 8, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Transtorno do Espectro Autista (TEA)'), 'espera_min' => 8,
                'obs' => 'Portando cordão de girassol.',
            ],
            [
                'grupo' => $prioritario, 'numero' => 9, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Gestante'), 'espera_min' => 7,
            ],
            [
                'grupo' => $prioritario, 'numero' => 10, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Lactante'), 'espera_min' => 6,
            ],
            [
                'grupo' => $prioritario, 'numero' => 11, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Pessoa com criança de colo'), 'espera_min' => 5,
            ],
            [
                'grupo' => $prioritario, 'numero' => 12, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Mobilidade reduzida'), 'espera_min' => 4,
                'obs' => 'Uso de muletas — preferir térreo.',
            ],
            [
                'grupo' => $prioritario, 'numero' => 13, 'nivel' => NivelPrioridade::Legal,
                'tipo' => $tipos->get('Pessoa obesa'), 'espera_min' => 3,
            ],
            // Nível 3 — Prioridade subsequente (Doador de sangue — após níveis 1 e 2)
            [
                'grupo' => $prioritario, 'numero' => 14, 'nivel' => NivelPrioridade::Subsequente,
                'tipo' => $tipos->get('Doador de sangue'), 'espera_min' => 12,
                'obs' => 'Apresentar comprovante válido (120 dias).',
            ],
            // Nível 4 — Comum (inclui 1 senha envelhecida > 45min + 1 transferida)
            [
                'grupo' => $comum, 'numero' => 7, 'nivel' => NivelPrioridade::Geral,
                'tipo' => null, 'espera_min' => 52,
                'obs' => 'Aguardando há mais de 45 min (aging anti-inanição).',
            ],
            [
                'grupo' => $comum, 'numero' => 8, 'nivel' => NivelPrioridade::Geral,
                'tipo' => null, 'espera_min' => 19,
                'origem_guiche' => $guiches[1],
                'transferida_em' => $agora->subMinutes(3),
                'obs' => 'Transferida da triagem para conferência documental.',
            ],
            [
                'grupo' => $comum, 'numero' => 9, 'nivel' => NivelPrioridade::Geral,
                'tipo' => null, 'espera_min' => 13,
            ],
            [
                'grupo' => $comum, 'numero' => 10, 'nivel' => NivelPrioridade::Geral,
                'tipo' => null, 'espera_min' => 6,
            ],
        ];

        foreach ($fila as $item) {
            $this->upsertSenha(
                grupo: $item['grupo'],
                numero: $item['numero'],
                data: $hoje,
                status: SenhaStatus::Aguardando,
                nivel: $item['nivel'],
                tipo: $item['tipo'],
                emitidaEm: $agora->subMinutes($item['espera_min']),
                origemGuiche: $item['origem_guiche'] ?? null,
                transferidaEm: $item['transferida_em'] ?? null,
                observacao: $item['obs'] ?? null,
            );
        }
    }

    /**
     * @return list<User>
     */
    private function seedAtendentes(): array
    {
        $lista = [
            ['email' => 'ana.souza@atendimentos.local', 'name' => 'Ana Souza', 'tipo' => UserTipo::Atendente],
            ['email' => 'bruno.lima@atendimentos.local', 'name' => 'Bruno Lima', 'tipo' => UserTipo::Atendente],
            ['email' => 'carla.mendes@atendimentos.local', 'name' => 'Carla Mendes', 'tipo' => UserTipo::Atendente],
            ['email' => 'diego.alves@atendimentos.local', 'name' => 'Diego Alves', 'tipo' => UserTipo::Atendente],
            ['email' => 'elena.rocha@atendimentos.local', 'name' => 'Elena Rocha', 'tipo' => UserTipo::Admin],
            ['email' => 'felipe.costa@atendimentos.local', 'name' => 'Felipe Costa', 'tipo' => UserTipo::Atendente],
        ];

        return array_map(
            fn (array $dados): User => User::query()->updateOrCreate(
                ['email' => $dados['email']],
                [
                    'name' => $dados['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'tipo' => $dados['tipo'],
                    'ativo' => true,
                ],
            ),
            $lista,
        );
    }

    /**
     * @param  list<User>  $atendentes
     * @return array<int, Guiche>
     */
    private function seedGuiches(array $atendentes, GrupoAtendimento $prioritario, GrupoAtendimento $especial): array
    {
        $configuracao = [
            1 => [
                'nome' => 'Guichê 01',
                'status' => GuicheStatus::Ativo,
                'grupo_id' => null,
                'exclusivo' => false,
                'user' => $atendentes[0],
                'motivo_pausa' => null,
                'pausado_em' => null,
            ],
            2 => [
                'nome' => 'Guichê 02',
                'status' => GuicheStatus::Ativo,
                'grupo_id' => null,
                'exclusivo' => false,
                'user' => $atendentes[1],
                'motivo_pausa' => null,
                'pausado_em' => null,
            ],
            3 => [
                'nome' => 'Guichê 03',
                'status' => GuicheStatus::Ativo,
                'grupo_id' => null,
                'exclusivo' => false,
                'user' => $atendentes[2],
                'motivo_pausa' => null,
                'pausado_em' => null,
            ],
            4 => [
                'nome' => 'Guichê 04',
                'status' => GuicheStatus::Ativo,
                'grupo_id' => $prioritario->id,
                'exclusivo' => false, // Modelo híbrido: preferência com transbordo
                'user' => $atendentes[3],
                'motivo_pausa' => null,
                'pausado_em' => null,
            ],
            5 => [
                'nome' => 'Guichê 05',
                'status' => GuicheStatus::Ativo,
                'grupo_id' => $especial->id,
                'exclusivo' => true, // Exclusivo para atendimento assistido / 80+
                'user' => $atendentes[4],
                'motivo_pausa' => null,
                'pausado_em' => null,
            ],
            6 => [
                'nome' => 'Guichê 06',
                'status' => GuicheStatus::Pausado,
                'grupo_id' => null,
                'exclusivo' => false,
                'user' => $atendentes[5],
                'motivo_pausa' => 'Almoço',
                'pausado_em' => now()->subMinutes(15),
            ],
        ];

        $guiches = [];

        foreach ($configuracao as $numero => $dados) {
            $guiches[$numero] = Guiche::query()->updateOrCreate(
                ['numero' => $numero],
                [
                    'nome' => $dados['nome'],
                    'status' => $dados['status'],
                    'grupo_atendimento_id' => $dados['grupo_id'],
                    'exclusivo_grupo' => $dados['exclusivo'],
                    'user_id' => $dados['user']->id,
                    'motivo_pausa' => $dados['motivo_pausa'],
                    'pausado_em' => $dados['pausado_em'],
                    'ativo' => true,
                ],
            );
        }

        return $guiches;
    }

    private function upsertSenha(
        GrupoAtendimento $grupo,
        int $numero,
        CarbonImmutable $data,
        SenhaStatus $status,
        NivelPrioridade $nivel,
        ?TipoPrioridade $tipo = null,
        ?CarbonImmutable $emitidaEm = null,
        ?CarbonImmutable $chamadaEm = null,
        ?Guiche $guiche = null,
        ?Guiche $origemGuiche = null,
        int $rechamadas = 0,
        ?CarbonImmutable $transferidaEm = null,
        ?string $observacao = null,
    ): Senha {
        $codigo = $grupo->prefixo.str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
        $existente = Senha::query()
            ->where('codigo', $codigo)
            ->whereDate('data_referencia', $data)
            ->first();

        $dados = [
            'grupo_atendimento_id' => $grupo->id,
            'tipo_prioridade_id' => $tipo?->id,
            'nivel_prioridade' => $nivel,
            'numero' => $numero,
            'status' => $status,
            'emitida_em' => $emitidaEm ?? now(),
            'chamada_em' => $chamadaEm,
            'guiche_id' => $guiche?->id,
            'origem_guiche_id' => $origemGuiche?->id,
            'rechamadas_count' => $rechamadas,
            'transferida_em' => $transferidaEm,
            'observacao_triagem' => $observacao,
        ];

        if ($existente) {
            $existente->update($dados);

            return $existente;
        }

        return Senha::query()->create(array_merge($dados, [
            'codigo' => $codigo,
            'token' => Str::random(32),
            'data_referencia' => $data,
        ]));
    }

    private function resetChamadas(
        Senha $senha,
        Guiche $guiche,
        User $user,
        CarbonImmutable $ultimaChamadaEm,
        int $rechamadas = 0,
    ): void {
        Chamada::query()->whereBelongsTo($senha)->delete();

        $primeira = $rechamadas > 0
            ? $ultimaChamadaEm->subSeconds($rechamadas * 30)
            : $ultimaChamadaEm;

        Chamada::query()->create([
            'senha_id' => $senha->id,
            'guiche_id' => $guiche->id,
            'user_id' => $user->id,
            'tipo' => ChamadaTipo::Chamada,
            'chamada_em' => $primeira,
        ]);

        for ($i = 1; $i <= $rechamadas; $i++) {
            Chamada::query()->create([
                'senha_id' => $senha->id,
                'guiche_id' => $guiche->id,
                'user_id' => $user->id,
                'tipo' => ChamadaTipo::Repeticao,
                'chamada_em' => $primeira->addSeconds($i * 30),
            ]);
        }
    }
}
