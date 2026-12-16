<?php

/* TP2 · Jointures. Débloqué quand le TP1 est terminé. */
return [
    'code' => 'TP2',
    'title' => 'Jointures',
    'summary' => 'Relie étudiants, inscriptions et cours avec INNER et LEFT JOIN.',
    'difficulty' => 2,
    'duration_minutes' => 45,
    'position' => 2,
    'unlocks_after' => 'selections',
    'exercises' => [
        [
            'title' => 'Inscriptions détaillées',
            'instructions' => 'Affiche le nom de chaque étudiant et l’identifiant des cours auxquels il est inscrit (colonnes nom, cours_id).',
            'solution' => 'SELECT e.nom, i.cours_id FROM etudiants e JOIN inscriptions i ON i.etudiant_id = e.id',
            'hints' => ['La table inscriptions fait le lien : etudiant_id → etudiants.id.', 'JOIN inscriptions i ON i.etudiant_id = e.id'],
        ],
        [
            'title' => 'Intitulés des cours',
            'instructions' => 'Affiche le nom de chaque étudiant et l’intitulé des cours auxquels il est inscrit (colonnes nom, intitule).',
            'solution' => 'SELECT e.nom, c.intitule FROM etudiants e JOIN inscriptions i ON i.etudiant_id = e.id JOIN cours c ON c.id = i.cours_id',
            'hints' => ['Il faut deux jointures.', 'JOIN cours c ON c.id = i.cours_id'],
        ],
        [
            'title' => 'Cours du semestre S3',
            'instructions' => 'Affiche le nom de chaque étudiant et l’intitulé des cours du semestre S3 auxquels il est inscrit.',
            'solution' => "SELECT e.nom, c.intitule FROM etudiants e JOIN inscriptions i ON i.etudiant_id = e.id JOIN cours c ON c.id = i.cours_id WHERE c.semestre = 'S3'",
            'hints' => ['Repars de l’exercice précédent.', "Ajoute WHERE c.semestre = 'S3'."],
        ],
        [
            'title' => 'Étudiants sans inscription',
            'instructions' => 'Affiche le nom des étudiants qui ne sont inscrits à aucun cours.',
            'solution' => 'SELECT e.nom FROM etudiants e LEFT JOIN inscriptions i ON i.etudiant_id = e.id WHERE i.etudiant_id IS NULL',
            'hints' => ['Un LEFT JOIN garde les étudiants même sans inscription.', 'Les colonnes de inscriptions valent alors NULL : filtre avec IS NULL.'],
            'max_points' => 15,
        ],
    ],
];
