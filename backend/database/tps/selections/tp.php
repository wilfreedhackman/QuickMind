<?php

/* TP1 · Sélections. Chargé par « php artisan tp:sync ». Les solutions ne sortent jamais du serveur. */
return [
    'code' => 'TP1',
    'title' => 'Sélections et filtres',
    'summary' => 'SELECT, WHERE, ORDER BY et LIMIT sur la table des étudiants.',
    'difficulty' => 1,
    'duration_minutes' => 30,
    'position' => 1,
    'unlocks_after' => null,
    'exercises' => [
        [
            'title' => 'Tous les étudiants',
            'instructions' => 'Affiche le nom et la ville de tous les étudiants.',
            'solution' => 'SELECT nom, ville FROM etudiants',
            'hints' => ['La table s’appelle « etudiants ».', 'SELECT colonne1, colonne2 FROM table'],
        ],
        [
            'title' => 'Filtrer par ville',
            'instructions' => 'Affiche le nom des étudiants qui habitent à Casablanca.',
            'solution' => "SELECT nom FROM etudiants WHERE ville = 'Casablanca'",
            'hints' => ['Utilise une clause WHERE.', "Les chaînes s'écrivent entre apostrophes : 'Casablanca'."],
        ],
        [
            'title' => 'Trier les résultats',
            'instructions' => 'Affiche le nom et l’année de naissance des étudiants de la promo P2027, du plus jeune au plus âgé.',
            'solution' => "SELECT nom, annee_naissance FROM etudiants WHERE promo = 'P2027' ORDER BY annee_naissance DESC, nom",
            'check_mode' => 'ordered',
            'hints' => ['ORDER BY trie les lignes.', 'Le plus jeune a l’année de naissance la plus grande : DESC.', 'En cas d’égalité, trie par nom.'],
        ],
        [
            'title' => 'Les 3 premiers',
            'instructions' => 'Affiche les 3 premiers étudiants par ordre alphabétique (colonne nom uniquement).',
            'solution' => 'SELECT nom FROM etudiants ORDER BY nom LIMIT 3',
            'check_mode' => 'ordered',
            'hints' => ['ORDER BY nom trie par ordre alphabétique.', 'LIMIT 3 garde les trois premières lignes.'],
        ],
    ],
];
