# 11 · Roadmap

Les lots sont livrés dans l'ordre. Chaque lot se termine par une démo et un tag.
Les identifiants de user stories renvoient à [01-specifications-fonctionnelles.md](01-specifications-fonctionnelles.md).

## Lot 0 · Socle (v0.1.0) ✅

- Monorepo, Docker (PostgreSQL, Mailpit), Makefile.
- Frontend React + Vite + Tailwind, 5 thèmes, AppShell, page Workshops (cartes empilées).
- Backend Laravel + Sanctum, `GET /health`, `GET /workshops`, `GET /workshops/{slug}`.
- Documentation, règles, CI.

## Lot 1 · Comptes et parcours de base (v0.2.0)

- US-AUTH : inscription, connexion, déconnexion, mot de passe oublié.
- US-ONB : écran de bienvenue, choix du thème et de l'objectif.
- US-PROF : profil, changement de thème synchronisé.
- US-WS : détail d'un workshop, leçons, progression.
- Composants partagés : Button, Badge, ProgressBar, GlassIllustration.

## Lot 2 · Révision (v0.3.0)

- US-QUIZ : quiz chronométré, correction serveur, écran de résultat.
- US-QA : pas à pas questions-réponses, auto-évaluation.
- US-HOME : accueil (workshop en cours, série, statistiques, graphe).

## Lot 3 · TP SQL (v0.4.0)

- Moteur PGlite côté navigateur.
- Bac à sable serveur, `SandboxSqlRunner`, correction, indices, points.
- Commandes `tp:sync` et `tp:check`, 3 TP de démarrage (sélections, jointures, agrégats).
- US-TP complètes, tests de sécurité du bac à sable.

## Lot 4 · Classement et enseignant (v0.5.0)

- US-LB : classement de la promo par période.
- US-ADM : espace enseignant (créer un workshop, des questions, publier).
- Export RGPD et suppression de compte.

## Lot 5 · Mise en production (v1.0.0)

- Déploiement recette et production, sauvegardes, supervision.
- Audit accessibilité et performance (Lighthouse ≥ 90 sur mobile).
- Revue de sécurité complète.

## Plus tard (idées)

- Mode hors ligne (PWA) pour les quiz.
- Répétition espacée sur les cartes Q&R.
- Notifications de rappel quotidien.
- Nouveaux types de TP (algorithmique avec exécution en WASM).
