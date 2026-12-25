<?php

namespace App\Http\Controllers;

use App\Enums\AtendimentoStatus;
use App\Enums\GuicheStatus;
use App\Enums\SenhaStatus;
use App\Exceptions\FilaAtendimentoException;
use App\Http\Requests\AtualizarStatusGuicheRequest;
use App\Http\Requests\FinalizarAtendimentoRequest;
use App\Http\Requests\SelecionarGuicheRequest;
use App\Http\Requests\TransferirSenhaRequest;
use App\Models\Atendimento;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Services\FilaAtendimentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PainelAtendimentoController extends Controller
{
    public function index(Request $request, FilaAtendimentoService $filaAtendimento): Response
    {
        $guicheId = $request->session()->get('guiche_id');
        $guicheAtual = is_numeric($guicheId)
            ? Guiche::query()->with('grupoAtendimento:id,nome,prefixo,eh_prioritario')->find((int) $guicheId)
            : null;

        $config = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;

        $senhaAtual = $guicheAtual
            ? Senha::query()
                ->with(['grupoAtendimento', 'tipoPrioridade', 'guiche', 'origemGuiche'])
                ->where('guiche_id', $guicheAtual->id)
                ->whereDate('data_referencia', today())
                ->whereIn('status', [SenhaStatus::Chamada, SenhaStatus::Atendendo])
                ->latest('chamada_em')
                ->first()
            : null;

        $atendimentoAtual = $guicheAtual
            ? Atendimento::query()
                ->with(['senha.grupoAtendimento', 'senha.tipoPrioridade'])
                ->where('guiche_id', $guicheAtual->id)
                ->where('status', AtendimentoStatus::EmAtendimento)
                ->latest('iniciado_em')
                ->first()
            : null;

        $ausentesRecentes = Senha::query()
            ->with(['grupoAtendimento:id,nome,prefixo', 'tipoPrioridade:id,nome,sigla', 'guiche:id,nome'])
            ->whereDate('data_referencia', today())
            ->where('status', SenhaStatus::Ausente)
            ->latest('chamada_em')
            ->limit(10)
            ->get();

        return Inertia::render('atendimento/PainelAtendimento', [
            'guiches' => Guiche::query()
                ->with('grupoAtendimento:id,nome,prefixo,eh_prioritario')
                ->where('ativo', true)
                ->orderBy('numero')
                ->get(),
            'gruposDestino' => GrupoAtendimento::query()
                ->where('ativo', true)
                ->orderByDesc('prioridade')
                ->orderBy('nome')
                ->get(['id', 'nome', 'prefixo', 'eh_prioritario']),
            'guicheAtual' => $guicheAtual,
            'senhaAtual' => $senhaAtual,
            'atendimentoAtual' => $atendimentoAtual,
            'fila' => $filaAtendimento->filaOrdenadaParaGuiche($guicheAtual, 25),
            'ausentesRecentes' => $ausentesRecentes,
            'configuracao' => [
                'estrategia_label' => $config->estrategia->label(),
                'quantidade_comum' => $config->quantidade_comum,
                'quantidade_prioritaria' => $config->quantidade_prioritaria,
                'tempo_rechamada_segundos' => $config->tempo_rechamada_segundos ?? 30,
                'maximo_rechamadas' => $config->maximo_rechamadas,
                'permitir_rechamada_ausente' => $config->permitir_rechamada_ausente,
            ],
        ]);
    }

    public function selecionarGuiche(SelecionarGuicheRequest $request): RedirectResponse
    {
        $request->session()->put('guiche_id', $request->integer('guiche_id'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guichê selecionado.']);

        return to_route('painel-atendimento.index');
    }

    public function atualizarStatusGuiche(AtualizarStatusGuicheRequest $request): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $novoStatus = GuicheStatus::from($request->string('status')->toString());

        $guiche->forceFill([
            'status' => $novoStatus,
            'motivo_pausa' => $novoStatus === GuicheStatus::Pausado
                ? ($request->string('motivo_pausa')->toString() ?: 'Pausa operacional')
                : null,
            'pausado_em' => $novoStatus === GuicheStatus::Pausado ? now() : null,
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $novoStatus === GuicheStatus::Pausado ? 'Guichê pausado.' : 'Guichê reativado.',
        ]);

        return to_route('painel-atendimento.index');
    }

    public function chamar(Request $request, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);

        try {
            $senha = $filaAtendimento->chamarProxima($guiche, $request->user());
            Inertia::flash('toast', [
                'type' => $senha ? 'success' : 'warning',
                'message' => $senha ? "Senha {$senha->codigo} chamada." : 'Não há senhas aguardando compatíveis com este guichê.',
            ]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('painel-atendimento.index');
    }

    public function repetir(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $this->authorize('operar', [$senha, $guiche->id]);

        try {
            $filaAtendimento->repetirChamada($senha, $guiche, $request->user());
            Inertia::flash('toast', ['type' => 'success', 'message' => "Senha {$senha->codigo} rechamada."]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('painel-atendimento.index');
    }

    public function rechamarAusente(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);

        try {
            $filaAtendimento->rechamarAusente($senha, $guiche, $request->user());
            Inertia::flash('toast', ['type' => 'success', 'message' => "Senha ausente {$senha->codigo} rechamada."]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('painel-atendimento.index');
    }

    public function marcarAusente(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $this->authorize('operar', [$senha, $guiche->id]);

        try {
            $filaAtendimento->marcarAusenteAntesDeIniciar($senha, $guiche, $request->user(), $request->string('observacao')->toString() ?: null);
            Inertia::flash('toast', ['type' => 'warning', 'message' => "Senha {$senha->codigo} marcada como ausente."]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('painel-atendimento.index');
    }

    public function iniciar(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $this->authorize('operar', [$senha, $guiche->id]);

        try {
            $filaAtendimento->iniciarAtendimento($senha, $guiche, $request->user());
            Inertia::flash('toast', ['type' => 'success', 'message' => "Atendimento {$senha->codigo} iniciado."]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('painel-atendimento.index');
    }

    public function transferir(TransferirSenhaRequest $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $guiche = $this->guicheDaSessao($request);
        $this->authorize('operar', [$senha, $guiche->id]);
        $grupoDestino = GrupoAtendimento::query()->findOrFail($request->integer('grupo_atendimento_id'));

        try {
            $filaAtendimento->transferirSenha(
                $senha,
                $grupoDestino,
                $guiche,
                $request->string('observacao')->toString() ?: null,
            );
            Inertia::flash('toast', ['type' => 'success', 'message' => "Senha {$senha->codigo} transferida para {$grupoDestino->nome}."]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('painel-atendimento.index');
    }

    public function cancelar(Request $request, Senha $senha, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $this->authorize('cancelar', $senha);

        try {
            $filaAtendimento->cancelarSenha($senha);
            Inertia::flash('toast', ['type' => 'success', 'message' => "Senha {$senha->codigo} cancelada."]);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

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
