<?php

namespace App\Http\Controllers;

use App\Models\Atendimento;
use App\Models\Chamada;
use App\Models\Guiche;
use App\Models\Senha;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard', [
            'metricas' => [
                'aguardando' => Senha::query()->whereDate('data_referencia', today())->where('status', 'aguardando')->count(),
                'chamadas' => Chamada::query()->whereDate('chamada_em', today())->count(),
                'emAtendimento' => Atendimento::query()->where('status', 'em_atendimento')->count(),
                'guichesAtivos' => Guiche::query()->where('ativo', true)->where('status', 'ativo')->count(),
            ],
            'ultimasChamadas' => Chamada::query()
                ->with(['senha.grupoAtendimento', 'guiche'])
                ->latest('chamada_em')
                ->limit(5)
                ->get(),
        ]);
    }
}
