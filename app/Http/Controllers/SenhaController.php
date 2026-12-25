<?php

namespace App\Http\Controllers;

use App\Enums\SenhaStatus;
use App\Exceptions\FilaAtendimentoException;
use App\Http\Requests\EmitirSenhaRequest;
use App\Models\Chamada;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use App\Services\FilaAtendimentoService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SenhaController extends Controller
{
    public function index(FilaAtendimentoService $filaAtendimento): Response
    {
        $senhaId = session('senha_id');
        $ultimaSenha = is_numeric($senhaId)
            ? Senha::query()->with(['grupoAtendimento', 'tipoPrioridade'])->whereKey((int) $senhaId)->first()
            : null;

        $config = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;

        $posicao = $ultimaSenha ? $filaAtendimento->calcularPosicaoNaFila($ultimaSenha) : null;

        return Inertia::render('atendimento/EmitirSenha', [
            'nomeUnidade' => $config->nome_unidade,
            'grupos' => GrupoAtendimento::query()
                ->where('ativo', true)
                ->orderBy('nivel_prioridade', 'desc')
                ->orderBy('nome')
                ->get(['id', 'nome', 'prefixo', 'descricao', 'eh_prioritario', 'nivel_prioridade']),
            'tiposPrioridade' => TipoPrioridade::query()
                ->where('ativo', true)
                ->orderBy('nivel_prioridade')
                ->orderBy('ordem')
                ->orderBy('nome')
                ->get(['id', 'nome', 'descricao', 'nivel_prioridade', 'sigla', 'cor', 'exige_comprovante', 'base_legal']),
            'ultimaSenha' => $ultimaSenha ? [
                'id' => $ultimaSenha->id,
                'codigo' => $ultimaSenha->codigo,
                'token' => $ultimaSenha->token,
                'status' => $ultimaSenha->status->value,
                'nivel_prioridade' => $ultimaSenha->nivel_prioridade->value,
                'nivel_label' => $ultimaSenha->nivel_prioridade->publicLabel(),
                'emitida_em' => $ultimaSenha->emitida_em->format('d/m/Y H:i'),
                'posicao' => $posicao,
                'tempo_estimado_minutos' => $filaAtendimento->estimarEsperaMinutos($posicao),
                'grupo_atendimento' => $ultimaSenha->grupoAtendimento ? [
                    'nome' => $ultimaSenha->grupoAtendimento->nome,
                    'prefixo' => $ultimaSenha->grupoAtendimento->prefixo,
                ] : null,
                'tipo_prioridade' => $ultimaSenha->tipoPrioridade ? [
                    'nome' => $ultimaSenha->tipoPrioridade->nome,
                    'exige_comprovante' => $ultimaSenha->tipoPrioridade->exige_comprovante,
                ] : null,
            ] : null,
        ]);
    }

    public function store(EmitirSenhaRequest $request, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $grupo = GrupoAtendimento::query()->findOrFail($request->integer('grupo_atendimento_id'));

        try {
            $senha = $filaAtendimento->emitirSenha(
                $grupo,
                $request->integer('tipo_prioridade_id') ?: null,
                $request->string('observacao_triagem')->toString() ?: null,
            );
            Inertia::flash('toast', ['type' => 'success', 'message' => "Senha {$senha->codigo} emitida."]);

            return to_route('senhas.index')->with('senha_id', $senha->id);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return to_route('senhas.index');
        }
    }

    public function acompanhar(string $token, FilaAtendimentoService $filaAtendimento): Response
    {
        $senha = Senha::query()
            ->with(['grupoAtendimento:id,nome,prefixo', 'guiche:id,nome,numero'])
            ->where('token', $token)
            ->firstOrFail();

        $config = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;
        $posicao = $filaAtendimento->calcularPosicaoNaFila($senha);

        $chamadaAtual = Chamada::query()
            ->with(['senha:id,codigo', 'guiche:id,nome,numero'])
            ->whereDate('chamada_em', today())
            ->orderByDesc('chamada_em')
            ->orderByDesc('id')
            ->first();

        return Inertia::render('atendimento/AcompanharSenha', [
            'nomeUnidade' => $config->nome_unidade,
            'intervaloAtualizacaoSegundos' => max(2, (int) $config->intervalo_atualizacao_segundos),
            'senha' => [
                'codigo' => $senha->codigo,
                'token' => $senha->token,
                'status' => $senha->status->value,
                'status_label' => $senha->status->label(),
                'nivel_prioridade' => $senha->nivel_prioridade->value,
                'prioridade_publica' => $senha->nivel_prioridade->publicLabel(),
                'emitida_em' => $senha->emitida_em->format('d/m/Y H:i'),
                'chamada_em' => $senha->chamada_em?->format('H:i'),
                'posicao' => $posicao,
                'tempo_estimado_minutos' => $filaAtendimento->estimarEsperaMinutos($posicao),
                'pode_cancelar' => $senha->status === SenhaStatus::Aguardando,
                'grupo_atendimento' => $senha->grupoAtendimento ? [
                    'nome' => $senha->grupoAtendimento->nome,
                    'prefixo' => $senha->grupoAtendimento->prefixo,
                ] : null,
                'guiche' => $senha->guiche ? [
                    'nome' => $senha->guiche->nome,
                    'numero' => $senha->guiche->numero,
                ] : null,
            ],
            'chamadaAtual' => $chamadaAtual ? [
                'codigo' => $chamadaAtual->senha->codigo,
                'guiche' => $chamadaAtual->guiche->nome,
                'hora' => $chamadaAtual->chamada_em->format('H:i'),
            ] : null,
        ]);
    }

    public function cancelarPropria(string $token, FilaAtendimentoService $filaAtendimento): RedirectResponse
    {
        $senha = Senha::query()->where('token', $token)->firstOrFail();

        try {
            $filaAtendimento->cancelarSenha($senha);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Sua senha foi cancelada.']);
        } catch (FilaAtendimentoException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('senhas.acompanhar', ['token' => $token]);
    }
}
