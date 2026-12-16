# AGENTS.md : règles du projet Revision Cours

Ce fichier est le **contrat de travail** du dépôt. Il s'applique à toute personne
et à tout agent IA (Claude Code, Copilot, Cursor…) qui modifie le code.
`CLAUDE.md` importe ce fichier. En cas de conflit, l'ordre de priorité est :
demande explicite de l'équipe > ce fichier > `docs/` > habitudes personnelles.

## 1. Le projet en une minute

- **Produit** : plateforme de révision par *workshops* (parcours de leçons), quiz,
  questions-réponses pas à pas, **TP SQL** exécutables et classement. Multithème.
- **Monorepo** :
  - `frontend/` : React 19 + TypeScript + Vite, Tailwind CSS 4, React Router,
    TanStack Query, PGlite (PostgreSQL WASM pour les TP SQL dans le navigateur).
  - `backend/` : Laravel 13 (PHP 8.3+), API JSON `/api/v1`, Sanctum (auth SPA par cookie),
    PostgreSQL.
  - `docs/` : vision, spécifications, architecture, contrat d'API, design system, ADR.
- **Maquette de référence** : voir `docs/05-design-system.md` (lien et captures).

## 2. Avant d'écrire du code

1. Lis la spec de la fonctionnalité dans `docs/01-specifications-fonctionnelles.md`.
2. Si tu touches l'API, lis `docs/04-contrat-api.md` et `docs/api/openapi.yaml`.
3. Si tu touches l'UI, lis `docs/05-design-system.md`.
4. Si la demande contredit une spec ou un ADR, **arrête-toi et signale-le**
   au lieu d'improviser.

## 3. Règles non négociables

### Contrat d'API
- `docs/api/openapi.yaml` est la **source de vérité**. Toute route ajoutée, modifiée
  ou supprimée met à jour l'OpenAPI **dans la même PR**.
- Préfixe `/api/v1`. Clés JSON en **camelCase**. Collections dans `{ "data": [...] }`.
- Erreurs au format Laravel : `{ "message": string, "errors"?: { champ: string[] } }`.
- Changement cassant = nouvelle version (`/api/v2`) ou ADR validé.

### Frontend
- Organisation **par fonctionnalité** : `src/features/<feature>/{pages,components,api,hooks}`.
  Le code partagé va dans `src/shared/`. Une feature n'importe jamais une autre feature
  (passer par `shared/`).
- **Aucune couleur en dur** dans les composants : uniquement les jetons de thème
  (`bg-bg`, `bg-surface`, `text-fg`, `text-muted`…) définis dans `src/styles/index.css`.
  Exception : les dégradés de cartes `bg-grad-*` et les textes sombres posés dessus.
- Appels réseau **uniquement** via `src/shared/api/http.ts` et TanStack Query
  (pas de `fetch` dispersés, pas de `useEffect` pour charger des données).
- Validation des formulaires avec `zod` + `react-hook-form`.
- Accessibilité : vrais `<button>` / `<a>`, `aria-label` sur les boutons icône,
  contraste AA (4.5:1), navigation clavier, focus visible.
- TypeScript strict : pas de `any`, pas de `@ts-ignore` sans commentaire justifié.

### Backend
- Contrôleurs **fins** : validation dans des `FormRequest`, logique métier dans
  `app/Actions` ou `app/Services`, sortie via des `JsonResource`.
- Contrôleurs d'API dans `app/Http/Controllers/Api/V1/`.
- Toute requête d'étudiant sur les TP SQL passe par le **SandboxSqlRunner**
  (connexion `sandbox`, rôle en lecture seule, timeout). Jamais par la connexion principale.
  Voir `docs/06-moteur-tp-sql.md`.
- Autorisation via **Policies**. Pas de vérification de rôle dans les contrôleurs.
- Migrations **réversibles** (`down()` obligatoire). Jamais modifier une migration déjà mergée.
- Pas de requêtes N+1 : `with()` / `withCount()` sur les relations utilisées.

### Sécurité et données
- Aucun secret dans le code ni dans Git. Seuls les `.env.example` sont versionnés.
- Pas de données personnelles réelles dans les seeders, fixtures ou captures.
- Voir `SECURITY.md` et `docs/07-securite-et-donnees-personnelles.md`.

## 4. Qualité attendue pour chaque PR

Une PR est « terminée » (Definition of Done) quand :

- [ ] La spec / les critères d'acceptation concernés sont respectés.
- [ ] Tests ajoutés ou mis à jour (Feature test Laravel par endpoint, test Vitest par
      composant ou hook non trivial).
- [ ] `frontend` : `npm run typecheck && npm run lint && npm test && npm run build` passent.
- [ ] `backend` : `composer lint && composer analyse && php artisan test` passent.
- [ ] OpenAPI, docs et `CHANGELOG.md` à jour si le comportement change.
- [ ] Rendu vérifié dans **au moins 2 thèmes** (un clair, un sombre) et en mobile + desktop.

## 5. Commandes utiles

```bash
make setup        # installe tout, crée les .env, lance PostgreSQL (Docker), migre et seed
make dev          # API Laravel (:8000) + frontend Vite (:5173)
make test         # tous les tests
make lint         # tous les linters
```

Détails : `README.md` et `docs/10-git-et-livraison.md`.

## 6. Git

- Branches : `feat/…`, `fix/…`, `docs/…`, `chore/…` depuis `main`.
- Commits **Conventional Commits** en français ou en anglais, mais cohérents :
  `feat(tp-sql): exécuter la requête dans PGlite`.
- PR petites (< 400 lignes hors fichiers générés), une intention par PR.
- Ne jamais pousser directement sur `main`. Ne jamais réécrire l'historique de `main`.

## 7. Pour les agents IA en particulier

- Fais les changements **minimaux** nécessaires ; n'ajoute pas de dépendance sans le dire
  et sans justification dans la PR.
- N'invente pas d'endpoint, de champ ou d'écran : s'il manque dans la spec, demande.
- Lance les tests et linters concernés avant de dire que c'est fini, et donne le résultat.
- Le fichier `backend/AGENTS.md`
  complète ce fichier pour le backend ; ce fichier-ci reste prioritaire.
