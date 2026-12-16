# 04. Contrat d'API

La **référence exécutable** est [`api/openapi.yaml`](api/openapi.yaml) (OpenAPI 3.1).
Ce document en explique les conventions. En cas d'écart, l'OpenAPI fait foi et
l'écart est un bug.

## Conventions

| Sujet | Règle |
|---|---|
| Base | `/api/v1` |
| Format | JSON UTF-8, en-tête `Accept: application/json` obligatoire |
| Nommage | clés en **camelCase** (`lessonsCount`), URL en **kebab-case** (`/tp-exercises`) |
| Identifiants | `slug` dans les URL pour les contenus publics, `id` numérique sinon |
| Dates | ISO 8601 avec fuseau (`2026-12-16T01:16:29+00:00`) |
| Collections | `{ "data": [...], "meta"?: {...}, "links"?: {...} }` |
| Élément seul | `{ "data": {...} }` |
| Pagination | `?page=2&perPage=20` ; `meta.currentPage`, `meta.lastPage`, `meta.total` |
| Filtres | paramètres simples (`?status=todo`, `?period=week`) |
| Versionnement | changement cassant = `/api/v2` ou ADR approuvé ; ajout de champ = non cassant |

## Authentification (Sanctum SPA)

1. `GET /sanctum/csrf-cookie` (hors `/api/v1`) pose le cookie `XSRF-TOKEN`.
2. `POST /api/v1/auth/login` ouvre la session (cookie HttpOnly, `SameSite=Lax`, `Secure` en prod).
3. Chaque requête qui modifie des données envoie `X-XSRF-TOKEN`.
4. `POST /api/v1/auth/logout` ferme la session.

Les routes protégées renvoient **401** sans session et **403** si la Policy refuse.

## Erreurs

| Code | Quand | Corps |
|---|---|---|
| 400 | requête mal formée | `{ "message" }` |
| 401 | non authentifié | `{ "message": "Unauthenticated." }` |
| 403 | non autorisé | `{ "message" }` |
| 404 | ressource absente ou non publiée | `{ "message" }` |
| 409 | conflit (ex. quiz déjà terminé) | `{ "message" }` |
| 422 | validation | `{ "message", "errors": { "champ": ["…"] } }` |
| 429 | trop de requêtes | `{ "message" }` + en-tête `Retry-After` |
| 500 | erreur serveur | `{ "message": "Server Error." }` (détails seulement dans les logs) |

## Limites de débit

| Groupe | Limite |
|---|---|
| `auth/*` | 5 / minute / IP + e-mail |
| `tp-exercises/*/attempts` | 20 / minute / utilisateur |
| reste de l'API | 120 / minute / utilisateur |

## Endpoints (v1)

✅ = implémenté dans le socle, ⏳ = à implémenter.

| Méthode | Chemin | Description | Auth | État |
|---|---|---|---|---|
| GET | `/health` | état de l'API | non | ✅ |
| POST | `/auth/register` | inscription | non | ⏳ |
| POST | `/auth/login` | connexion | non | ⏳ |
| POST | `/auth/logout` | déconnexion | oui | ⏳ |
| POST | `/auth/forgot-password` | lien de réinitialisation | non | ⏳ |
| GET | `/me` | utilisateur courant | oui | ✅ (brut) |
| PATCH | `/me` | thème, objectif, rappel, nom | oui | ⏳ |
| GET | `/me/dashboard` | données de l'accueil | oui | ⏳ |
| GET | `/workshops` | liste des workshops publiés | non* | ✅ |
| GET | `/workshops/{slug}` | détail d'un workshop | non* | ✅ |
| GET | `/workshops/{slug}/lessons` | leçons + statut | oui | ⏳ |
| GET | `/lessons/{id}` | contenu d'une leçon | oui | ⏳ |
| POST | `/lessons/{id}/complete` | terminer une leçon | oui | ⏳ |
| POST | `/workshops/{slug}/quiz-attempts` | démarrer un quiz | oui | ⏳ |
| POST | `/quiz-attempts/{id}/answers` | répondre à une question | oui | ⏳ |
| POST | `/quiz-attempts/{id}/finish` | terminer et obtenir le score | oui | ⏳ |
| GET | `/daily-challenge` | défi du jour | oui | ⏳ |
| GET | `/workshops/{slug}/qa-cards` | cartes pas à pas | oui | ⏳ |
| POST | `/qa-cards/{id}/reviews` | auto-évaluation | oui | ⏳ |
| GET | `/tps` | liste des TP + statut | oui | ⏳ |
| GET | `/tps/{slug}` | détail : schéma, données, exercices | oui | ⏳ |
| POST | `/tp-exercises/{id}/hints` | révéler l'indice suivant | oui | ⏳ |
| POST | `/tp-exercises/{id}/attempts` | valider une requête | oui | ⏳ |
| GET | `/leaderboard?period=week\|month\|all` | classement de la promo | oui | ⏳ |

\* Lecture publique du catalogue ; le champ `progress` vaut `null` sans session.

Les routes du back-office sont sous `/api/v1/admin/*` et exigent le rôle `teacher` ou `admin`.

## Exemple : `GET /api/v1/workshops`

```json
{
  "data": [
    {
      "id": 1,
      "slug": "mongodb-nosql",
      "title": "MongoDB & NoSQL",
      "description": "Modélise des documents, écris tes requêtes et maîtrise le pipeline d’agrégation.",
      "category": "donnees",
      "lessonsCount": 12,
      "durationMinutes": 200,
      "gradient": "blue",
      "illustration": "db",
      "progress": { "completedLessons": 4 }
    }
  ]
}
```

## Exemple : `POST /api/v1/tp-exercises/12/attempts`

Requête :
```json
{ "sql": "SELECT e.nom, c.intitule FROM etudiants e JOIN inscriptions i ON i.etudiant_id = e.id JOIN cours c ON c.id = i.cours_id WHERE c.semestre = 'S3';" }
```

Réponse 200 :
```json
{
  "data": {
    "isCorrect": true,
    "rowCount": 4,
    "durationMs": 12,
    "points": 10,
    "diff": null
  }
}
```

Réponse 200 (incorrecte) : `isCorrect: false` et `diff` du type
`{ "reason": "row_count", "expected": 4, "actual": 6 }`
(raisons possibles : `columns`, `row_count`, `values`, `order`).
Erreur SQL : 422 avec `errors.sql = ["syntax error at or near \"FORM\" (ligne 2)"]`.
Dépassement de délai : 422 avec `errors.sql = ["La requête a dépassé 2 secondes."]`.

## Évolution du contrat

1. Modifier `api/openapi.yaml`.
2. Mettre à jour les types TypeScript (`features/*/api/types.ts`) et la `JsonResource`.
3. Ajouter / adapter le test Feature qui vérifie la structure JSON.
4. Décrire le changement dans `CHANGELOG.md`.
