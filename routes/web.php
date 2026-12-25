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

Route::get('senhas', [SenhaController::class, 'index'])->name('senhas.index');
Route::post('senhas', [SenhaController::class, 'store'])->middleware('throttle:30,1')->name('senhas.store');
Route::get('acompanhar/{token}', [SenhaController::class, 'acompanhar'])->name('senhas.acompanhar');
Route::post('acompanhar/{token}/cancelar', [SenhaController::class, 'cancelarPropria'])
    ->middleware('throttle:20,1')
    ->name('senhas.cancelar-propria');
Route::get('painel-publico', PainelPublicoController::class)->name('painel-publico');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::inertia('documentacao', 'Documentacao')->name('documentacao');

    Route::resource('grupos-atendimento', GrupoAtendimentoController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['grupos-atendimento' => 'grupoAtendimento']);
    Route::resource('tipos-prioridade', TipoPrioridadeController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['tipos-prioridade' => 'tipoPrioridade']);
    Route::resource('guiches', GuicheController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['guiches' => 'guiche']);
    Route::resource('configuracoes-atendimento', ConfiguracaoAtendimentoController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['configuracoes-atendimento' => 'configuracaoAtendimento']);

    Route::get('painel-atendimento', [PainelAtendimentoController::class, 'index'])->name('painel-atendimento.index');
    Route::post('painel-atendimento/guiche', [PainelAtendimentoController::class, 'selecionarGuiche'])->name('painel-atendimento.guiche');
    Route::post('painel-atendimento/guiche/status', [PainelAtendimentoController::class, 'atualizarStatusGuiche'])->name('painel-atendimento.guiche.status');
    Route::post('painel-atendimento/chamar', [PainelAtendimentoController::class, 'chamar'])->name('painel-atendimento.chamar');
    Route::post('painel-atendimento/senhas/{senha}/repetir', [PainelAtendimentoController::class, 'repetir'])->name('painel-atendimento.repetir');
    Route::post('painel-atendimento/senhas/{senha}/rechamar-ausente', [PainelAtendimentoController::class, 'rechamarAusente'])->name('painel-atendimento.rechamar-ausente');
    Route::post('painel-atendimento/senhas/{senha}/ausente', [PainelAtendimentoController::class, 'marcarAusente'])->name('painel-atendimento.ausente');
    Route::post('painel-atendimento/senhas/{senha}/iniciar', [PainelAtendimentoController::class, 'iniciar'])->name('painel-atendimento.iniciar');
    Route::post('painel-atendimento/senhas/{senha}/transferir', [PainelAtendimentoController::class, 'transferir'])->name('painel-atendimento.transferir');
    Route::delete('painel-atendimento/senhas/{senha}', [PainelAtendimentoController::class, 'cancelar'])->name('painel-atendimento.cancelar');
    Route::patch('painel-atendimento/atendimentos/{atendimento}/finalizar', [PainelAtendimentoController::class, 'finalizar'])->name('painel-atendimento.finalizar');
});

require __DIR__.'/settings.php';
