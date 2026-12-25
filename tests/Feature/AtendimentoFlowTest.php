<?php

use App\Enums\AtendimentoStatus;
use App\Enums\EstrategiaFila;
use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Exceptions\FilaAtendimentoException;
use App\Models\Atendimento;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use App\Models\User;
use App\Services\FilaAtendimentoService;

test('emite chama repete inicia e finaliza uma senha', function () {
    $service = app(FilaAtendimentoService::class);
    $user = User::factory()->create();

    $comum = GrupoAtendimento::factory()->create([
        'nome' => 'Comum',
        'prefixo' => 'A',
        'prioridade' => 1,
        'peso_chamada' => 2,
        'eh_prioritario' => false,
        'nivel_prioridade' => NivelPrioridade::Geral,
    ]);

    $prioritario = GrupoAtendimento::factory()->prioritario()->create([
        'nome' => 'Prioritário',
        'prefixo' => 'P',
        'prioridade' => 2,
        'peso_chamada' => 1,
    ]);

    $tipoPrioridade = TipoPrioridade::factory()->create(['nome' => 'Idoso']);
    $guiche = Guiche::factory()->create(['grupo_atendimento_id' => null]);

    ConfiguracaoAtendimento::factory()->create([
        'estrategia' => EstrategiaFila::Alternancia,
        'quantidade_comum' => 2,
        'quantidade_prioritaria' => 1,
        'ativo' => true,
    ]);

    $primeira = $service->emitirSenha($comum);
    $segunda = $service->emitirSenha($comum);
    $prioritaria = $service->emitirSenha($prioritario, $tipoPrioridade->id);

    expect($primeira->codigo)->toBe('A001')
        ->and($primeira->token)->not->toBeEmpty()
        ->and($segunda->codigo)->toBe('A002')
        ->and($prioritaria->codigo)->toBe('P001');

    $chamada = $service->chamarProxima($guiche, $user);
    expect($chamada?->codigo)->toBe('A001');

    $service->repetirChamada($chamada, $guiche, $user);
    expect($chamada->refresh()->status)->toBe(SenhaStatus::Chamada)
        ->and($chamada->rechamadas_count)->toBe(1)
        ->and($chamada->chamadas()->count())->toBe(2);

    $atendimento = $service->iniciarAtendimento($chamada, $guiche, $user);
    expect($atendimento)->toBeInstanceOf(Atendimento::class)
        ->and($chamada->refresh()->status)->toBe(SenhaStatus::Atendendo);

    $service->finalizarAtendimento($atendimento, AtendimentoStatus::Finalizado, 'Concluído');

    expect($atendimento->refresh()->status)->toBe(AtendimentoStatus::Finalizado)
        ->and($atendimento->observacao)->toBe('Concluído')
        ->and($chamada->refresh()->status)->toBe(SenhaStatus::Finalizada);
});

test('respeita hierarquia legal brasileira 80+ > legal > doador > comum', function () {
    $service = app(FilaAtendimentoService::class);
    $user = User::factory()->create();

    $comum = GrupoAtendimento::factory()->create(['prefixo' => 'A', 'eh_prioritario' => false, 'nivel_prioridade' => NivelPrioridade::Geral]);
    $prioritario = GrupoAtendimento::factory()->prioritario(NivelPrioridade::Legal)->create(['prefixo' => 'P']);
    $especial = GrupoAtendimento::factory()->prioritario(NivelPrioridade::Especial)->create(['prefixo' => 'SP']);

    $tipo80 = TipoPrioridade::factory()->create(['nome' => 'Idoso 80+', 'nivel_prioridade' => NivelPrioridade::Especial]);
    $tipoGestante = TipoPrioridade::factory()->create(['nome' => 'Gestante', 'nivel_prioridade' => NivelPrioridade::Legal]);
    $tipoDoador = TipoPrioridade::factory()->create(['nome' => 'Doador de sangue', 'nivel_prioridade' => NivelPrioridade::Subsequente]);

    $guiche = Guiche::factory()->create(['grupo_atendimento_id' => null]);

    ConfiguracaoAtendimento::factory()->create([
        'estrategia' => EstrategiaFila::PrioridadeAbsoluta,
        'ativo' => true,
    ]);

    // Emite selecionando "Comum" com prioridade — deve rotear automaticamente
    $sComum = $service->emitirSenha($comum);
    $sDoador = $service->emitirSenha($comum, $tipoDoador->id);
    $sGestante = $service->emitirSenha($comum, $tipoGestante->id);
    $s80 = $service->emitirSenha($comum, $tipo80->id);

    expect($sComum->grupo_atendimento_id)->toBe($comum->id)
        ->and($sDoador->nivel_prioridade)->toBe(NivelPrioridade::Subsequente)
        ->and($sGestante->grupo_atendimento_id)->toBe($prioritario->id)
        ->and($s80->grupo_atendimento_id)->toBe($especial->id);

    $ordem = [];
    for ($i = 0; $i < 4; $i++) {
        $c = $service->chamarProxima($guiche, $user);
        $ordem[] = $c?->codigo;
        $at = $service->iniciarAtendimento($c, $guiche, $user);
        $service->finalizarAtendimento($at, AtendimentoStatus::Finalizado);
    }

    expect($ordem)->toBe([$s80->codigo, $sGestante->codigo, $sDoador->codigo, $sComum->codigo]);
});

test('alternancia 2:2 respeita multiplas prioritarias e ignora repeticoes', function () {
    $service = app(FilaAtendimentoService::class);
    $user = User::factory()->create();

    $comum = GrupoAtendimento::factory()->create(['prefixo' => 'A', 'eh_prioritario' => false, 'nivel_prioridade' => NivelPrioridade::Geral]);
    $prioritario = GrupoAtendimento::factory()->prioritario()->create(['prefixo' => 'P']);
    $guiche = Guiche::factory()->create(['grupo_atendimento_id' => null]);

    ConfiguracaoAtendimento::factory()->create([
        'estrategia' => EstrategiaFila::Alternancia,
        'quantidade_comum' => 2,
        'quantidade_prioritaria' => 2,
        'ativo' => true,
    ]);

    $service->emitirSenha($comum); // A001
    $service->emitirSenha($comum); // A002
    $service->emitirSenha($comum); // A003
    $service->emitirSenha($prioritario); // P001
    $service->emitirSenha($prioritario); // P002

    $sequencia = [];
    for ($i = 0; $i < 5; $i++) {
        $c = $service->chamarProxima($guiche, $user);
        if ($i === 0) {
            // Repete A001 duas vezes — não pode contar no ciclo de alternância!
            $service->repetirChamada($c, $guiche, $user);
            $service->repetirChamada($c, $guiche, $user);
        }
        $sequencia[] = $c?->codigo;
        $at = $service->iniciarAtendimento($c, $guiche, $user);
        $service->finalizarAtendimento($at, AtendimentoStatus::Finalizado);
    }

    expect($sequencia)->toBe(['A001', 'A002', 'P001', 'P002', 'A003']);
});

test('modelo hibrido faz transbordo quando fila preferencial esta vazia e respeita guiche exclusivo', function () {
    $service = app(FilaAtendimentoService::class);
    $user = User::factory()->create();

    $comum = GrupoAtendimento::factory()->create(['prefixo' => 'A', 'eh_prioritario' => false, 'nivel_prioridade' => NivelPrioridade::Geral]);
    $prioritario = GrupoAtendimento::factory()->prioritario()->create(['prefixo' => 'P']);

    $guicheHibrido = Guiche::factory()->create(['grupo_atendimento_id' => $prioritario->id, 'exclusivo_grupo' => false]);
    $guicheExclusivo = Guiche::factory()->create(['grupo_atendimento_id' => $prioritario->id, 'exclusivo_grupo' => true]);

    ConfiguracaoAtendimento::factory()->create([
        'estrategia' => EstrategiaFila::HibridoComAfinidade,
        'ativo' => true,
    ]);

    $service->emitirSenha($comum); // Só há comum na fila

    expect($service->chamarProxima($guicheExclusivo, $user))->toBeNull();
    expect($service->chamarProxima($guicheHibrido, $user)?->codigo)->toBe('A001');
});

test('bloqueia chamada em guiche pausado e permite transferir e expirar senhas antigas', function () {
    $service = app(FilaAtendimentoService::class);
    $user = User::factory()->create();

    $grupoA = GrupoAtendimento::factory()->create(['prefixo' => 'A']);
    $grupoB = GrupoAtendimento::factory()->create(['prefixo' => 'B']);
    $guichePausado = Guiche::factory()->create(['status' => GuicheStatus::Pausado]);
    $guicheAtivo = Guiche::factory()->create(['status' => GuicheStatus::Ativo]);

    $senha = $service->emitirSenha($grupoA);

    expect(fn () => $service->chamarProxima($guichePausado, $user))
        ->toThrow(FilaAtendimentoException::class);

    $chamada = $service->chamarProxima($guicheAtivo, $user);
    $transferida = $service->transferirSenha($chamada, $grupoB, $guicheAtivo, 'Encaminhado ao setor B');

    expect($transferida->status)->toBe(SenhaStatus::Aguardando)
        ->and($transferida->grupo_atendimento_id)->toBe($grupoB->id)
        ->and($transferida->origem_guiche_id)->toBe($guicheAtivo->id);

    $antiga = Senha::factory()->create([
        'grupo_atendimento_id' => $grupoA->id,
        'data_referencia' => today()->subDay(),
        'status' => SenhaStatus::Aguardando,
    ]);

    $this->artisan('atendimento:encerrar-dia')->assertSuccessful();

    expect($antiga->refresh()->status)->toBe(SenhaStatus::Expirada)
        ->and($senha->refresh()->status)->toBe(SenhaStatus::Aguardando);
});

test('rejeita espera excessiva promovendo senha comum envelhecida', function () {
    $service = app(FilaAtendimentoService::class);
    $user = User::factory()->create();

    $comum = GrupoAtendimento::factory()->create(['prefixo' => 'A', 'eh_prioritario' => false, 'nivel_prioridade' => NivelPrioridade::Geral]);
    $prioritario = GrupoAtendimento::factory()->prioritario()->create(['prefixo' => 'P']);
    $guiche = Guiche::factory()->create(['grupo_atendimento_id' => null]);

    ConfiguracaoAtendimento::factory()->create([
        'estrategia' => EstrategiaFila::PrioridadeAbsoluta,
        'tempo_maximo_espera_comum_minutos' => 30,
        'ativo' => true,
    ]);

    $antiga = $service->emitirSenha($comum);
    $antiga->forceFill(['emitida_em' => now()->subMinutes(50)])->save();

    $service->emitirSenha($prioritario);

    expect($service->chamarProxima($guiche, $user)?->codigo)->toBe($antiga->codigo);
});
