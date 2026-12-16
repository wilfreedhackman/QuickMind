# Revision Cours

Plateforme de révision par **workshops** : parcours de leçons, quiz chronométrés,
questions-réponses pas à pas, **TP SQL** exécutables dans le navigateur et classement
de promo. Interface mobile et desktop, **5 thèmes** (Nuit, Lin, Océan, Aurore, Menthe).

| Dossier | Contenu | Stack |
|---|---|---|
| [`frontend/`](frontend) | Application web (SPA) | React 19, TypeScript, Vite, Tailwind CSS 4, React Router, TanStack Query, PGlite |
| [`backend/`](backend) | API JSON `/api/v1` | Laravel 13, PHP 8.3+, Sanctum, PostgreSQL 17 |
| [`docs/`](docs) | Documentation projet | Vision, specs, architecture, contrat d'API, design system, ADR |

## Démarrage rapide

Prérequis : **Node 22+**, **PHP 8.3+** avec Composer, **Docker** (pour PostgreSQL et Mailpit).

```bash
git clone <url-du-depot> revision-cours && cd revision-cours
make setup   # dépendances, .env, PostgreSQL, migrations + données de démo
make dev     # API sur http://localhost:8000, frontend sur http://localhost:5173
```

Sans `make` :

```bash
docker compose up -d
cd backend  && composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed && php artisan serve
cd frontend && npm ci && cp .env.example .env.local && npm run dev
```

## Comptes de démonstration

`php artisan migrate:fresh --seed` crée 5 workshops (leçons, quiz, cartes pas à pas),
3 TP SQL, une promo « Promo 2026 » et ces comptes fictifs (mot de passe : `password`) :

| E-mail | Pour tester |
|---|---|
| `etudiant@revision.test` | Parcours en cours (leçons faites, 2 quiz, TP1 terminé, TP2 à 2/4, série de 5 jours, classement) et un cours importé, privé : « Docker et conteneurs » |
| `nouveau@revision.test` | Compte vide : premier lancement, tout est à découvrir |
| `partage@revision.test` | Autrice du cours « Git et GitHub » et du TP SQL « Bibliothèque municipale », partagés dans l'espace public (`/espace-public`) |

10 camarades fictifs remplissent le classement. Le premier écran d'un nouveau navigateur
est l'onboarding (`/bienvenue`) ; les e-mails de réinitialisation arrivent dans Mailpit.

## Application installable (PWA)

En production (`npm run build && npm run preview`), l'application est installable
(manifeste `public/manifest.webmanifest`, icônes `public/icons/`, service worker
`public/sw.js`). Hors ligne, la coquille s'ouvre et affiche un message ; les données
de l'API ne sont jamais mises en cache. Le service worker n'est pas actif avec `npm run dev`.
Icônes régénérables avec `node scripts/generate-icons.mjs`.

## Commandes

| Action | Backend (`backend/`) | Frontend (`frontend/`) |
|---|---|---|
| Lancer | `php artisan serve` | `npm run dev` |
| Tests | `php artisan test` | `npm test` / `npm run test:e2e` |
| Style | `composer lint` / `composer format` | `npm run lint` / `npm run format` |
| Types / analyse | `composer analyse` (Larastan) | `npm run typecheck` |
| Build | n/a | `npm run build` |
| TP SQL | `php artisan tp:sync` / `php artisan tp:check` | n/a |

## Documentation

Commence par [`docs/README.md`](docs/README.md). Les règles de contribution sont dans
[`AGENTS.md`](AGENTS.md) (valables pour les humains comme pour les agents IA) et
[`CONTRIBUTING.md`](CONTRIBUTING.md).

| Document | Pour quoi faire |
|---|---|
| [Vision produit](docs/00-vision-produit.md) | Le pourquoi, les utilisateurs, le périmètre |
| [Spécifications fonctionnelles](docs/01-specifications-fonctionnelles.md) | Écrans, user stories, critères d'acceptation |
| [Architecture](docs/02-architecture.md) | Composants, flux, arborescences |
| [Modèle de données](docs/03-modele-de-donnees.md) | Tables, relations, règles |
| [Contrat d'API](docs/04-contrat-api.md) + [OpenAPI](docs/api/openapi.yaml) | Endpoints, formats, erreurs, auth |
| [Design system](docs/05-design-system.md) | Thèmes, jetons, composants, maquette |
| [Moteur des TP SQL](docs/06-moteur-tp-sql.md) | Exécution et correction des requêtes |
| [Sécurité et données](docs/07-securite-et-donnees-personnelles.md) | Menaces, RGPD, règles |
| [Qualité et tests](docs/08-qualite-et-tests.md) | Stratégie de test, Definition of Done |
| [Conventions de code](docs/09-conventions-de-code.md) | Nommage, style, structure |
| [Git, CI et livraison](docs/10-git-et-livraison.md) | Branches, commits, CI, déploiement |
| [Roadmap](docs/11-roadmap.md) | Jalons et lots |
| [ADR](docs/adr) | Décisions d'architecture |

## Statut

Parcours étudiant complet (connexion → accueil → workshops et leçons → quiz et défi du
jour → pas à pas → TP SQL → classement → profil) et PWA. Reste à faire : l'export RGPD et la suppression de compte (voir la roadmap).
