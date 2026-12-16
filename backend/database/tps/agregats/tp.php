<?php

/* TP3 · Agrégats. Débloqué quand le TP2 est terminé. */
return [
    'code' => 'TP3',
    'title' => 'Agrégats et regroupements',
    'summary' => 'COUNT, AVG, GROUP BY et HAVING pour analyser les notes.',
    'difficulty' => 3,
    'duration_minutes' => 50,
    'position' => 3,
    'unlocks_after' => 'jointures',
    'exercises' => [
        [
            'title' => 'Compter les étudiants',
            'instructions' => 'Affiche le nombre d’étudiants par promo (colonnes promo, nb).',
            'solution' => 'SELECT promo, COUNT(*) AS nb FROM etudiants GROUP BY promo',
            'hints' => ['COUNT(*) compte les lignes.', 'GROUP BY promo fait un groupe par promo.'],
        ],
        [
            'title' => 'Moyenne par cours',
            'instructions' => 'Affiche l’intitulé de chaque cours et la moyenne de ses notes arrondie à 1 décimale (colonnes intitule, moyenne), triés par moyenne décroissante.',
            'solution' => 'SELECT c.intitule, ROUND(AVG(i.note), 1) AS moyenne FROM cours c JOIN inscriptions i ON i.cours_id = c.id GROUP BY c.intitule ORDER BY moyenne DESC',
            'check_mode' => 'ordered',
            'hints' => ['AVG(i.note) calcule la moyenne ; les NULL sont ignorés.', 'ROUND(valeur, 1) arrondit à une décimale.', 'ORDER BY moyenne DESC'],
            'max_points' => 15,
        ],
        [
            'title' => 'Cours populaires',
            'instructions' => 'Affiche l’intitulé des cours qui ont au moins 3 inscrits.',
            'solution' => 'SELECT c.intitule FROM cours c JOIN inscriptions i ON i.cours_id = c.id GROUP BY c.intitule HAVING COUNT(*) >= 3',
            'hints' => ['On filtre un groupe avec HAVING, pas WHERE.', 'HAVING COUNT(*) >= 3'],
            'max_points' => 15,
        ],
    ],
];
