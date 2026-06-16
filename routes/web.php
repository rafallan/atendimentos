<?php

use App\Http\Controllers\ConfiguracaoAtendimentoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrupoAtendimentoController;
use App\Http\Controllers\GuicheController;
use App\Http\Controllers\PainelAtendimentoController;
use App\Http\Controllers\PainelPublicoController;
use App\Http\Controllers\SenhaController;
use App\Http\Controllers\TipoPrioridadeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::resource('senhas', SenhaController::class)->only(['index', 'store', 'show', 'destroy']);
Route::get('painel-publico', PainelPublicoController::class)->name('painel-publico');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::inertia('documentacao', 'Documentacao')->name('documentacao');

    Route::resource('grupos-atendimento', GrupoAtendimentoController::class)
        ->parameters(['grupos-atendimento' => 'grupoAtendimento']);
    Route::resource('tipos-prioridade', TipoPrioridadeController::class)
        ->parameters(['tipos-prioridade' => 'tipoPrioridade']);
    Route::resource('guiches', GuicheController::class)
        ->parameters(['guiches' => 'guiche']);
    Route::resource('configuracoes-atendimento', ConfiguracaoAtendimentoController::class)
        ->parameters(['configuracoes-atendimento' => 'configuracaoAtendimento']);

    Route::get('painel-atendimento', [PainelAtendimentoController::class, 'index'])->name('painel-atendimento.index');
    Route::post('painel-atendimento/guiche', [PainelAtendimentoController::class, 'selecionarGuiche'])->name('painel-atendimento.guiche');
    Route::post('painel-atendimento/chamar', [PainelAtendimentoController::class, 'chamar'])->name('painel-atendimento.chamar');
    Route::post('painel-atendimento/senhas/{senha}/repetir', [PainelAtendimentoController::class, 'repetir'])->name('painel-atendimento.repetir');
    Route::post('painel-atendimento/senhas/{senha}/iniciar', [PainelAtendimentoController::class, 'iniciar'])->name('painel-atendimento.iniciar');
    Route::patch('painel-atendimento/atendimentos/{atendimento}/finalizar', [PainelAtendimentoController::class, 'finalizar'])->name('painel-atendimento.finalizar');
});

require __DIR__.'/settings.php';
