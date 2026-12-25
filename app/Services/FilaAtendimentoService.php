<?php

namespace App\Services;

use App\Enums\AtendimentoStatus;
use App\Enums\ChamadaTipo;
use App\Enums\EstrategiaFila;
use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Exceptions\FilaAtendimentoException;
use App\Models\Atendimento;
use App\Models\Chamada;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\TipoPrioridade;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FilaAtendimentoService
{
    public function emitirSenha(
        GrupoAtendimento $grupoAtendimento,
        ?int $tipoPrioridadeId = null,
        ?string $observacaoTriagem = null,
    ): Senha {
        if (! $grupoAtendimento->ativo) {
            throw new FilaAtendimentoException('Este grupo de atendimento está inativo.');
        }

        return DB::transaction(function () use ($grupoAtendimento, $tipoPrioridadeId, $observacaoTriagem): Senha {
            $hoje = today();

            $tipoPrioridade = $tipoPrioridadeId !== null
                ? TipoPrioridade::query()->whereKey($tipoPrioridadeId)->where('ativo', true)->first()
                : null;

            if ($tipoPrioridadeId !== null && ! $tipoPrioridade) {
                throw new FilaAtendimentoException('O tipo de prioridade selecionado não está disponível.');
            }

            [$grupoEfetivo, $nivelEfetivo] = $this->resolverGrupoENivel($grupoAtendimento, $tipoPrioridade);

            $ultimoNumero = Senha::query()
                ->whereBelongsTo($grupoEfetivo)
                ->whereDate('data_referencia', $hoje)
                ->lockForUpdate()
                ->max('numero');

            $numero = ((int) $ultimoNumero) + 1;
            $agora = now();

            return Senha::query()->create([
                'grupo_atendimento_id' => $grupoEfetivo->id,
                'tipo_prioridade_id' => $tipoPrioridade?->id,
                'nivel_prioridade' => $nivelEfetivo,
                'codigo' => $grupoEfetivo->prefixo.str_pad((string) $numero, 3, '0', STR_PAD_LEFT),
                'token' => Str::random(32),
                'numero' => $numero,
                'data_referencia' => $hoje,
                'status' => SenhaStatus::Aguardando,
                'emitida_em' => $agora,
                'observacao_triagem' => $observacaoTriagem !== null && trim($observacaoTriagem) !== ''
                    ? Str::limit(trim($observacaoTriagem), 255, '')
                    : null,
            ])->load(['grupoAtendimento', 'tipoPrioridade']);
        });
    }

    public function chamarProxima(Guiche $guiche, User $user): ?Senha
    {
        if (! $guiche->ativo || $guiche->status !== GuicheStatus::Ativo) {
            throw new FilaAtendimentoException('O guichê precisa estar ativo para chamar a próxima senha.');
        }

        $temAtendimentoAberto = Atendimento::query()
            ->whereBelongsTo($guiche)
            ->where('status', AtendimentoStatus::EmAtendimento)
            ->exists();

        if ($temAtendimentoAberto) {
            throw new FilaAtendimentoException('Finalize o atendimento em andamento antes de chamar outra senha.');
        }

        $temSenhaChamadaAberta = Senha::query()
            ->whereBelongsTo($guiche)
            ->whereDate('data_referencia', today())
            ->where('status', SenhaStatus::Chamada)
            ->exists();

        if ($temSenhaChamadaAberta) {
            throw new FilaAtendimentoException('Há uma senha chamada aguardando neste guichê. Inicie o atendimento ou finalize como ausente antes de chamar outra.');
        }

        return DB::transaction(function () use ($guiche, $user): ?Senha {
            $configuracao = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;

            $candidatas = Senha::query()
                ->with(['grupoAtendimento', 'tipoPrioridade'])
                ->whereDate('data_referencia', today())
                ->where('status', SenhaStatus::Aguardando)
                ->when(
                    $guiche->exclusivo_grupo && $guiche->grupo_atendimento_id !== null,
                    fn ($query) => $query->where('grupo_atendimento_id', $guiche->grupo_atendimento_id),
                )
                ->orderBy('emitida_em')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $senha = $this->escolherProximaSenha($candidatas, $guiche, $configuracao);

            if (! $senha) {
                return null;
            }

            $agora = now();

            $senha->forceFill([
                'status' => SenhaStatus::Chamada,
                'chamada_em' => $agora,
                'guiche_id' => $guiche->id,
            ])->save();

            $this->registrarChamada($senha, $guiche, $user, ChamadaTipo::Chamada, $agora);

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'guiche']);
        });
    }

    public function repetirChamada(Senha $senha, Guiche $guiche, User $user): Senha
    {
        if (! $guiche->ativo || $guiche->status !== GuicheStatus::Ativo) {
            throw new FilaAtendimentoException('O guichê precisa estar ativo para repetir a chamada.');
        }

        if (! in_array($senha->status, [SenhaStatus::Chamada, SenhaStatus::Atendendo], true)) {
            throw new FilaAtendimentoException('Apenas senhas chamadas podem ser repetidas.');
        }

        return DB::transaction(function () use ($senha, $guiche, $user): Senha {
            $agora = now();

            $senha->forceFill([
                'status' => SenhaStatus::Chamada,
                'chamada_em' => $agora,
                'guiche_id' => $guiche->id,
                'rechamadas_count' => $senha->rechamadas_count + 1,
            ])->save();

            $this->registrarChamada($senha, $guiche, $user, ChamadaTipo::Repeticao, $agora);

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'guiche']);
        });
    }

    public function rechamarAusente(Senha $senha, Guiche $guiche, User $user): Senha
    {
        $configuracao = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;

        if (! $configuracao->permitir_rechamada_ausente) {
            throw new FilaAtendimentoException('A rechamada de senhas ausentes está desativada nas configurações.');
        }

        if (! $guiche->ativo || $guiche->status !== GuicheStatus::Ativo) {
            throw new FilaAtendimentoException('O guichê precisa estar ativo para rechamar uma senha.');
        }

        if ($senha->status !== SenhaStatus::Ausente) {
            throw new FilaAtendimentoException('Apenas senhas marcadas como ausentes podem ser rechamadas por esta ação.');
        }

        $temAtendimentoAberto = Atendimento::query()
            ->whereBelongsTo($guiche)
            ->where('status', AtendimentoStatus::EmAtendimento)
            ->exists();

        if ($temAtendimentoAberto) {
            throw new FilaAtendimentoException('Finalize o atendimento em andamento antes de rechamar outra senha.');
        }

        return DB::transaction(function () use ($senha, $guiche, $user): Senha {
            $agora = now();

            if ($senha->atendimento()->exists()) {
                $senha->atendimento()->delete();
            }

            $senha->forceFill([
                'status' => SenhaStatus::Chamada,
                'chamada_em' => $agora,
                'guiche_id' => $guiche->id,
                'rechamadas_count' => $senha->rechamadas_count + 1,
            ])->save();

            $this->registrarChamada($senha, $guiche, $user, ChamadaTipo::Repeticao, $agora);

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'guiche']);
        });
    }

    public function marcarAusenteAntesDeIniciar(Senha $senha, Guiche $guiche, User $user, ?string $observacao = null): Senha
    {
        if ($senha->status !== SenhaStatus::Chamada) {
            throw new FilaAtendimentoException('Apenas senhas em chamada podem ser marcadas como ausentes diretamente.');
        }

        return DB::transaction(function () use ($senha, $guiche, $user, $observacao): Senha {
            $agora = now();

            $senha->forceFill([
                'status' => SenhaStatus::Ausente,
            ])->save();

            Atendimento::query()->updateOrCreate(
                ['senha_id' => $senha->id],
                [
                    'guiche_id' => $guiche->id,
                    'user_id' => $user->id,
                    'iniciado_em' => $senha->chamada_em ?? $agora,
                    'finalizado_em' => $agora,
                    'status' => AtendimentoStatus::Ausente,
                    'observacao' => $observacao ?: 'Não compareceu após chamada.',
                ],
            );

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'guiche']);
        });
    }

    public function iniciarAtendimento(Senha $senha, Guiche $guiche, User $user): Atendimento
    {
        if (! in_array($senha->status, [SenhaStatus::Chamada, SenhaStatus::Atendendo], true)) {
            throw new FilaAtendimentoException('A senha precisa estar em chamada para iniciar o atendimento.');
        }

        return DB::transaction(function () use ($senha, $guiche, $user): Atendimento {
            $senha->forceFill([
                'status' => SenhaStatus::Atendendo,
                'guiche_id' => $guiche->id,
            ])->save();

            return Atendimento::query()->firstOrCreate(
                ['senha_id' => $senha->id],
                [
                    'guiche_id' => $guiche->id,
                    'user_id' => $user->id,
                    'iniciado_em' => now(),
                    'status' => AtendimentoStatus::EmAtendimento,
                ],
            )->load(['senha.grupoAtendimento', 'senha.tipoPrioridade', 'guiche', 'user']);
        });
    }

    public function finalizarAtendimento(Atendimento $atendimento, AtendimentoStatus|string $status, ?string $observacao = null): Atendimento
    {
        $statusEnum = $status instanceof AtendimentoStatus ? $status : AtendimentoStatus::from($status);

        return DB::transaction(function () use ($atendimento, $statusEnum, $observacao): Atendimento {
            $senhaStatus = match ($statusEnum) {
                AtendimentoStatus::Finalizado => SenhaStatus::Finalizada,
                AtendimentoStatus::Ausente => SenhaStatus::Ausente,
                AtendimentoStatus::Cancelado => SenhaStatus::Cancelada,
                AtendimentoStatus::EmAtendimento => SenhaStatus::Atendendo,
            };

            $atendimento->forceFill([
                'status' => $statusEnum,
                'observacao' => $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null,
                'finalizado_em' => now(),
            ])->save();

            $atendimento->senha()->update(['status' => $senhaStatus->value]);

            return $atendimento->load(['senha.grupoAtendimento', 'senha.tipoPrioridade', 'guiche', 'user']);
        });
    }

    public function transferirSenha(
        Senha $senha,
        GrupoAtendimento $grupoDestino,
        Guiche $guicheOrigem,
        ?string $observacao = null,
    ): Senha {
        if (! $grupoDestino->ativo) {
            throw new FilaAtendimentoException('O grupo de destino está inativo.');
        }

        if (! in_array($senha->status, [SenhaStatus::Aguardando, SenhaStatus::Chamada, SenhaStatus::Atendendo], true)) {
            throw new FilaAtendimentoException('Esta senha não pode mais ser transferida.');
        }

        return DB::transaction(function () use ($senha, $grupoDestino, $guicheOrigem, $observacao): Senha {
            $atendimentoAberto = $senha->atendimento()->where('status', AtendimentoStatus::EmAtendimento)->first();

            if ($atendimentoAberto) {
                $atendimentoAberto->delete();
            }

            $nota = $observacao !== null && trim($observacao) !== '' ? trim($observacao) : $senha->observacao_triagem;

            $senha->forceFill([
                'grupo_atendimento_id' => $grupoDestino->id,
                'origem_guiche_id' => $guicheOrigem->id,
                'guiche_id' => null,
                'status' => SenhaStatus::Aguardando,
                'transferida_em' => now(),
                'observacao_triagem' => $nota !== null ? Str::limit($nota, 255, '') : null,
            ])->save();

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'origemGuiche']);
        });
    }

    public function cancelarSenha(Senha $senha): Senha
    {
        if (! in_array($senha->status, [SenhaStatus::Aguardando, SenhaStatus::Chamada], true)) {
            throw new FilaAtendimentoException('Apenas senhas aguardando ou chamadas podem ser canceladas.');
        }

        $senha->forceFill([
            'status' => SenhaStatus::Cancelada,
        ])->save();

        return $senha;
    }

    public function encerrarSenhasPendentes(?CarbonInterface $antesDe = null): int
    {
        $limite = ($antesDe ?? today())->toDateString();

        return Senha::query()
            ->whereDate('data_referencia', '<', $limite)
            ->whereIn('status', [SenhaStatus::Aguardando->value, SenhaStatus::Chamada->value])
            ->update(['status' => SenhaStatus::Expirada->value]);
    }

    /**
     * Retorna a fila aguardando ordenada exatamente na ordem prevista de chamada para o guichê.
     *
     * @return list<array<string, mixed>>
     */
    public function filaOrdenadaParaGuiche(?Guiche $guiche = null, int $limite = 20): array
    {
        $configuracao = ConfiguracaoAtendimento::ativa() ?? new ConfiguracaoAtendimento;

        $candidatas = Senha::query()
            ->with(['grupoAtendimento', 'tipoPrioridade', 'origemGuiche'])
            ->whereDate('data_referencia', today())
            ->where('status', SenhaStatus::Aguardando)
            ->when(
                $guiche && $guiche->exclusivo_grupo && $guiche->grupo_atendimento_id !== null,
                fn ($query) => $query->where('grupo_atendimento_id', $guiche->grupo_atendimento_id),
            )
            ->orderBy('emitida_em')
            ->orderBy('id')
            ->get();

        if ($candidatas->isEmpty()) {
            return [];
        }

        $ordenadas = collect();
        $restantes = $candidatas->values();
        $proxima = $guiche
            ? $this->escolherProximaSenha($restantes, $guiche, $configuracao)
            : $this->ordenarPorPrioridadeLegal($restantes)->first();

        if ($proxima) {
            $ordenadas->push($proxima);
            $restantes = $restantes->reject(fn (Senha $item): bool => $item->id === $proxima->id)->values();
        }

        $ordenadas = $ordenadas->concat($this->ordenarPorPrioridadeLegal($restantes))->take($limite)->values();
        $agora = now();

        return array_values($ordenadas->map(function (Senha $senha, int $index) use ($configuracao, $agora): array {
            $minutosEspera = max(0, (int) $senha->emitida_em->diffInMinutes($agora));
            $envelhecida = $senha->nivel_prioridade === NivelPrioridade::Geral
                && $configuracao->tempo_maximo_espera_comum_minutos > 0
                && $minutosEspera >= $configuracao->tempo_maximo_espera_comum_minutos;

            return [
                'id' => $senha->id,
                'codigo' => $senha->codigo,
                'status' => $senha->status->value,
                'nivel_prioridade' => $senha->nivel_prioridade->value,
                'nivel_label' => $senha->nivel_prioridade->label(),
                'public_label' => $senha->nivel_prioridade->publicLabel(),
                'emitida_em' => $senha->emitida_em->toISOString(),
                'minutos_espera' => $minutosEspera,
                'envelhecida' => $envelhecida,
                'posicao_prevista' => $index + 1,
                'observacao_triagem' => $senha->observacao_triagem,
                'transferida' => $senha->transferida_em !== null,
                'grupo_atendimento' => $senha->grupoAtendimento ? [
                    'id' => $senha->grupoAtendimento->id,
                    'nome' => $senha->grupoAtendimento->nome,
                    'prefixo' => $senha->grupoAtendimento->prefixo,
                    'eh_prioritario' => $senha->grupoAtendimento->eh_prioritario,
                ] : null,
                'tipo_prioridade' => $senha->tipoPrioridade ? [
                    'id' => $senha->tipoPrioridade->id,
                    'nome' => $senha->tipoPrioridade->nome,
                    'sigla' => $senha->tipoPrioridade->sigla,
                    'cor' => $senha->tipoPrioridade->cor,
                    'exige_comprovante' => $senha->tipoPrioridade->exige_comprovante,
                ] : null,
                'origem_guiche' => $senha->origemGuiche ? [
                    'id' => $senha->origemGuiche->id,
                    'nome' => $senha->origemGuiche->nome,
                ] : null,
            ];
        })->values()->all());
    }

    public function calcularPosicaoNaFila(Senha $senha): ?int
    {
        if ($senha->status !== SenhaStatus::Aguardando) {
            return null;
        }

        $candidatas = Senha::query()
            ->whereDate('data_referencia', $senha->data_referencia)
            ->where('status', SenhaStatus::Aguardando)
            ->orderBy('emitida_em')
            ->orderBy('id')
            ->get();

        $ordenadas = $this->ordenarPorPrioridadeLegal($candidatas)->values();
        $indice = $ordenadas->search(fn (Senha $item): bool => $item->id === $senha->id);

        return $indice === false ? null : ((int) $indice) + 1;
    }

    public function estimarEsperaMinutos(?int $posicao): ?int
    {
        if ($posicao === null || $posicao <= 0) {
            return null;
        }

        $guichesAtivos = max(
            1,
            Guiche::query()
                ->where('ativo', true)
                ->where('status', GuicheStatus::Ativo)
                ->count(),
        );

        $duracoes = Atendimento::query()
            ->where('status', AtendimentoStatus::Finalizado)
            ->whereDate('iniciado_em', today())
            ->whereNotNull('finalizado_em')
            ->latest('finalizado_em')
            ->limit(30)
            ->get(['iniciado_em', 'finalizado_em']);

        $mediaMinutos = 6.0;

        if ($duracoes->isNotEmpty()) {
            $soma = $duracoes->sum(fn (Atendimento $a): float => max(1.0, $a->iniciado_em->diffInSeconds($a->finalizado_em) / 60));
            $mediaMinutos = $soma / $duracoes->count();
        }

        return max(1, (int) ceil(($posicao * $mediaMinutos) / $guichesAtivos));
    }

    /**
     * @return array{0: GrupoAtendimento, 1: NivelPrioridade}
     */
    private function resolverGrupoENivel(GrupoAtendimento $grupoSelecionado, ?TipoPrioridade $tipoPrioridade): array
    {
        if ($tipoPrioridade !== null) {
            $nivel = $tipoPrioridade->nivel_prioridade;

            if (! $grupoSelecionado->eh_prioritario && $nivel->isPrioritario()) {
                $grupoCompativel = GrupoAtendimento::query()
                    ->where('ativo', true)
                    ->where('eh_prioritario', true)
                    ->where('nivel_prioridade', $nivel->value)
                    ->orderByDesc('prioridade')
                    ->first()
                    ?? GrupoAtendimento::query()
                        ->where('ativo', true)
                        ->where('eh_prioritario', true)
                        ->orderBy('nivel_prioridade')
                        ->orderByDesc('prioridade')
                        ->first();

                if ($grupoCompativel) {
                    return [$grupoCompativel, $nivel];
                }
            }

            return [$grupoSelecionado, $nivel];
        }

        $nivel = $grupoSelecionado->eh_prioritario && $grupoSelecionado->nivel_prioridade === NivelPrioridade::Geral
            ? NivelPrioridade::Legal
            : $grupoSelecionado->nivel_prioridade;

        return [$grupoSelecionado, $nivel];
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function escolherProximaSenha(
        Collection $candidatas,
        Guiche $guiche,
        ConfiguracaoAtendimento $configuracao,
    ): ?Senha {
        if ($candidatas->isEmpty()) {
            return null;
        }

        return match ($configuracao->estrategia) {
            EstrategiaFila::OrdemChegada => $this->escolherPorOrdemChegada($candidatas, $guiche),
            EstrategiaFila::PrioridadeAbsoluta => $this->escolherPorPrioridadeAbsoluta($candidatas, $configuracao),
            EstrategiaFila::Alternancia => $this->escolherPorAlternancia($candidatas, $configuracao),
            EstrategiaFila::HibridoComAfinidade => $this->escolherHibrido($candidatas, $guiche, $configuracao),
        };
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function escolherPorOrdemChegada(Collection $candidatas, Guiche $guiche): ?Senha
    {
        if ($guiche->grupo_atendimento_id !== null && ! $guiche->exclusivo_grupo) {
            $preferidas = $candidatas
                ->where('grupo_atendimento_id', $guiche->grupo_atendimento_id)
                ->sortBy(fn (Senha $s): array => [$s->emitida_em->timestamp, $s->id]);

            if ($preferidas->isNotEmpty()) {
                return $preferidas->first();
            }
        }

        return $candidatas
            ->sortBy(fn (Senha $s): array => [$s->emitida_em->timestamp, $s->id])
            ->first();
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function escolherPorPrioridadeAbsoluta(Collection $candidatas, ConfiguracaoAtendimento $configuracao): ?Senha
    {
        $especial = $this->filtrarPorNivel($candidatas, NivelPrioridade::Especial)->first();
        if ($especial) {
            return $especial;
        }

        $envelhecida = $this->senhaComumEnvelhecida($candidatas, $configuracao);
        if ($envelhecida) {
            return $envelhecida;
        }

        return $this->ordenarPorPrioridadeLegal($candidatas)->first();
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function escolherPorAlternancia(Collection $candidatas, ConfiguracaoAtendimento $configuracao): ?Senha
    {
        $prioritarias = $this->ordenarPorPrioridadeLegal(
            $candidatas->filter(fn (Senha $s): bool => $s->nivel_prioridade->isPrioritario()),
        );

        $comuns = $candidatas
            ->filter(fn (Senha $s): bool => ! $s->nivel_prioridade->isPrioritario())
            ->sortBy(fn (Senha $s): array => [$s->emitida_em->timestamp, $s->id])
            ->values();

        if ($prioritarias->isEmpty()) {
            return $comuns->first();
        }

        if ($comuns->isEmpty()) {
            return $prioritarias->first();
        }

        $especial = $prioritarias->first(fn (Senha $s): bool => $s->nivel_prioridade === NivelPrioridade::Especial);
        if ($especial) {
            return $especial;
        }

        $envelhecida = $this->senhaComumEnvelhecida($comuns, $configuracao);
        if ($envelhecida) {
            return $envelhecida;
        }

        $qtdComum = max(0, $configuracao->quantidade_comum);
        $qtdPrioritaria = max(0, $configuracao->quantidade_prioritaria);

        if ($qtdComum === 0) {
            return $prioritarias->first();
        }

        if ($qtdPrioritaria === 0) {
            return $comuns->first();
        }

        [$ultimaEhPrioritaria, $comunsSeguidas, $prioritariasSeguidas] = $this->contarCicloAtual($qtdComum + $qtdPrioritaria);

        if ($ultimaEhPrioritaria && $prioritariasSeguidas < $qtdPrioritaria) {
            return $prioritarias->first();
        }

        if (! $ultimaEhPrioritaria && $comunsSeguidas < $qtdComum) {
            return $comuns->first();
        }

        return $ultimaEhPrioritaria ? $comuns->first() : $prioritarias->first();
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function escolherHibrido(
        Collection $candidatas,
        Guiche $guiche,
        ConfiguracaoAtendimento $configuracao,
    ): ?Senha {
        $especial = $this->filtrarPorNivel($candidatas, NivelPrioridade::Especial)->first();
        if ($especial) {
            return $especial;
        }

        $prioridadeEmAtraso = $this->senhaPrioritariaEmAtraso($candidatas, $configuracao);

        if ($guiche->grupo_atendimento_id !== null && ! $guiche->exclusivo_grupo) {
            $grupoAfinidade = $guiche->grupoAtendimento;
            $doGrupo = $candidatas->where('grupo_atendimento_id', $guiche->grupo_atendimento_id);

            if ($grupoAfinidade?->eh_prioritario && $doGrupo->isNotEmpty()) {
                return $this->ordenarPorPrioridadeLegal($doGrupo)->first();
            }

            if ($prioridadeEmAtraso) {
                return $prioridadeEmAtraso;
            }

            if (! $grupoAfinidade?->eh_prioritario && $doGrupo->isNotEmpty()) {
                $candidatasAlternancia = $this->escolherPorAlternancia($candidatas, $configuracao);
                if ($candidatasAlternancia) {
                    return $candidatasAlternancia;
                }
            }
        }

        if ($prioridadeEmAtraso) {
            return $prioridadeEmAtraso;
        }

        return $this->escolherPorAlternancia($candidatas, $configuracao);
    }

    /**
     * Conta apenas chamadas originais (ignora repetições para não distorcer a alternância).
     *
     * @return array{0: bool, 1: int, 2: int}
     */
    private function contarCicloAtual(int $janela): array
    {
        $ultimas = Chamada::query()
            ->with('senha:id,nivel_prioridade')
            ->whereDate('chamada_em', today())
            ->where('tipo', ChamadaTipo::Chamada)
            ->orderByDesc('chamada_em')
            ->orderByDesc('id')
            ->limit(max(1, $janela))
            ->get();

        if ($ultimas->isEmpty()) {
            return [false, 0, 0];
        }

        $primeira = $ultimas->first();
        $ultimaEhPrioritaria = (bool) $primeira->senha?->nivel_prioridade->isPrioritario();
        $comunsSeguidas = 0;
        $prioritariasSeguidas = 0;

        foreach ($ultimas as $chamada) {
            $ehPrioritaria = (bool) $chamada->senha?->nivel_prioridade->isPrioritario();

            if ($ehPrioritaria !== $ultimaEhPrioritaria) {
                break;
            }

            if ($ehPrioritaria) {
                $prioritariasSeguidas++;
            } else {
                $comunsSeguidas++;
            }
        }

        return [$ultimaEhPrioritaria, $comunsSeguidas, $prioritariasSeguidas];
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     * @return Collection<int, Senha>
     */
    private function filtrarPorNivel(Collection $candidatas, NivelPrioridade $nivel): Collection
    {
        return $candidatas
            ->filter(fn (Senha $s): bool => $s->nivel_prioridade === $nivel)
            ->sortBy(fn (Senha $s): array => [$s->emitida_em->timestamp, $s->id])
            ->values();
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     * @return Collection<int, Senha>
     */
    private function ordenarPorPrioridadeLegal(Collection $candidatas): Collection
    {
        return $candidatas
            ->sortBy(fn (Senha $s): array => [
                $s->nivel_prioridade->value,
                $s->emitida_em->timestamp,
                $s->id,
            ])
            ->values();
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function senhaComumEnvelhecida(Collection $candidatas, ConfiguracaoAtendimento $configuracao): ?Senha
    {
        $limiteMinutos = $configuracao->tempo_maximo_espera_comum_minutos;

        if ($limiteMinutos <= 0) {
            return null;
        }

        $agora = now();

        return $candidatas
            ->filter(fn (Senha $s): bool => $s->nivel_prioridade === NivelPrioridade::Geral)
            ->filter(fn (Senha $s): bool => $s->emitida_em->diffInMinutes($agora) >= $limiteMinutos)
            ->sortBy(fn (Senha $s): array => [$s->emitida_em->timestamp, $s->id])
            ->first();
    }

    /**
     * @param  Collection<int, Senha>  $candidatas
     */
    private function senhaPrioritariaEmAtraso(Collection $candidatas, ConfiguracaoAtendimento $configuracao): ?Senha
    {
        $limiteMinutos = $configuracao->tempo_maximo_espera_prioritario_minutos;

        if ($limiteMinutos <= 0) {
            return null;
        }

        $agora = now();

        return $candidatas
            ->filter(fn (Senha $s): bool => in_array($s->nivel_prioridade, [NivelPrioridade::Especial, NivelPrioridade::Legal], true))
            ->filter(fn (Senha $s): bool => $s->emitida_em->diffInMinutes($agora) >= $limiteMinutos)
            ->sortBy(fn (Senha $s): array => [$s->nivel_prioridade->value, $s->emitida_em->timestamp, $s->id])
            ->first();
    }

    private function registrarChamada(
        Senha $senha,
        Guiche $guiche,
        User $user,
        ChamadaTipo $tipo,
        CarbonInterface $chamadaEm,
    ): Chamada {
        return Chamada::query()->create([
            'senha_id' => $senha->id,
            'guiche_id' => $guiche->id,
            'user_id' => $user->id,
            'tipo' => $tipo,
            'chamada_em' => $chamadaEm,
        ]);
    }
}
