<?php

namespace App\Console\Commands;

use App\Services\FilaAtendimentoService;
use Illuminate\Console\Command;

class EncerrarDiaAtendimentoCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'atendimento:encerrar-dia';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Marca como expiradas as senhas pendentes de dias anteriores.';

    /**
     * Execute the console command.
     */
    public function handle(FilaAtendimentoService $filaAtendimento): int
    {
        $total = $filaAtendimento->encerrarSenhasPendentes();

        $this->info("{$total} senha(s) pendente(s) marcada(s) como expirada(s).");

        return self::SUCCESS;
    }
}
