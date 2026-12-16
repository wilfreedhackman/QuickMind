# 11 · Roadmap

Les lots sont livrés dans l'ordre. Chaque lot se termine par une démo et un tag.
Les identifiants de user stories renvoient à [01-specifications-fonctionnelles.md](01-specifications-fonctionnelles.md).

## Lot 0 · Socle (v0.1.0) ✅

- Monorepo, Docker (PostgreSQL, Mailpit), Makefile.
- Frontend React + Vite + Tailwind, 5 thèmes, AppShell, page Workshops (cartes empilées).
- Backend Laravel + Sanctum, `GET /health`, `GET /workshops`, `GET /workshops/{slug}`.
- Documentation, règles, CI.

## Lots 1 à 3 + classement · Parcours étudiant complet et PWA (Non publié) ✅

Livré en une fois sur la branche `feat/parcours-complet-pwa` : tout le parcours étudiant
ci-dessous (lots 1, 2, 3 et US-LB du lot 4), les seeders de démonstration et la PWA
(installable, coquille hors ligne). Puis la création de cours par chaque utilisateur
(US-CRE : import Markdown, « Mes workshops », espace public ; ADR-0005).
Reste du lot 4 : export RGPD, suppression de compte.

## Lot 1 · Comptes et parcours de base (v0.2.0) ✅

- US-AUTH : inscription, connexion, déconnexion, mot de passe oublié.
- US-ONB : écran de bienvenue, choix du thème et de l'objectif.
- US-PROF : profil, changement de thème synchronisé.
- US-WS : détail d'un workshop, leçons, progression.
- Composants partagés : Button, Badge, ProgressBar, GlassIllustration.

## Lot 2 · Révision (v0.3.0) ✅

- US-QUIZ : quiz chronométré, correction serveur, écran de résultat.
- US-QA : pas à pas questions-réponses, auto-évaluation.
- US-HOME : accueil (workshop en cours, série, statistiques, graphe).

## Lot 3 · TP SQL (v0.4.0) ✅

- Moteur PGlite côté navigateur.
- Bac à sable serveur, `SandboxSqlRunner`, correction, indices, points.
- Commandes `tp:sync` et `tp:check`, 3 TP de démarrage (sélections, jointures, agrégats).
- US-TP complètes, tests de sécurité du bac à sable.

## Lot 4 · Classement et création de cours (v0.5.0)

- US-LB : classement de la promo par période.
- US-CRE-01 à 04 : créer ses cours depuis un fichier Markdown, les gérer, les partager. ✅
- Plus tard : modération / signalement de l'espace public, TP SQL dans le format Markdown.
- Export RGPD et suppression de compte.

## Lot 5 · Mise en production (v1.0.0)

- Déploiement recette et production, sauvegardes, supervision.
- Audit accessibilité et performance (Lighthouse ≥ 90 sur mobile).
- Revue de sécurité complète.

## Plus tard (idées)

- Quiz jouables hors ligne (la PWA ouvre déjà la coquille hors ligne, sans données).
- Répétition espacée sur les cartes Q&R.
- Notifications de rappel quotidien.
- Nouveaux types de TP (algorithmique avec exécution en WASM).
