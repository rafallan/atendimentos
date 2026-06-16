<?php

use App\Models\Atendimento;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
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
    ]);

    $prioritario = GrupoAtendimento::factory()->create([
        'nome' => 'Prioritario',
        'prefixo' => 'P',
        'prioridade' => 2,
        'peso_chamada' => 1,
    ]);

    $tipoPrioridade = TipoPrioridade::factory()->create(['nome' => 'Idoso']);
    $guiche = Guiche::factory()->create(['grupo_atendimento_id' => null]);

    ConfiguracaoAtendimento::factory()->create([
        'quantidade_comum' => 2,
        'quantidade_prioritaria' => 1,
        'ativo' => true,
    ]);

    $primeira = $service->emitirSenha($comum);
    $segunda = $service->emitirSenha($comum);
    $prioritaria = $service->emitirSenha($prioritario, $tipoPrioridade->id);

    expect($primeira->codigo)->toBe('A001')
        ->and($segunda->codigo)->toBe('A002')
        ->and($prioritaria->codigo)->toBe('P001');

    $chamada = $service->chamarProxima($guiche, $user);
    expect($chamada?->codigo)->toBe('A001');

    $service->repetirChamada($chamada, $guiche, $user);
    expect($chamada->refresh()->status)->toBe('chamada')
        ->and($chamada->chamadas()->count())->toBe(2);

    $atendimento = $service->iniciarAtendimento($chamada, $guiche, $user);
    expect($atendimento)->toBeInstanceOf(Atendimento::class)
        ->and($chamada->refresh()->status)->toBe('atendendo');

    $service->finalizarAtendimento($atendimento, 'finalizado', 'Concluido');

    expect($atendimento->refresh()->status)->toBe('finalizado')
        ->and($atendimento->observacao)->toBe('Concluido')
        ->and($chamada->refresh()->status)->toBe('finalizada');
});
