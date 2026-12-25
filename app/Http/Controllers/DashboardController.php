<?php

namespace App\Http\Controllers;

use App\Models\Chamada;
use App\Services\DashboardMetricsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetricsService $metrics): Response
    {
        $dados = $metrics->obterMetricasDeHoje();

        $ultimasChamadas = Chamada::query()
            ->with([
                'senha.grupoAtendimento:id,nome,prefixo',
                'senha.tipoPrioridade:id,nome,sigla,cor',
                'guiche:id,nome,numero',
            ])
            ->whereDate('chamada_em', today())
            ->orderByDesc('chamada_em')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Chamada $c): array => [
                'id' => $c->id,
                'tipo' => $c->tipo->value,
                'chamada_em' => $c->chamada_em->toISOString(),
                'hora' => $c->chamada_em->format('H:i'),
                'senha' => [
                    'codigo' => $c->senha->codigo,
                    'nivel_label' => $c->senha->nivel_prioridade->label(),
                    'grupo_atendimento' => $c->senha->grupoAtendimento ? [
                        'nome' => $c->senha->grupoAtendimento->nome,
                    ] : null,
                ],
                'guiche' => [
                    'nome' => $c->guiche->nome,
                ],
            ]);

        return Inertia::render('Dashboard', [
            ...$dados,
            'ultimasChamadas' => $ultimasChamadas,
        ]);
    }
}
