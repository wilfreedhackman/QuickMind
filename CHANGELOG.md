# Journal des modifications

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions
[SemVer](https://semver.org/lang/fr/).

## [Non publié]

## [0.1.0] - 2026-12-16

### Ajouté
- Monorepo `frontend/` (React 19, Vite, Tailwind 4) et `backend/` (Laravel 13, Sanctum).
- Système de 5 thèmes par variables CSS et `ThemeProvider`.
- Ressource `workshops` de bout en bout : migration, modèle, seeder, `GET /api/v1/workshops`,
  tests, page React avec cartes empilées.
- Documentation : règles (`AGENTS.md`), vision, spécifications, architecture, modèle de
  données, contrat d'API (OpenAPI 3.1), design system, moteur des TP SQL, sécurité,
  qualité, conventions, Git/CI, roadmap, ADR.
- CI GitHub Actions (lint, analyse, tests, build) et modèles d'issues et de PR.
