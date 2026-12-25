<?php

namespace App\Http\Controllers;

use App\Enums\EstrategiaFila;
use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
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
        $this->authorize('viewAny', GrupoAtendimento::class);

        return Inertia::render('atendimento/Cadastros', [
            'grupos' => GrupoAtendimento::query()
                ->orderBy('nivel_prioridade')
                ->orderByDesc('prioridade')
                ->orderBy('nome')
                ->get(),
            'tiposPrioridade' => TipoPrioridade::query()
                ->orderBy('nivel_prioridade')
                ->orderBy('ordem')
                ->orderBy('nome')
                ->get(),
            'guiches' => Guiche::query()
                ->with(['grupoAtendimento:id,nome', 'user:id,name'])
                ->orderBy('numero')
                ->get(),
            'configuracoes' => ConfiguracaoAtendimento::query()
                ->latest('ativo')
                ->latest('id')
                ->get(),
            'atendentes' => User::query()
                ->where('ativo', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'niveisPrioridade' => collect(NivelPrioridade::cases())->map(fn (NivelPrioridade $n): array => [
                'value' => $n->value,
                'label' => $n->label(),
            ])->values(),
            'estrategias' => collect(EstrategiaFila::cases())->map(fn (EstrategiaFila $e): array => [
                'value' => $e->value,
                'label' => $e->label(),
                'description' => $e->description(),
            ])->values(),
            'statusGuicheOpcoes' => collect(GuicheStatus::cases())->map(fn (GuicheStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->values(),
        ]);
    }

    public function store(GrupoAtendimentoRequest $request): RedirectResponse
    {
        GrupoAtendimento::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grupo criado.']);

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
        $this->authorize('delete', $grupoAtendimento);
        $grupoAtendimento->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Grupo removido.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(GrupoAtendimentoRequest $request): array
    {
        $nivel = NivelPrioridade::from($request->integer('nivel_prioridade'));

        return array_merge($request->validated(), [
            'prefixo' => mb_strtoupper($request->string('prefixo')->toString()),
            'eh_prioritario' => $request->boolean('eh_prioritario') || $nivel->isPrioritario(),
            'ativo' => $request->boolean('ativo'),
        ]);
    }
}
