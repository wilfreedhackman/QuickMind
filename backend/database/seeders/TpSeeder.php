<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/** Charge les 3 TP SQL de démarrage (database/tps) et leurs schémas du bac à sable. */
class TpSeeder extends Seeder
{
    public function run(): void
    {
        // En test (SQLite), pas de base bac à sable : on ne charge que le contenu.
        $options = config('database.default') === 'pgsql' ? [] : ['--skip-sandbox' => true];
        Artisan::call('tp:sync', $options, $this->command?->getOutput());
    }
}
