<?php

namespace Database\Seeders;

use App\Services\ImportadorAtivos;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AtivoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(ImportadorAtivos::class)->importarDeBrapi();
    }

}
