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

✅ = implémenté, ⏳ = à implémenter.

| Méthode | Chemin | Description | Auth | État |
|---|---|---|---|---|
| GET | `/health` | état de l'API | non | ✅ |
| POST | `/auth/register` | inscription | non | ✅ |
| POST | `/auth/login` | connexion | non | ✅ |
| POST | `/auth/logout` | déconnexion | oui | ✅ |
| POST | `/auth/forgot-password` | lien de réinitialisation (toujours 202) | non | ✅ |
| POST | `/auth/reset-password` | nouveau mot de passe avec le jeton | non | ✅ |
| GET | `/me` | utilisateur courant | oui | ✅ |
| PATCH | `/me` | thème, objectif, rappel, nom | oui | ✅ |
| GET | `/me/dashboard` | données de l'accueil | oui | ✅ |
| GET | `/workshops` | exemples + mes cours ; `?space=public` : espace public ; `?q=` recherche | non* | ✅ |
| GET | `/workshops/{slug}` | détail (exemple, mon cours ou cours partagé) | non* | ✅ |
| GET | `/workshops/{slug}/lessons` | leçons + statut | oui | ✅ |
| GET | `/lessons/{id}` | contenu d'une leçon | oui | ✅ |
| POST | `/lessons/{id}/complete` | terminer une leçon | oui | ✅ |
| POST | `/workshops/{slug}/quiz-attempts` | démarrer un quiz | oui | ✅ |
| POST | `/quiz-attempts/{id}/answers` | répondre à une question | oui | ✅ |
| POST | `/quiz-attempts/{id}/finish` | terminer et obtenir le score | oui | ✅ |
| GET | `/daily-challenge` | état du défi du jour | oui | ✅ |
| POST | `/daily-challenge/attempts` | démarrer le défi du jour (1 fois par jour) | oui | ✅ |
| GET | `/workshops/{slug}/qa-cards` | cartes pas à pas | oui | ✅ |
| POST | `/qa-cards/{id}/reviews` | auto-évaluation | oui | ✅ |
| GET | `/tps` | liste des TP + statut | oui | ✅ |
| GET | `/tps/{slug}` | détail : schéma, données, exercices | oui | ✅ |
| POST | `/tp-exercises/{id}/hints` | révéler l'indice suivant | oui | ✅ |
| POST | `/tp-exercises/{id}/attempts` | valider une requête | oui | ✅ |
| GET | `/leaderboard?period=week\|month\|all` | classement de la promo | oui | ✅ |
| POST | `/me/workshops/import/preview` | analyser un fichier .md sans l'enregistrer | oui | ✅ |
| POST | `/me/workshops/import` | créer un cours depuis un fichier .md | oui | ✅ |
| GET, POST | `/me/workshops` | mes cours (brouillons compris), création d'un cours vide | oui | ✅ |
| GET, PATCH, DELETE | `/me/workshops/{id}` | contenu complet, modification, publication, partage, suppression | auteur | ✅ |
| POST | `/me/workshops/{id}/lessons` | ajouter une leçon | auteur | ✅ |
| PATCH, DELETE | `/me/lessons/{id}` | modifier, déplacer, supprimer une leçon | auteur | ✅ |
| POST | `/me/workshops/{id}/quiz-questions` | ajouter une question de QCM | auteur | ✅ |
| PATCH, DELETE | `/me/quiz-questions/{id}` | modifier (propositions comprises), supprimer | auteur | ✅ |
| POST | `/me/workshops/{id}/qa-cards` | ajouter une carte pas à pas | auteur | ✅ |
| PATCH, DELETE | `/me/qa-cards/{id}` | modifier, déplacer, supprimer une carte | auteur | ✅ |

\* Sans session : les seuls exemples de la plateforme, `progress` à `null` ; `space=public` répond 401.

« Mes workshops » (`/api/v1/me/workshops*`) : chaque utilisateur gère **ses** cours
(`WorkshopPolicy`, propriétaire seulement) ; le cours d'un autre ou un exemple répond **404**.
Ces routes désignent un workshop par son `id` (le slug peut changer) et renvoient les bonnes
réponses des QCM, jamais exposées ailleurs. L'import est limité à 20 requêtes par minute
(429) ; format du fichier : [12-format-workshop-markdown.md](12-format-workshop-markdown.md).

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
La réponse contient aussi `columns` et `rows` (200 lignes au plus) pour afficher le résultat.

Erreur SQL (syntaxe, délai dépassé, écriture refusée, trop de lignes) : **200** avec
`isCorrect: false` et `error = { "code": "syntax", "message": "syntax error at or near \"FORM\" (ligne 2)" }`
(codes : `syntax`, `timeout`, `read_only`, `too_many_rows`), comme décrit dans
[06-moteur-tp-sql.md](06-moteur-tp-sql.md). Seule une requête mal formée côté HTTP
(vide, plus de 5 000 caractères, plusieurs instructions) renvoie **422** sur `errors.sql`.

## Évolution du contrat

1. Modifier `api/openapi.yaml`.
2. Mettre à jour les types TypeScript (`features/*/api/types.ts`) et la `JsonResource`.
3. Ajouter / adapter le test Feature qui vérifie la structure JSON.
4. Décrire le changement dans `CHANGELOG.md`.
