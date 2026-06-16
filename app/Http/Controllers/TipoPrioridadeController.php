<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoPrioridadeRequest;
use App\Models\TipoPrioridade;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TipoPrioridadeController extends Controller
{
    public function index(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function create(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function store(TipoPrioridadeRequest $request): RedirectResponse
    {
        TipoPrioridade::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de prioridade criado.']);

        return to_route('grupos-atendimento.index');
    }

    public function show(TipoPrioridade $tipoPrioridade): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function edit(TipoPrioridade $tipoPrioridade): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function update(TipoPrioridadeRequest $request, TipoPrioridade $tipoPrioridade): RedirectResponse
    {
        $tipoPrioridade->update($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de prioridade atualizado.']);

        return to_route('grupos-atendimento.index');
    }

    public function destroy(TipoPrioridade $tipoPrioridade): RedirectResponse
    {
        $tipoPrioridade->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tipo de prioridade removido.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(TipoPrioridadeRequest $request): array
    {
        return array_merge($request->validated(), [
            'ativo' => $request->boolean('ativo'),
        ]);
    }
}
