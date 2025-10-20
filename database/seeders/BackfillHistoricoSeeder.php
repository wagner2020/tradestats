<?php

namespace Database\Seeders;

use App\Models\Ativos;
use App\Services\ImportadorHistorico;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BackfillHistoricoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $importador = app(ImportadorHistorico::class);

        $inicio = Carbon::create(2025, 1, 1)->startOfDay();
        $fim    = now();

        $tickers = Ativos::tickersHabilitadosCached();

        foreach ($tickers as $t) {
            $this->command?->info("Importando {$t} de {$inicio->toDateString()} a {$fim->toDateString()}...");
            $importador->importar($t, $inicio, $fim);
        }

    }
}
