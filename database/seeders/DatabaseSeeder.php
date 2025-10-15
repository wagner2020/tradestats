<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Wagner',
            'email' => 'wagner@oninfo.net',
            'password' => Hash::make('123456'),
        ]);

//        $this->call(CriteriosEntradaSeeder::class);
//        $this->call(ImportarAtivosSeeder::class);
//        $this->call(SerieTesteHistoricoSeeder::class);


    }
}
