<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuicheRequest;
use App\Models\Guiche;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class GuicheController extends Controller
{
    public function store(GuicheRequest $request): RedirectResponse
    {
        Guiche::query()->create($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guichê criado.']);

        return to_route('grupos-atendimento.index');
    }

    public function update(GuicheRequest $request, Guiche $guiche): RedirectResponse
    {
        $guiche->update($this->payload($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guichê atualizado.']);

        return to_route('grupos-atendimento.index');
    }

    public function destroy(Guiche $guiche): RedirectResponse
    {
        $this->authorize('delete', $guiche);
        $guiche->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guichê removido.']);

        return to_route('grupos-atendimento.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(GuicheRequest $request): array
    {
        return array_merge($request->validated(), [
            'ativo' => $request->boolean('ativo'),
            'exclusivo_grupo' => $request->boolean('exclusivo_grupo'),
            'grupo_atendimento_id' => $request->input('grupo_atendimento_id') ?: null,
            'user_id' => $request->input('user_id') ?: null,
        ]);
    }
}
