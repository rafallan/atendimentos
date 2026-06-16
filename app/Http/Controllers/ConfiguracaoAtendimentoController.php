<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracaoAtendimentoRequest;
use App\Models\ConfiguracaoAtendimento;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ConfiguracaoAtendimentoController extends Controller
{
    public function index(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function create(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function store(ConfiguracaoAtendimentoRequest $request): RedirectResponse
    {
        ConfiguracaoAtendimento::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuracao criada.']);

        return to_route('grupos-atendimento.index');
    }

    public function show(ConfiguracaoAtendimento $configuracaoAtendimento): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function edit(ConfiguracaoAtendimento $configuracaoAtendimento): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function update(ConfiguracaoAtendimentoRequest $request, ConfiguracaoAtendimento $configuracaoAtendimento): RedirectResponse
    {
        $configuracaoAtendimento->update($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuracao atualizada.']);

        return to_route('grupos-atendimento.index');
    }

    public function destroy(ConfiguracaoAtendimento $configuracaoAtendimento): RedirectResponse
    {
        $configuracaoAtendimento->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuracao removida.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ConfiguracaoAtendimentoRequest $request): array
    {
        return array_merge($request->validated(), [
            'usar_audio' => $request->boolean('usar_audio'),
            'ativo' => $request->boolean('ativo'),
        ]);
    }
}
