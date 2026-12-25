<?php

use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Models\Chamada;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('rota publica de exclusao direta de senha foi removida', function () {
    $senha = Senha::factory()->create();

    $this->delete("/senhas/{$senha->id}")->assertNotFound();
    expect($senha->refresh()->status)->toBe(SenhaStatus::Aguardando);
});

test('cidadao pode emitir acompanhar e cancelar propria senha pelo token', function () {
    $grupo = GrupoAtendimento::factory()->create(['prefixo' => 'A', 'ativo' => true]);

    $this->post('/senhas', ['grupo_atendimento_id' => $grupo->id])
        ->assertRedirect('/senhas');

    $senha = Senha::query()->firstOrFail();

    $this->get("/acompanhar/{$senha->token}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('atendimento/AcompanharSenha')
            ->where('senha.codigo', $senha->codigo)
            ->where('senha.pode_cancelar', true));

    $this->post("/acompanhar/{$senha->token}/cancelar")
        ->assertRedirect("/acompanhar/{$senha->token}");

    expect($senha->refresh()->status)->toBe(SenhaStatus::Cancelada);
});

test('painel publico nao duplica chamada atual, exibe guiches e protege dados sensiveis (LGPD)', function () {
    $user = User::factory()->create();
    $grupo = GrupoAtendimento::factory()->prioritario()->create(['prefixo' => 'P']);
    $tipoSensivel = TipoPrioridade::factory()->create([
        'nome' => 'Condição Sensível Teste',
        'nivel_prioridade' => NivelPrioridade::Legal,
        'exibir_no_painel' => false,
    ]);
    $guiche1 = Guiche::factory()->create(['numero' => 1, 'nome' => 'Guichê 01']);
    $guiche2 = Guiche::factory()->create(['numero' => 2, 'nome' => 'Guichê 02']);

    $senha1 = Senha::factory()->create([
        'grupo_atendimento_id' => $grupo->id,
        'tipo_prioridade_id' => $tipoSensivel->id,
        'nivel_prioridade' => NivelPrioridade::Legal,
        'codigo' => 'P001',
        'status' => SenhaStatus::Finalizada,
        'guiche_id' => $guiche1->id,
        'chamada_em' => now()->subMinutes(5),
    ]);

    $senha2 = Senha::factory()->create([
        'grupo_atendimento_id' => $grupo->id,
        'tipo_prioridade_id' => $tipoSensivel->id,
        'nivel_prioridade' => NivelPrioridade::Legal,
        'codigo' => 'P002',
        'status' => SenhaStatus::Chamada,
        'guiche_id' => $guiche2->id,
        'chamada_em' => now(),
    ]);

    Chamada::factory()->create(['senha_id' => $senha1->id, 'guiche_id' => $guiche1->id, 'user_id' => $user->id, 'chamada_em' => now()->subMinutes(5)]);
    Chamada::factory()->create(['senha_id' => $senha2->id, 'guiche_id' => $guiche2->id, 'user_id' => $user->id, 'chamada_em' => now()->subMinute()]);
    Chamada::factory()->create(['senha_id' => $senha2->id, 'guiche_id' => $guiche2->id, 'user_id' => $user->id, 'tipo' => 'repeticao', 'chamada_em' => now()]);

    ConfiguracaoAtendimento::factory()->create(['quantidade_ultimas_chamadas' => 5, 'ativo' => true]);

    $this->get('/painel-publico')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('atendimento/PainelPublico')
            ->where('chamadaAtual.senha.codigo', 'P002')
            ->where('chamadaAtual.senha.prioridade_publica', 'Prioritário')
            ->has('ultimasChamadas', 1)
            ->where('ultimasChamadas.0.senha.codigo', 'P001')
            ->has('guichesAtivos', 2));
});

test('cadastros sao restritos a administradores', function () {
    $atendente = User::factory()->create(['tipo' => 'atendente']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($atendente)->get('/grupos-atendimento')->assertForbidden();
    $this->actingAs($atendente)->post('/grupos-atendimento', [
        'nome' => 'Novo',
        'prefixo' => 'N',
        'prioridade' => 1,
        'peso_chamada' => 1,
        'nivel_prioridade' => 4,
    ])->assertForbidden();

    $this->actingAs($admin)->get('/grupos-atendimento')->assertOk();
    $this->actingAs($admin)->post('/grupos-atendimento', [
        'nome' => 'Novo',
        'prefixo' => 'N',
        'prioridade' => 1,
        'peso_chamada' => 1,
        'nivel_prioridade' => 4,
        'ativo' => 1,
    ])->assertRedirect('/grupos-atendimento');

    expect(GrupoAtendimento::query()->where('prefixo', 'N')->first()?->ativo)->toBeTrue();
});

test('dashboard exibe metricas de sla e distribuicao por nivel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('metricas.tmeMinutos')
            ->has('metricas.tmaMinutos')
            ->has('metricas.taxaAusencia')
            ->has('porNivel', 4)
            ->has('porHora')
            ->has('produtividadeGuiches'));
});
