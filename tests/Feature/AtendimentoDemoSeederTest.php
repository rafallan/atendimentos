<?php

use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use Database\Seeders\AtendimentoDemoSeeder;

test('atendimento demo seeder popula todos os publicos, guiches e status de forma idempotente', function () {
    $this->seed(AtendimentoDemoSeeder::class);
    $primeiraContagem = Senha::query()->count();

    // Executa uma segunda vez para garantir idempotência
    $this->seed(AtendimentoDemoSeeder::class);

    expect(Senha::query()->count())->toBe($primeiraContagem)
        ->and(Guiche::query()->count())->toBe(6)
        ->and(Guiche::query()->where('status', GuicheStatus::Pausado)->exists())->toBeTrue()
        ->and(Guiche::query()->where('exclusivo_grupo', true)->exists())->toBeTrue();

    // Todos os tipos de prioridade ativos possuem pelo menos uma senha emitida
    $tiposAtivosIds = TipoPrioridade::query()->where('ativo', true)->pluck('id');
    foreach ($tiposAtivosIds as $tipoId) {
        expect(Senha::query()->where('tipo_prioridade_id', $tipoId)->exists())->toBeTrue();
    }

    // Todos os níveis legais e status do ciclo estão representados
    expect(Senha::query()->distinct()->pluck('nivel_prioridade')->map->value->sort()->values()->all())
        ->toBe([
            NivelPrioridade::Especial->value,
            NivelPrioridade::Legal->value,
            NivelPrioridade::Subsequente->value,
            NivelPrioridade::Geral->value,
        ]);

    foreach (SenhaStatus::cases() as $status) {
        expect(Senha::query()->where('status', $status)->exists())->toBeTrue();
    }

    // Painel público e dashboard respondem com os dados demonstrativos
    $this->get('/painel-publico')->assertOk();
    $this->get('/senhas')->assertOk();
});
