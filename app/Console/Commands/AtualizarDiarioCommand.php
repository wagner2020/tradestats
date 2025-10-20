<?php

namespace App\Console\Commands;

use App\Models\Ativos;
use App\Services\ImportadorHistorico;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AtualizarDiarioCommand extends Command
{
    protected $signature = 'financas:atualizar-diario {--tickers=* : (opcional) lista de tickers}';
    protected $description = 'Importa/atualiza os candles do DIA ANTERIOR para todos os ativos habilitados (ou lista informada)';

    public function handle()
    {
        $importador = app(ImportadorHistorico::class);

        $inicio = Carbon::yesterday()->startOfDay();
        $fim    = Carbon::yesterday()->endOfDay();

        $tickers = $this->option('tickers');
        if (empty($tickers)) {
            $tickers = Ativos::tickersHabilitadosCached();
        }

        $this->info("⏱  Atualizando período {$inicio->toDateString()} → {$fim->toDateString()}");
        foreach ($tickers as $t) {
            try {
                $qtde = $importador->importar($t, $inicio, $fim);
                $this->info("✅ {$t} ({$qtde} candles)");
            } catch (\Throwable $e) {
                $this->error("❌ {$t}: " . $e->getMessage());
            }
        }

        $this->info('✔️ Atualização diária concluída.');
        return self::SUCCESS;
    }
}
