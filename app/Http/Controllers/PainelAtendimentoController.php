<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinalizarAtendimentoRequest;
use App\Http\Requests\SelecionarGuicheRequest;
use App\Models\Atendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Services\FilaAtendimentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PainelAtendimentoController extends Controller
{
    public function index(Request $request): Response
    {
        $guicheId = $request->session()->get('guiche_id');

        return Inertia::render('atendimento/PainelAtendimento', [
            'guiches' => Guiche::query()->where('ativo', true)->orderBy('numero')->get(),
            'guicheAtual' => $guicheId ? Guiche::query()->find($guicheId) : null,
            'senhaAtual' => $guicheId
                ? Senha::query()
                    ->with(['grupoAtendimento', 'tipoPrioridade', 'guiche'])
                    ->where('guiche_id', $guicheId)
                    ->whereIn('status', ['chamada', 'atendendo'])
                    ->latest('chamada_em')
                    ->first()
                : null,
            'atendimentoAtual' => $guicheId
                ? Atendimento::query()
                    ->with(['senha.grupoAtendimento'])
                    ->where('guiche_id', $guicheId)
                    ->where('status', 'em_atendimento')
                    ->latest('iniciado_em')
                    ->first()
                : null,
            'fila' => Senha::query()
                ->with(['grupoAtendimento', 'tipoPrioridade'])
                ->whereDate('data_referencia', today())
                ->where('status', 'aguardando')
                ->orderBy('created_at')
                ->limit(20)
                ->get(),
        ]);
    }

    public function selecionarGuiche(SelecionarGuicheRequest $request): RedirectResponse
    {
        $request->session()->put('guiche_id', $request->integer('guiche_id'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guiche selecionado.']);

        return to_route('painel-atendimento.index');
    }

    public function chamar(Request $request, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $senha = $filaAtendimento->chamarProxima($guiche, $request->user());

        Inertia::flash('toast', [
            'type' => $senha ? 'success' : 'warning',
            'message' => $senha ? "Senha {$senha->codigo} chamada." : 'Nao ha senhas aguardando.',
        ]);

        return to_route('painel-atendimento.index');
    }

    public function repetir(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $filaAtendimento->repetirChamada($senha, $guiche, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Senha {$senha->codigo} repetida."]);

        return to_route('painel-atendimento.index');
    }

    public function iniciar(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $filaAtendimento->iniciarAtendimento($senha, $guiche, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Atendimento {$senha->codigo} iniciado."]);

        return to_route('painel-atendimento.index');
    }

    public function finalizar(FinalizarAtendimentoRequest $request, Atendimento $atendimento, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $filaAtendimento->finalizarAtendimento(
            $atendimento,
            $request->string('status')->toString(),
            $request->string('observacao')->toString() ?: null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Atendimento finalizado.']);

        return to_route('painel-atendimento.index');
    }

    private function guicheDaSessao(Request $request): Guiche
    {
        $guicheId = $request->session()->get('guiche_id');

        if (! is_numeric($guicheId)) {
            abort(404);
        }

        return Guiche::query()->whereKey((int) $guicheId)->firstOrFail();
    }
}
