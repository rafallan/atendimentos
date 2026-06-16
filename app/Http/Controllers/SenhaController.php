<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmitirSenhaRequest;
use App\Models\GrupoAtendimento;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use App\Services\FilaAtendimentoService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SenhaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('atendimento/EmitirSenha', [
            'grupos' => GrupoAtendimento::query()->where('ativo', true)->orderBy('prioridade')->get(),
            'tiposPrioridade' => TipoPrioridade::query()->where('ativo', true)->orderBy('nome')->get(),
            'ultimaSenha' => session('senha_id')
                ? Senha::query()->with(['grupoAtendimento', 'tipoPrioridade'])->find(session('senha_id'))
                : null,
        ]);
    }

    public function create(): RedirectResponse
    {
        return to_route('senhas.index');
    }

    public function store(EmitirSenhaRequest $request, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $grupo = GrupoAtendimento::query()->findOrFail($request->integer('grupo_atendimento_id'));
        $senha = $filaAtendimento->emitirSenha($grupo, $request->integer('tipo_prioridade_id') ?: null);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Senha {$senha->codigo} emitida."]);

        return to_route('senhas.index')->with('senha_id', $senha->id);
    }

    public function show(Senha $senha): RedirectResponse
    {
        return to_route('senhas.index')->with('senha_id', $senha->id);
    }

    public function edit(Senha $senha): RedirectResponse
    {
        return to_route('senhas.index')->with('senha_id', $senha->id);
    }

    public function update(EmitirSenhaRequest $request, Senha $senha): RedirectResponse
    {
        return to_route('senhas.index')->with('senha_id', $senha->id);
    }

    public function destroy(Senha $senha): RedirectResponse
    {
        $senha->update(['status' => 'cancelada']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Senha cancelada.']);

        return to_route('senhas.index');
    }
}
