<?php

namespace App\Http\Controllers;

use App\Http\Requests\GrupoAtendimentoRequest;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\TipoPrioridade;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GrupoAtendimentoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('atendimento/Cadastros', [
            'grupos' => GrupoAtendimento::query()->orderByDesc('prioridade')->orderBy('nome')->get(),
            'tiposPrioridade' => TipoPrioridade::query()->orderBy('nome')->get(),
            'guiches' => Guiche::query()->with(['grupoAtendimento:id,nome', 'user:id,name'])->orderBy('numero')->get(),
            'configuracoes' => ConfiguracaoAtendimento::query()->latest('ativo')->latest('id')->get(),
            'atendentes' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function store(GrupoAtendimentoRequest $request): RedirectResponse
    {
        GrupoAtendimento::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grupo criado.']);

        return to_route('grupos-atendimento.index');
    }

    public function show(GrupoAtendimento $grupoAtendimento): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function edit(GrupoAtendimento $grupoAtendimento): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function update(GrupoAtendimentoRequest $request, GrupoAtendimento $grupoAtendimento): RedirectResponse
    {
        $grupoAtendimento->update($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grupo atualizado.']);

        return to_route('grupos-atendimento.index');
    }

    public function destroy(GrupoAtendimento $grupoAtendimento): RedirectResponse
    {
        $grupoAtendimento->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grupo removido.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(GrupoAtendimentoRequest $request): array
    {
        return array_merge($request->validated(), [
            'ativo' => $request->boolean('ativo'),
        ]);
    }
}
