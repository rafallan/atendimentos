<?php

namespace App\Http\Controllers;

use App\Models\Chamada;
use App\Models\ConfiguracaoAtendimento;
use Inertia\Inertia;
use Inertia\Response;

class PainelPublicoController extends Controller
{
    public function __invoke(): Response
    {
        $quantidade = ConfiguracaoAtendimento::query()
            ->where('ativo', true)
            ->latest('id')
            ->value('quantidade_ultimas_chamadas') ?? 5;

        return Inertia::render('atendimento/PainelPublico', [
            'chamadaAtual' => Chamada::query()
                ->with(['senha.grupoAtendimento', 'guiche'])
                ->latest('chamada_em')
                ->first(),
            'ultimasChamadas' => Chamada::query()
                ->with(['senha.grupoAtendimento', 'guiche'])
                ->latest('chamada_em')
                ->limit((int) $quantidade)
                ->get(),
        ]);
    }
}
