<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SerieTesteHistoricoSeeder extends Seeder
{
    public function run(): void
    {
        $ticker = 'TST.SA';
        $rows = [
            // date, adjClose, volume
            ['2024-01-02', 10.00, 1000],
            ['2024-01-03',  9.00, 1100],  // mínimo
            ['2024-01-04',  9.60, 1200],  // entra (>= 9 * 1.05)
            ['2024-01-05', 10.50, 1300],  // máximo pós-entrada
            ['2024-01-08', 10.20, 1400],  // drawdown ~2.86% (não sai)
            ['2024-01-09',  9.90, 1500],  // drawdown ~5.71% -> sai aqui
        ];

        foreach ($rows as [$d,$adj,$vol]) {
            DB::table('historico_precos')->updateOrInsert(
                ['ticker'=>$ticker,'data'=>$d],
                [
                    'abertura'=>$adj,'maxima'=>$adj,'minima'=>$adj,
                    'fechamento'=>$adj,'fechamento_ajustado'=>$adj,
                    'volume'=>$vol,'updated_at'=>now(),'created_at'=>now()
                ]
            );

            $this->call(\Database\Seeders\SerieTesteHistoricoSeeder::class);
        }
    }
}
