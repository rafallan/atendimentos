<?php

namespace App\Services;

use App\Enums\AtendimentoStatus;
use App\Enums\ChamadaTipo;
use App\Enums\GuicheStatus;
use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use App\Models\Atendimento;
use App\Models\Chamada;
use App\Models\Guiche;
use App\Models\Senha;

class DashboardMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function obterMetricasDeHoje(): array
    {
        $hoje = today();

        $senhasHoje = Senha::query()
            ->whereDate('data_referencia', $hoje)
            ->get(['id', 'status', 'nivel_prioridade', 'emitida_em', 'chamada_em']);

        $atendimentosHoje = Atendimento::query()
            ->with(['guiche:id,nome,numero,status'])
            ->whereDate('iniciado_em', $hoje)
            ->get(['id', 'guiche_id', 'user_id', 'status', 'iniciado_em', 'finalizado_em']);

        $chamadasHoje = Chamada::query()
            ->whereDate('chamada_em', $hoje)
            ->where('tipo', ChamadaTipo::Chamada)
            ->get(['id', 'chamada_em']);

        $aguardando = $senhasHoje->where('status', SenhaStatus::Aguardando)->count();
        $finalizadas = $senhasHoje->where('status', SenhaStatus::Finalizada)->count();
        $ausentes = $senhasHoje->where('status', SenhaStatus::Ausente)->count();
        $canceladas = $senhasHoje->where('status', SenhaStatus::Cancelada)->count();
        $emAtendimento = $atendimentosHoje->where('status', AtendimentoStatus::EmAtendimento)->count();
        $guichesAtivos = Guiche::query()->where('ativo', true)->where('status', GuicheStatus::Ativo)->count();

        $senhasChamadas = $senhasHoje->whereNotNull('chamada_em');
        $tmeMinutos = $senhasChamadas->isNotEmpty()
            ? round($senhasChamadas->avg(fn (Senha $s): float => max(0.0, $s->emitida_em->diffInSeconds($s->chamada_em) / 60)), 1)
            : 0.0;

        $atendimentosFinalizados = $atendimentosHoje
            ->where('status', AtendimentoStatus::Finalizado)
            ->whereNotNull('finalizado_em');

        $tmaMinutos = $atendimentosFinalizados->isNotEmpty()
            ? round($atendimentosFinalizados->avg(fn (Atendimento $a): float => max(0.0, $a->iniciado_em->diffInSeconds($a->finalizado_em) / 60)), 1)
            : 0.0;

        $encerradas = $finalizadas + $ausentes;
        $taxaAusencia = $encerradas > 0 ? round(($ausentes / $encerradas) * 100, 1) : 0.0;

        $porNivel = collect(NivelPrioridade::cases())->map(function (NivelPrioridade $nivel) use ($senhasHoje): array {
            $doNivel = $senhasHoje->where('nivel_prioridade', $nivel);
            $chamadasDoNivel = $doNivel->whereNotNull('chamada_em');

            return [
                'nivel' => $nivel->value,
                'label' => $nivel->label(),
                'total' => $doNivel->count(),
                'aguardando' => $doNivel->where('status', SenhaStatus::Aguardando)->count(),
                'tme_minutos' => $chamadasDoNivel->isNotEmpty()
                    ? round($chamadasDoNivel->avg(fn (Senha $s): float => max(0.0, $s->emitida_em->diffInSeconds($s->chamada_em) / 60)), 1)
                    : 0.0,
            ];
        })->values();

        $horas = [];
        foreach (range(7, 20) as $hora) {
            $horas[$hora] = 0;
        }

        foreach ($chamadasHoje as $chamada) {
            $hora = (int) $chamada->chamada_em->format('G');
            if (! array_key_exists($hora, $horas)) {
                $horas[$hora] = 0;
            }
            $horas[$hora]++;
        }

        ksort($horas);

        $porHora = collect($horas)->map(fn (int $total, int $hora): array => [
            'hora' => str_pad((string) $hora, 2, '0', STR_PAD_LEFT).'h',
            'total' => $total,
        ])->values();

        $produtividadeGuiches = Guiche::query()
            ->where('ativo', true)
            ->orderBy('numero')
            ->get(['id', 'nome', 'numero', 'status'])
            ->map(function (Guiche $guiche) use ($atendimentosHoje): array {
                $doGuiche = $atendimentosHoje->where('guiche_id', $guiche->id);
                $fin = $doGuiche->where('status', AtendimentoStatus::Finalizado)->whereNotNull('finalizado_em');

                return [
                    'id' => $guiche->id,
                    'nome' => $guiche->nome,
                    'status' => $guiche->status->value,
                    'finalizados' => $fin->count(),
                    'ausentes' => $doGuiche->where('status', AtendimentoStatus::Ausente)->count(),
                    'em_atendimento' => $doGuiche->where('status', AtendimentoStatus::EmAtendimento)->count(),
                    'tma_minutos' => $fin->isNotEmpty()
                        ? round($fin->avg(fn (Atendimento $a): float => max(0.0, $a->iniciado_em->diffInSeconds($a->finalizado_em) / 60)), 1)
                        : 0.0,
                ];
            })->values();

        return [
            'metricas' => [
                'aguardando' => $aguardando,
                'chamadas' => $chamadasHoje->count(),
                'emAtendimento' => $emAtendimento,
                'finalizadas' => $finalizadas,
                'ausentes' => $ausentes,
                'canceladas' => $canceladas,
                'guichesAtivos' => $guichesAtivos,
                'tmeMinutos' => $tmeMinutos,
                'tmaMinutos' => $tmaMinutos,
                'taxaAusencia' => $taxaAusencia,
            ],
            'porNivel' => $porNivel,
            'porHora' => $porHora,
            'produtividadeGuiches' => $produtividadeGuiches,
        ];
    }
}
