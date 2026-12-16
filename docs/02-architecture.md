# 02. Architecture

## Vue d'ensemble

```mermaid
flowchart LR
  subgraph Navigateur
    SPA["SPA React (Vite)\nReact Router · TanStack Query"]
    PGL["PGlite (PostgreSQL WASM)\nexécution locale des TP"]
    SPA <--> PGL
  end
  subgraph Serveur
    API["API Laravel 13\n/api/v1 · Sanctum"]
    Q["Files d'attente\n(jobs : e-mails, recalcul classement)"]
    API --> Q
  end
  DB[("PostgreSQL\nrevision_cours")]
  SBX[("PostgreSQL\nrevision_sandbox\n(lecture seule)")]
  MAIL["SMTP"]
  SPA -- "HTTPS JSON + cookie de session" --> API
  API --> DB
  API -- "SandboxSqlRunner\n(timeout 2 s)" --> SBX
  Q --> MAIL
```

- **Frontend** : application monopage servie en fichiers statiques (CDN ou Nginx).
- **Backend** : API REST JSON sans rendu HTML (hors e-mails).
- **Authentification** : Laravel Sanctum en **mode SPA** (cookie de session HttpOnly +
  jeton XSRF). Frontend et API partagent le même domaine parent
  (`app.exemple.fr` / `api.exemple.fr`) ou le même domaine avec un proxy `/api`.
- **TP SQL** : double exécution. Locale (PGlite) pour le retour instantané, serveur
  (bac à sable PostgreSQL) pour la validation qui compte. Voir [`06-moteur-tp-sql.md`](06-moteur-tp-sql.md).

## Choix techniques

| Domaine | Choix | Pourquoi |
|---|---|---|
| UI | React 19 + TypeScript | demandé ; écosystème, typage |
| Build | Vite 8 | démarrage instantané, build rapide |
| Style | Tailwind CSS 4 + variables CSS | thèmes par `data-theme`, pas de CSS mort |
| Routage | React Router (mode bibliothèque) | standard, chargement paresseux des pages |
| Données serveur | TanStack Query + Axios | cache, états de chargement, invalidation |
| Formulaires | react-hook-form + zod | validation typée côté client |
| SQL navigateur | PGlite | vrai PostgreSQL en WASM, même dialecte que le serveur |
| API | Laravel 13 | demandé ; validation, ORM, files, tests intégrés |
| Auth | Sanctum (SPA) | cookie HttpOnly, pas de jeton en `localStorage` |
| Base | PostgreSQL 17 | robuste, même moteur que les TP |
| Tests | PHPUnit, Vitest, Testing Library, MSW, Playwright | pyramide de tests complète |
| Qualité | Pint, Larastan, oxlint, Prettier, TypeScript strict | contrôles automatiques en CI |

Les décisions sont tracées dans [`adr/`](adr).

## Arborescence frontend

```
frontend/src/
  app/                    # point d'entrée : App, router, providers
  features/
    auth/      pages/ components/ api/
    home/      pages/ components/ api/
    workshops/ pages/ components/ api/   # WorkshopCard, useWorkshops…
    quiz/      …
    qa/        …
    tp-sql/    pages/ components/ api/ engine/   # engine = wrapper PGlite
    leaderboard/ …
    profile/   …
    studio/    pages/ components/ api/   # créer un cours (import .md), mes workshops
  shared/
    api/        # http.ts (Axios), queryClient.ts, types communs
    theme/      # themes.ts, ThemeProvider, useTheme
    ui/         # AppShell, Button, Card, Badge, GlassIllustration, ProgressBar…
    lib/        # utilitaires purs (formatage, dates…)
  styles/index.css        # Tailwind + jetons de thème
  test/                   # setup Vitest, handlers MSW
```

Règles : une feature n'importe pas une autre feature ; `shared/` n'importe jamais `features/`.
Les pages sont chargées paresseusement (`lazy`) pour alléger le premier chargement.

## Arborescence backend

```
backend/
  app/
    Actions/              # cas d'usage (CompleteLesson, SubmitQuizAnswer, ValidateTpAttempt…)
    Enums/
    Http/Controllers/Api/V1/
    Http/Requests/
    Http/Resources/
    Models/
    Policies/
    Services/Sandbox/     # SandboxSqlRunner, ResultComparator
  database/{migrations,factories,seeders}
  routes/api.php          # toutes les routes /api/v1
  tests/{Feature/Api/V1,Unit}
```

## Flux principaux

### Connexion
1. Le SPA appelle `GET /sanctum/csrf-cookie` (cookie `XSRF-TOKEN`).
2. `POST /api/v1/auth/login` avec e-mail et mot de passe ; Laravel ouvre la session.
3. Les appels suivants envoient le cookie de session et l'en-tête `X-XSRF-TOKEN`
   (géré par Axios `withXSRFToken`).

### Validation d'un exercice de TP
1. L'étudiant écrit sa requête et clique « Exécuter » : PGlite l'exécute localement.
2. Il clique « Valider » : `POST /api/v1/tp-exercises/{id}/attempts` avec le SQL.
3. L'API exécute la requête dans le bac à sable (schéma du TP, rôle lecture seule,
   timeout), compare avec le résultat de la solution, enregistre la tentative et les points.
4. Réponse : verdict, écarts éventuels, points gagnés.

### PWA et hors ligne
- `public/manifest.webmanifest` + icônes `public/icons/` : application installable
  (bouton dans le profil via `beforeinstallprompt`, consigne manuelle sur iOS).
- `public/sw.js`, enregistré en production seulement (`shared/pwa/registerServiceWorker.ts`) :
  précache la coquille et les fichiers d'entrée, cache d'abord pour `/assets/*` (versionnés
  par Vite, y compris le WASM de PGlite une fois chargé), réseau d'abord pour les navigations
  avec repli sur `index.html`. `/api` et `/sanctum` ne passent **jamais** par le cache.
- TanStack Query en `networkMode: 'offlineFirst'` : hors ligne, les requêtes échouent
  vite et l'écran affiche « Tu es hors ligne » au lieu d'un chargement sans fin.
- `meta[name=theme-color]` suit le fond du thème actif.

## Environnements

| Environnement | Frontend | API | Base |
|---|---|---|---|
| Local | `localhost:5173` (proxy `/api`) | `localhost:8000` | Docker `postgres:17` |
| Préproduction | `staging.<domaine>` | `api.staging.<domaine>` | PostgreSQL managé |
| Production | `<domaine>` | `api.<domaine>` | PostgreSQL managé + sauvegardes |

Voir [`10-git-et-livraison.md`](10-git-et-livraison.md) pour la CI et le déploiement.
