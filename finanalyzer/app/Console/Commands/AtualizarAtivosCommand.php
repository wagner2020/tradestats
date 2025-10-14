<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ImportadorHistorico;

class AtualizarAtivosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * php artisan app:atualizar-ativos
     */
    protected $signature = 'app:atualizar-ativos';

    /**
     * The console command description.
     */
    protected $description = 'Atualiza automaticamente os ativos do Yahoo Finance.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $importador = app(ImportadorHistorico::class);
        $ativos = ['PETR4.SA', 'VALE3.SA', 'ITUB4.SA', 'ELET3.SA', 'BBAS3.SA'];

        foreach ($ativos as $t) {
            $qtde = $importador->importar($t, now()->subDays(7), now());
            $this->info("✅ {$t} atualizado ({$qtde} candles)");
        }

        $this->info('✔️ Atualização concluída com sucesso!');
    }
}
