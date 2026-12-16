# Journal des modifications

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions
[SemVer](https://semver.org/lang/fr/).

## [Non publié]

### Ajouté
- Parcours étudiant complet : inscription, connexion, mot de passe oublié et
  réinitialisation, onboarding, accueil (workshop en cours, défi du jour, temps de
  révision, série, top 4, prochain TP), workshops et leçons à déverrouiller, quiz
  chronométré corrigé côté serveur, **défi du jour** (`/defi-du-jour`, +25 points),
  pas à pas questions-réponses avec auto-évaluation, TP SQL (éditeur, exécution locale
  PGlite, validation dans le bac à sable, indices, schéma), classement par période,
  profil (thème synchronisé, objectif, rappel, déconnexion).
- API : auth, `/me`, `/me/dashboard`, leçons, quiz, défi du jour, cartes Q&R, TP, classement
  (voir `docs/api/openapi.yaml`). Nouveaux endpoints par rapport au contrat initial :
  `POST /auth/reset-password`, `GET /lessons/{id}`, `GET /daily-challenge`,
  `POST /daily-challenge/attempts`.
- Moteur des TP SQL : `SandboxSqlRunner` (transaction lecture seule, délai, limite de lignes),
  comparaison des résultats, commandes `tp:sync` et `tp:check`, 3 TP (sélections, jointures,
  agrégats).
- Seeders de démonstration : 5 workshops avec leçons, quiz et cartes, promo, comptes
  `etudiant@`, `nouveau@` et `partage@revision.test`, 10 camarades fictifs.
- PWA : manifeste, icônes, service worker (coquille hors ligne, API jamais en cache),
  bouton « Installer l'application » dans le profil, bannière hors ligne.
- Tables `tp_hint_reveals` et colonne `quiz_attempts.question_ids`.
- Tests : Feature (auth, leçons, quiz, défi, Q&R, TP, classement) et unitaires (bac à sable).
- **Créer ses cours** (US-CRE, ADR-0005) : chaque utilisateur crée ses cours, sans rôle enseignant.
  `/creer` donne un prompt par type de workshop (cours complet, quiz seul, fiches pas à pas),
  accepte le fichier `.md` généré (dépôt ou copier-coller), affiche l'aperçu ou les erreurs par
  ligne, puis crée le cours (publié, privé). `/mes-workshops` pour corriger leçons, questions et
  cartes, réordonner, dépublier, supprimer. Format : `docs/12-format-workshop-markdown.md`.
- **TP SQL créés par les utilisateurs** (US-CRE-05) : format « TP SQL » dans `/creer` (prompt,
  dépôt du `.md` avec `# Schéma`, `# Données`, `# Exercice : …`). Le serveur exécute le schéma,
  les données et chaque solution dans le bac à sable, avec un **rôle PostgreSQL propre au TP**
  (aucun privilège hors de son schéma), et renvoie les erreurs avec leur ligne. « Mes TP SQL »
  dans `/mes-workshops` (partage, suppression), TP d'utilisateurs dans la liste « TP SQL » et dans
  l'espace public. API `/api/v1/me/tps*`, `GET /tps?space=public&q=`, colonnes `tps.owner_id`
  et `tps.is_public`. Pas de points pour l'auteur sur son propre TP.
- **Espace public** (`/espace-public`) : l'auteur coche « Partager dans l'espace public » ;
  tout utilisateur connecté trouve (recherche) et révise le cours, sans pouvoir le modifier.
- API : `/api/v1/me/workshops*` (dont `import` et `import/preview`), `GET /workshops?space=public&q=`,
  champs `isMine`, `isPublic`, `author`, `quizQuestionsCount`, `qaCardsCount` sur `Workshop`.
  Colonnes `workshops.owner_id` et `workshops.is_public`.
- Seeders : cours importés depuis `database/seeders/content/*.md` (privé pour `etudiant@`,
  public pour `partage@revision.test`).

### Corrigé
- Le défi du jour ne tire plus de questions d'un workshop en brouillon, ni des cours des autres.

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
