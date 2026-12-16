# 10 · Git, CI et livraison

## 1. Branches

- `main` : toujours livrable, protégée (pas de push direct, PR + CI verte + 1 approbation).
- Branches de travail courtes depuis `main` : `feat/quiz-minuteur`, `fix/theme-contraste`,
  `docs/moteur-tp`, `chore/maj-deps`.
- Fusion par **squash merge** ; la branche est supprimée après fusion.

## 2. Commits

Format [Conventional Commits](https://www.conventionalcommits.org/fr/) :

```
<type>(<portée>): <résumé à l'impératif, en français, ≤ 72 caractères>

<corps facultatif : pourquoi, pas comment>

Refs #12
```

Types : `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`, `ci`, `perf`.
Portées usuelles : `front`, `api`, `tp`, `quiz`, `qa`, `theme`, `auth`, `docs`, `ci`.

Exemples : `feat(tp): valider une requête dans le bac à sable`,
`fix(theme): contraste du texte secondaire en thème lin`.

## 3. Pull requests

- Une PR = une user story ou un correctif, idéalement < 400 lignes modifiées.
- Remplir le modèle `.github/pull_request_template.md` (captures pour toute modif d'UI,
  dans au moins un thème clair et un thème sombre).
- Titre au format Conventional Commits (il devient le message du squash).

## 4. Intégration continue (GitHub Actions)

Fichier : `.github/workflows/ci.yml`. Déclenchée sur chaque PR et chaque push sur `main`.

| Job | Étapes |
|---|---|
| `frontend` | `npm ci` → `typecheck` → `lint` → `format:check` → `test` → `build` |
| `backend` | service PostgreSQL 17 → `composer install` → `pint --test` → `phpstan` → `php artisan test` |

Dependabot ouvre chaque semaine les PR de mise à jour (npm, composer, actions).

## 5. Versions et changelog

- [SemVer](https://semver.org/lang/fr/) : `MAJEUR.MINEUR.CORRECTIF`. Avant la 1.0, un
  changement incompatible incrémente le MINEUR.
- `CHANGELOG.md` au format [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) :
  chaque PR visible ajoute une ligne dans `[Non publié]`.
- Publier : déplacer `[Non publié]` sous le nouveau numéro, tag `vX.Y.Z` sur `main`.

## 6. Environnements et déploiement

| Environnement | Déclencheur | Contenu |
|---|---|---|
| Local | `make dev` | Docker (PostgreSQL, Mailpit) + `php artisan serve` + Vite |
| Recette | Fusion sur `main` | Déploiement automatique (à définir, lot 4) |
| Production | Tag `vX.Y.Z` | Déploiement manuel approuvé |

Déploiement type :

1. Frontend : `npm run build` → fichiers statiques de `frontend/dist` servis par un CDN
   ou par Nginx, avec repli de toutes les routes vers `index.html`.
2. Backend : `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`,
   `php artisan config:cache route:cache`, redémarrage de PHP-FPM et des workers de file.
3. Même domaine parent pour le front et l'API (ex. `app.exemple.fr` et `api.exemple.fr`)
   pour que les cookies Sanctum fonctionnent.

## 7. Revenir en arrière

- Frontend : redéployer le build du tag précédent.
- Backend : redéployer le tag précédent ; une migration n'est annulée (`migrate:rollback`)
  qu'après vérification qu'elle ne détruit pas de données.
