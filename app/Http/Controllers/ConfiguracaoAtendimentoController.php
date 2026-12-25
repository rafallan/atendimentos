<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracaoAtendimentoRequest;
use App\Models\ConfiguracaoAtendimento;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ConfiguracaoAtendimentoController extends Controller
{
    public function store(ConfiguracaoAtendimentoRequest $request): RedirectResponse
    {
        ConfiguracaoAtendimento::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuração criada.']);

        return to_route('grupos-atendimento.index');
    }

    public function update(ConfiguracaoAtendimentoRequest $request, ConfiguracaoAtendimento $configuracaoAtendimento): RedirectResponse
    {
        $configuracaoAtendimento->update($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuração atualizada.']);

        return to_route('grupos-atendimento.index');
    }

    public function destroy(ConfiguracaoAtendimento $configuracaoAtendimento): RedirectResponse
    {
        $this->authorize('delete', $configuracaoAtendimento);
        $configuracaoAtendimento->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuração removida.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ConfiguracaoAtendimentoRequest $request): array
    {
        return array_merge($request->validated(), [
            'usar_audio' => $request->boolean('usar_audio'),
            'permitir_rechamada_ausente' => $request->boolean('permitir_rechamada_ausente'),
            'exibir_fila_painel' => $request->boolean('exibir_fila_painel'),
            'exibir_tempo_estimado_painel' => $request->boolean('exibir_tempo_estimado_painel'),
            'ativo' => $request->boolean('ativo'),
        ]);
    }
}
