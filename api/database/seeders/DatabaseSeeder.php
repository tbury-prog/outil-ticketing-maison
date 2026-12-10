<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ReferentielSeeder::class,
            UtilisateurSeeder::class,
            ServiceSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call([DemoSeeder::class, DemoHistoriqueSeeder::class]);
        }
    }
}
