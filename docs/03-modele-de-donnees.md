# 03. Modèle de données

Base PostgreSQL `revision_cours`. Noms de tables au pluriel en `snake_case`,
clés primaires `id` (bigint), horodatage `created_at` / `updated_at` partout.

## Diagramme

```mermaid
erDiagram
  users ||--o{ lesson_progress : "suit"
  users ||--o{ quiz_attempts : "passe"
  users ||--o{ qa_reviews : "s'auto-évalue"
  users ||--o{ tp_attempts : "soumet"
  users ||--o{ point_events : "gagne"
  users }o--|| cohorts : "appartient à"
  workshops ||--o{ lessons : "contient"
  workshops ||--o{ quiz_questions : "propose"
  workshops ||--o{ qa_cards : "propose"
  lessons ||--o{ lesson_progress : ""
  quiz_questions ||--o{ quiz_options : ""
  quiz_attempts ||--o{ quiz_answers : ""
  tps ||--o{ tp_exercises : "contient"
  tp_exercises ||--o{ tp_attempts : ""
  qa_cards ||--o{ qa_reviews : ""
```

## Tables

### `users`
| Colonne | Type | Règles |
|---|---|---|
| name | string | requis |
| email | string | unique, requis |
| password | string | haché (bcrypt) |
| role | enum `student` \| `teacher` \| `admin` | défaut `student` ; ne donne aucun droit sur les workshops (ADR-0005) |
| cohort_id | FK `cohorts` nullable | promo |
| theme | string(16) | `nuit` \| `lin` \| `ocean` \| `aurore` \| `menthe`, défaut `nuit` |
| daily_goal_minutes | smallint | défaut 30 |
| reminder_time | time nullable | rappel quotidien |
| timezone | string | défaut `Africa/Casablanca` (configurable) |

### `cohorts`
`name` (ex. « Promo 2026 »), `code` unique.

### `workshops` *(déjà créée)*
| Colonne | Type | Règles |
|---|---|---|
| slug | string | unique, utilisé dans les URL |
| title, description | string, text | requis |
| category | string(32) | `donnees` \| `algo` \| `reseaux` \| `ia` \| `securite` |
| gradient | string(16) | enum `WorkshopGradient` |
| illustration | string(16) | enum `GlassIllustration` |
| duration_minutes | smallint | estimation affichée |
| position | smallint | ordre d'affichage |
| published_at | timestamp nullable | `null` = brouillon |
| owner_id | FK users nullable, suppression en cascade | auteur ; `null` = exemple de la plateforme, visible de tous |
| is_public | boolean, défaut `false` | partagé dans l'espace public (cours d'un utilisateur) |

### `lessons`
`workshop_id`, `position`, `title`, `kind` (`cours` \| `exercice` \| `atelier` \| `cas`),
`duration_minutes`, `content_md` (Markdown), `published_at`.
Index unique (`workshop_id`, `position`).

### `lesson_progress`
`user_id`, `lesson_id`, `completed_at`, `time_spent_seconds`, `time_kind`
(`theorie` \| `pratique`, pour le graphique de l'accueil). Unique (`user_id`, `lesson_id`).

### `quiz_questions` et `quiz_options`
- `quiz_questions` : `workshop_id`, `prompt`, `explanation`, `position`, `is_daily_pool` (bool).
- `quiz_options` : `quiz_question_id`, `label`, `is_correct` (**jamais exposé** avant la réponse).

### `quiz_attempts` et `quiz_answers`
- `quiz_attempts` : `user_id`, `workshop_id` nullable (null = défi du jour), `started_at`,
  `finished_at`, `score`, `max_score`, `question_ids` (json : questions tirées, dans l'ordre,
  pour corriger sans jamais renvoyer les bonnes réponses).
- `quiz_answers` : `quiz_attempt_id`, `quiz_question_id`, `quiz_option_id`, `is_correct`,
  `answered_at`.

### `qa_cards` et `qa_reviews`
- `qa_cards` : `workshop_id`, `position`, `short_title`, `question`, `hint`, `answer_md`,
  `code_example`, `code_language`.
- `qa_reviews` : `user_id`, `qa_card_id`, `verdict` (`compris` \| `a_revoir`), `reviewed_at`,
  `next_review_on` (date).

### `tps` et `tp_exercises`
- `tps` : `code` (ex. `TP2`), `slug`, `title`, `summary`, `difficulty` (1-3),
  `duration_minutes`, `schema_sql` (création des tables), `seed_sql` (données),
  `position`, `published_at`, `unlocks_after_tp_id` nullable.
- `tp_exercises` : `tp_id`, `position`, `title`, `instructions`, `solution_sql`
  (**jamais exposée**), `check_mode` (`unordered` | `ordered` | `columns_any_name`, voir doc 06), `hints` (jsonb, liste ordonnée),
  `max_points`.

### `tp_attempts`
`user_id`, `tp_exercise_id`, `submitted_sql`, `is_correct`, `hints_used`, `points`,
`duration_ms` (exécution), `error_message` nullable, `created_at`.

### `tp_hint_reveals`
`user_id`, `tp_exercise_id`, `hint_index`, `created_at`. Unique (`user_id`, `tp_exercise_id`,
`hint_index`). Mémorise les indices déjà révélés : ils restent affichés et comptent dans la
pénalité de points (voir doc 06) même si la page est rechargée.

### `point_events`
Journal immuable des points : `user_id`, `source_type` / `source_id` (polymorphe),
`points`, `occurred_at`. Le classement et la série sont **calculés** à partir de ce
journal et de `lesson_progress` (pas de compteur modifiable à la main).

## Règles transverses

- Suppression d'un compte : anonymisation (`name` = « Compte supprimé », e-mail aléatoire),
  conservation des agrégats anonymes pour le classement historique.
- Les colonnes secrètes (`quiz_options.is_correct`, `tp_exercises.solution_sql`) ne sortent
  **jamais** dans une `JsonResource` destinée aux étudiants. Un test le vérifie.
- Tout changement de schéma passe par une migration réversible et met à jour ce document.
