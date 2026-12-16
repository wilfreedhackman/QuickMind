<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Jeu de démonstration complet : `php artisan migrate:fresh --seed`.
 * Comptes : voir DemoSeeder (mot de passe « password »).
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            WorkshopSeeder::class,
            ContentSeeder::class,
            TpSeeder::class,
            DemoSeeder::class,
        ]);

        Cache::flush(); // classement recalculé avec les nouvelles données
    }
}
