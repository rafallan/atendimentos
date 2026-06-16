<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuicheRequest;
use App\Models\Guiche;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class GuicheController extends Controller
{
    public function index(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function create(): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function store(GuicheRequest $request): RedirectResponse
    {
        Guiche::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guiche criado.']);

        return to_route('grupos-atendimento.index');
    }

    public function show(Guiche $guiche): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function edit(Guiche $guiche): RedirectResponse
    {
        return to_route('grupos-atendimento.index');
    }

    public function update(GuicheRequest $request, Guiche $guiche): RedirectResponse
    {
        $guiche->update($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guiche atualizado.']);

        return to_route('grupos-atendimento.index');
    }

    public function destroy(Guiche $guiche): RedirectResponse
    {
        $guiche->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guiche removido.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(GuicheRequest $request): array
    {
        return array_merge($request->validated(), [
            'ativo' => $request->boolean('ativo'),
            'grupo_atendimento_id' => $request->input('grupo_atendimento_id') ?: null,
            'user_id' => $request->input('user_id') ?: null,
        ]);
    }
}
