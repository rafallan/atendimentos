<?php

namespace App\Services;

use App\Models\Atendimento;
use App\Models\Chamada;
use App\Models\ConfiguracaoAtendimento;
use App\Models\GrupoAtendimento;
use App\Models\Guiche;
use App\Models\Senha;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FilaAtendimentoService
{
    public function emitirSenha(GrupoAtendimento $grupoAtendimento, ?int $tipoPrioridadeId = null): Senha
    {
        return DB::transaction(function () use ($grupoAtendimento, $tipoPrioridadeId): Senha {
            $hoje = today();

            $ultimoNumero = Senha::query()
                ->whereBelongsTo($grupoAtendimento)
                ->whereDate('data_referencia', $hoje)
                ->lockForUpdate()
                ->max('numero');

            $numero = ((int) $ultimoNumero) + 1;

            return Senha::query()->create([
                'grupo_atendimento_id' => $grupoAtendimento->id,
                'tipo_prioridade_id' => $tipoPrioridadeId,
                'codigo' => $grupoAtendimento->prefixo.str_pad((string) $numero, 3, '0', STR_PAD_LEFT),
                'numero' => $numero,
                'data_referencia' => $hoje,
                'status' => 'aguardando',
                'emitida_em' => now(),
            ]);
        });
    }

    public function chamarProxima(Guiche $guiche, User $user): ?Senha
    {
        return DB::transaction(function () use ($guiche, $user): ?Senha {
            $senha = $this->proximaSenhaParaGuiche($guiche);

            if (! $senha) {
                return null;
            }

            $agora = now();

            $senha->forceFill([
                'status' => 'chamada',
                'chamada_em' => $agora,
                'guiche_id' => $guiche->id,
            ])->save();

            $this->registrarChamada($senha, $guiche, $user, 'chamada', $agora);

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'guiche']);
        });
    }

    public function repetirChamada(Senha $senha, Guiche $guiche, User $user): Senha
    {
        return DB::transaction(function () use ($senha, $guiche, $user): Senha {
            $agora = now();

            $senha->forceFill([
                'status' => 'chamada',
                'chamada_em' => $agora,
                'guiche_id' => $guiche->id,
            ])->save();

            $this->registrarChamada($senha, $guiche, $user, 'repeticao', $agora);

            return $senha->load(['grupoAtendimento', 'tipoPrioridade', 'guiche']);
        });
    }

    public function iniciarAtendimento(Senha $senha, Guiche $guiche, User $user): Atendimento
    {
        return DB::transaction(function () use ($senha, $guiche, $user): Atendimento {
            $senha->forceFill([
                'status' => 'atendendo',
                'guiche_id' => $guiche->id,
            ])->save();

            return Atendimento::query()->firstOrCreate(
                ['senha_id' => $senha->id],
                [
                    'guiche_id' => $guiche->id,
                    'user_id' => $user->id,
                    'iniciado_em' => now(),
                    'status' => 'em_atendimento',
                ],
            )->load(['senha.grupoAtendimento', 'guiche', 'user']);
        });
    }

    public function finalizarAtendimento(Atendimento $atendimento, string $status, ?string $observacao = null): Atendimento
    {
        return DB::transaction(function () use ($atendimento, $status, $observacao): Atendimento {
            $senhaStatus = match ($status) {
                'finalizado' => 'finalizada',
                'ausente' => 'ausente',
                'cancelado' => 'cancelada',
                default => 'finalizada',
            };

            $atendimento->forceFill([
                'status' => $status,
                'observacao' => $observacao,
                'finalizado_em' => now(),
            ])->save();

            $atendimento->senha()->update(['status' => $senhaStatus]);

            return $atendimento->load(['senha.grupoAtendimento', 'guiche', 'user']);
        });
    }

    private function proximaSenhaParaGuiche(Guiche $guiche): ?Senha
    {
        $grupos = GrupoAtendimento::query()
            ->where('ativo', true)
            ->when($guiche->grupo_atendimento_id, fn (Builder $query): Builder => $query->whereKey($guiche->grupo_atendimento_id))
            ->orderByDesc('prioridade')
            ->get();

        if ($grupos->isEmpty()) {
            return null;
        }

        $configuracao = ConfiguracaoAtendimento::query()
            ->where('ativo', true)
            ->latest('id')
            ->first();

        $grupoEscolhido = $this->grupoEscolhido($grupos, $configuracao);
        $senha = $this->senhaAguardando($grupoEscolhido);

        if ($senha) {
            return $senha;
        }

        return $grupos
            ->map(fn (GrupoAtendimento $grupo): ?Senha => $this->senhaAguardando($grupo))
            ->first(fn (?Senha $senha): bool => $senha !== null);
    }

    /**
     * @param  Collection<int, GrupoAtendimento>  $grupos
     */
    private function grupoEscolhido(Collection $grupos, ?ConfiguracaoAtendimento $configuracao): GrupoAtendimento
    {
        if ($grupos->count() === 1 || ! $configuracao) {
            return $grupos->first();
        }

        $prioritario = $grupos->first();
        $comum = $grupos->last();

        $ultimasChamadas = Chamada::query()
            ->with('senha:id,grupo_atendimento_id')
            ->whereDate('chamada_em', today())
            ->latest('chamada_em')
            ->limit($configuracao->quantidade_comum + $configuracao->quantidade_prioritaria)
            ->get();

        $comunsSeguidas = 0;

        foreach ($ultimasChamadas as $chamada) {
            if ($chamada->senha?->grupo_atendimento_id === $prioritario->id) {
                break;
            }

            if ($chamada->senha?->grupo_atendimento_id === $comum->id) {
                $comunsSeguidas++;
            }
        }

        if ($comunsSeguidas >= $configuracao->quantidade_comum && $this->senhaAguardando($prioritario)) {
            return $prioritario;
        }

        if ($this->senhaAguardando($comum)) {
            return $comum;
        }

        return $prioritario;
    }

    private function senhaAguardando(GrupoAtendimento $grupoAtendimento): ?Senha
    {
        return $grupoAtendimento
            ->senhas()
            ->where('status', 'aguardando')
            ->whereDate('data_referencia', today())
            ->orderBy('created_at')
            ->lockForUpdate()
            ->first();
    }

    private function registrarChamada(Senha $senha, Guiche $guiche, User $user, string $tipo, CarbonInterface $chamadaEm): Chamada
    {
        return Chamada::query()->create([
            'senha_id' => $senha->id,
            'guiche_id' => $guiche->id,
            'user_id' => $user->id,
            'tipo' => $tipo,
            'chamada_em' => $chamadaEm,
        ]);
    }
}
