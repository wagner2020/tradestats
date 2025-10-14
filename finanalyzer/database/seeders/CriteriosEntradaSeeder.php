<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CriteriosEntradaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('criterios_entrada')->insert([
            'id' => 1,
            'ganho_min_percent' => 69.00,
            'trades_min' => 10,
            'exigir_resultado_positivo' => true,
            'perda_max_percent' => 2.50,
            'ganho_medio_min_percent' => 0.20,
            'volume_medio_min' => 500000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
