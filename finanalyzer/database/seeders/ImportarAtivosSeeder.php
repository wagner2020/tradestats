<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\ImportadorHistorico;

class ImportarAtivosSeeder extends Seeder
{
    public function run(): void
    {
        $importador = app(ImportadorHistorico::class);

        $ativos = ['PETR4.SA', 'VALE3.SA', 'ELET3.SA', 'ITUB4.SA', 'BBAS3.SA'];

        foreach ($ativos as $t) {
            $importador->importar($t, now()->subMonths(6), now());
        }
    }
}
