<?php

namespace App\Http\Controllers;

use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Models\Chamada;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Services\FilaAtendimentoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PainelPublicoController extends Controller
{
    public function __invoke(Request $request, FilaAtendimentoService $filaAtendimento): Response
    {
        $config = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;
        $quantidade = max(1, (int) $config->quantidade_ultimas_chamadas);
        $hoje = today();

        $grupoParam = trim($request->string('grupo')->toString());
        $grupoFiltro = null;

        if ($grupoParam !== '') {
            $grupoFiltro = GrupoAtendimento::query()
                ->where('ativo', true)
                ->where(function ($query) use ($grupoParam): void {
                    if (ctype_digit($grupoParam)) {
                        $query->whereKey((int) $grupoParam);
                    } else {
                        $query->where('prefixo', mb_strtoupper($grupoParam));
                    }
                })
                ->first();
        }

        $chamadasHoje = Chamada::query()
            ->with([
                'senha.grupoAtendimento:id,nome,prefixo,eh_prioritario',
                'senha.tipoPrioridade:id,nome,sigla,cor,exibir_no_painel',
                'guiche:id,nome,numero',
            ])
            ->whereDate('chamada_em', $hoje)
            ->when(
                $grupoFiltro !== null,
                fn ($query) => $query->whereHas('senha', fn ($s) => $s->where('grupo_atendimento_id', $grupoFiltro->id)),
            )
            ->orderByDesc('chamada_em')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $chamadaAtualModel = $chamadasHoje->first();
        $chamadaAtual = $chamadaAtualModel ? $this->serializarChamada($chamadaAtualModel) : null;

        $ultimasChamadas = $chamadasHoje
            ->unique('senha_id')
            ->reject(fn (Chamada $c): bool => $chamadaAtualModel !== null && $c->senha_id === $chamadaAtualModel->senha_id)
            ->take($quantidade)
            ->values()
            ->map(fn (Chamada $c): array => $this->serializarChamada($c));

        $guiches = Guiche::query()
            ->with('grupoAtendimento:id,nome,prefixo,eh_prioritario')
            ->where('ativo', true)
            ->orderBy('numero')
            ->get();

        $senhasEmGuiches = Senha::query()
            ->with([
                'grupoAtendimento:id,nome,prefixo,eh_prioritario',
                'tipoPrioridade:id,nome,sigla,cor,exibir_no_painel',
            ])
            ->whereDate('data_referencia', $hoje)
            ->whereNotNull('guiche_id')
            ->whereIn('status', [SenhaStatus::Chamada, SenhaStatus::Atendendo])
            ->orderByDesc('chamada_em')
            ->get()
            ->groupBy('guiche_id');

        $guichesAtivos = $guiches->map(function (Guiche $guiche) use ($senhasEmGuiches): array {
            /** @var Senha|null $senha */
            $senha = $senhasEmGuiches->get($guiche->id)?->first();

            $situacao = match (true) {
                $guiche->status === GuicheStatus::Pausado => 'pausado',
                $guiche->status === GuicheStatus::Inativo => 'inativo',
                $senha?->status === SenhaStatus::Chamada => 'chamando',
                $senha?->status === SenhaStatus::Atendendo => 'atendendo',
                default => 'livre',
            };

            return [
                'id' => $guiche->id,
                'nome' => $guiche->nome,
                'numero' => $guiche->numero,
                'status' => $guiche->status->value,
                'situacao' => $situacao,
                'motivo_pausa' => $guiche->motivo_pausa,
                'exclusivo_grupo' => $guiche->exclusivo_grupo,
                'grupo_atendimento' => $guiche->grupoAtendimento ? [
                    'nome' => $guiche->grupoAtendimento->nome,
                    'prefixo' => $guiche->grupoAtendimento->prefixo,
                    'eh_prioritario' => $guiche->grupoAtendimento->eh_prioritario,
                ] : null,
                'senha_atual' => $senha ? [
                    'codigo' => $senha->codigo,
                    'status' => $senha->status->value,
                    'nivel_prioridade' => $senha->nivel_prioridade->value,
                    'prioridade_publica' => $this->prioridadePublica($senha),
                    'cor' => $this->corPrioridade($senha),
                    'hora' => $senha->chamada_em?->format('H:i'),
                ] : null,
            ];
        })->values();

        $aguardandoQuery = Senha::query()
            ->whereDate('data_referencia', $hoje)
            ->where('status', SenhaStatus::Aguardando)
            ->when(
                $grupoFiltro !== null,
                fn ($query) => $query->where('grupo_atendimento_id', $grupoFiltro->id),
            );

        $aguardandoTotal = (clone $aguardandoQuery)->count();
        $aguardandoPrioritarios = (clone $aguardandoQuery)
            ->where('nivel_prioridade', '<', NivelPrioridade::Geral->value)
            ->count();
        $aguardandoEspecial = (clone $aguardandoQuery)
            ->where('nivel_prioridade', NivelPrioridade::Especial->value)
            ->count();

        return Inertia::render('atendimento/PainelPublico', [
            'chamadaAtual' => $chamadaAtual,
            'ultimasChamadas' => $ultimasChamadas,
            'guichesAtivos' => $guichesAtivos,
            'resumoFila' => [
                'aguardando' => $aguardandoTotal,
                'prioritarios' => $aguardandoPrioritarios,
                'especial' => $aguardandoEspecial,
                'tempoEstimadoMinutos' => $aguardandoTotal > 0
                    ? $filaAtendimento->estimarEsperaMinutos(min($aguardandoTotal, 1))
                    : 0,
                'tempoMedioTotalMinutos' => $aguardandoTotal > 0
                    ? $filaAtendimento->estimarEsperaMinutos($aguardandoTotal)
                    : 0,
            ],
            'configuracao' => [
                'nome_unidade' => $config->nome_unidade,
                'mensagem_painel' => $config->mensagem_painel,
                'tema_painel' => $config->tema_painel,
                'usar_audio' => $config->usar_audio,
                'exibir_fila_painel' => $config->exibir_fila_painel,
                'exibir_tempo_estimado_painel' => $config->exibir_tempo_estimado_painel,
                'intervalo_atualizacao_segundos' => max(2, (int) $config->intervalo_atualizacao_segundos),
                'quantidade_ultimas_chamadas' => $quantidade,
            ],
            'filtroGrupo' => $grupoFiltro ? [
                'id' => $grupoFiltro->id,
                'nome' => $grupoFiltro->nome,
                'prefixo' => $grupoFiltro->prefixo,
            ] : null,
            'gruposDisponiveis' => GrupoAtendimento::query()
                ->where('ativo', true)
                ->orderByDesc('prioridade')
                ->orderBy('nome')
                ->get(['id', 'nome', 'prefixo']),
            'servidorAgora' => now()->toISOString(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializarChamada(Chamada $chamada): array
    {
        $senha = $chamada->senha;

        return [
            'id' => $chamada->id,
            'tipo' => $chamada->tipo->value,
            'chamada_em' => $chamada->chamada_em->toISOString(),
            'hora' => $chamada->chamada_em->format('H:i'),
            'senha' => [
                'id' => $senha->id,
                'codigo' => $senha->codigo,
                'status' => $senha->status->value,
                'nivel_prioridade' => $senha->nivel_prioridade->value,
                'prioridade_publica' => $this->prioridadePublica($senha),
                'cor' => $this->corPrioridade($senha),
                'rechamadas_count' => $senha->rechamadas_count,
                'grupo_atendimento' => $senha->grupoAtendimento ? [
                    'nome' => $senha->grupoAtendimento->nome,
                    'prefixo' => $senha->grupoAtendimento->prefixo,
                    'eh_prioritario' => $senha->grupoAtendimento->eh_prioritario,
                ] : null,
            ],
            'guiche' => [
                'id' => $chamada->guiche->id,
                'nome' => $chamada->guiche->nome,
                'numero' => $chamada->guiche->numero,
            ],
        ];
    }

    private function prioridadePublica(Senha $senha): string
    {
        if ($senha->tipoPrioridade?->exibir_no_painel) {
            return $senha->tipoPrioridade->nome;
        }

        return $senha->nivel_prioridade->publicLabel();
    }

    private function corPrioridade(Senha $senha): string
    {
        if ($senha->nivel_prioridade === NivelPrioridade::Especial) {
            return 'amber';
        }

        if ($senha->nivel_prioridade === NivelPrioridade::Subsequente) {
            return 'violet';
        }

        if ($senha->nivel_prioridade === NivelPrioridade::Legal) {
            return 'sky';
        }

        return 'emerald';
    }
}
