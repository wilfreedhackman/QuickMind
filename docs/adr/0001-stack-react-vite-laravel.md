# ADR-0001 · React (Vite) en SPA et Laravel en API

- **Statut** : accepté
- **Date** : 2026-12-16

## Contexte

La plateforme est une application interactive (quiz chronométrés, éditeur SQL,
changement de thème instantané) utilisée surtout après connexion. Le référencement
n'est pas un besoin. L'équipe maîtrise PHP/Laravel côté serveur et souhaite du
**React pur** côté client, sans framework de rendu serveur.

## Décision

- Frontend : **React 19 + Vite + TypeScript**, application monopage (SPA), routage
  côté client avec React Router, données serveur avec TanStack Query.
- Backend : **Laravel 13** exposant une API JSON versionnée (`/api/v1`).
- Deux dossiers dans un même dépôt (`frontend/`, `backend/`), contrat commun dans
  `docs/api/openapi.yaml`.

## Options étudiées

| Option | Avantages | Inconvénients |
|---|---|---|
| React + Vite (SPA) + Laravel API | Séparation nette, front déployable en statique, outillage rapide | Deux déploiements, gestion CORS/cookies |
| Next.js + Laravel API | SSR, SEO | Rejeté : demande explicite de React pur, SSR inutile ici |
| Laravel + Inertia | Un seul déploiement | Couplage fort front/back, moins adapté à une future app mobile |

## Conséquences

- Le front et l'API doivent partager un domaine parent pour l'authentification par
  cookie (voir ADR-0004).
- L'OpenAPI est la source de vérité : toute modification d'API passe par ce fichier.
- Une future application mobile pourra réutiliser l'API (jetons Sanctum).
