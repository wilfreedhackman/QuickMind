<?php

namespace Database\Seeders;

use App\Models\Workshop;
use Illuminate\Database\Seeder;

/** Données de démonstration, identiques à la maquette. */
class WorkshopSeeder extends Seeder
{
    public function run(): void
    {
        $workshops = [
            ['mongodb-nosql', 'MongoDB & NoSQL', 'Modélise des documents, écris tes requêtes et maîtrise le pipeline d’agrégation.', 'donnees', 'blue', 'db', 200],
            ['algorithmique', 'Algorithmique', 'Tris, graphes et complexité : apprends à penser comme un compilateur.', 'algo', 'pink', 'cube', 280],
            ['reseaux-cloud', 'Réseaux & Cloud', 'Du modèle OSI aux architectures distribuées, couche après couche.', 'reseaux', 'green', 'planet', 150],
            ['machine-learning', 'Machine Learning', 'Régression, arbres et réseaux de neurones expliqués pas à pas.', 'ia', 'orange', 'bulb', 250],
            ['cybersecurite', 'Cybersécurité', 'Repère les failles, protège tes applis et réagis à un incident.', 'securite', 'violet', 'shield', 135],
        ];

        foreach ($workshops as $i => [$slug, $title, $description, $category, $gradient, $illustration, $minutes]) {
            Workshop::updateOrCreate(['slug' => $slug], [
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'gradient' => $gradient,
                'illustration' => $illustration,
                'duration_minutes' => $minutes,
                'position' => $i,
                'published_at' => now(),
            ]);
        }

    }
}
