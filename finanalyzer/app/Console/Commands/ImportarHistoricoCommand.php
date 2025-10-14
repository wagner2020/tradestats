<?php

namespace App\Console\Commands;

use App\Services\ImportadorHistorico;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ImportarHistoricoCommand extends Command
{
    protected $signature = 'financas:importar
                            {ticker : Código do ativo (ex: PETR4 ou PETR4.SA)}
                            {--inicio= : Data inicial (YYYY-MM-DD)}
                            {--fim= : Data final (YYYY-MM-DD)}';

    protected $description = 'Importa candles históricos para o banco (upsert) usando o cliente do Yahoo Finance';

    public function handle(ImportadorHistorico $importador): int
    {
        $ticker = strtoupper($this->argument('ticker'));

        // datas opcionais (default: últimos 90 dias)
        $inicio = $this->option('inicio') ? Carbon::parse($this->option('inicio')) : now()->subDays(90)->startOfDay();
        $fim    = $this->option('fim')    ? Carbon::parse($this->option('fim'))    : now()->endOfDay();

        $this->info("Importando $ticker de {$inicio->toDateString()} até {$fim->toDateString()} ...");

        try {
            $qtd = $importador->importar($ticker, $inicio, $fim); // deve retornar int
            $this->info("$qtd registros upsertados.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Falha ao importar: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}

