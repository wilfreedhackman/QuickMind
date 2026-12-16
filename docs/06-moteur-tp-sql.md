# 06 · Moteur des TP SQL

Ce document décrit comment un étudiant écrit, exécute et fait corriger une requête SQL.
Il est **normatif** : tout code qui exécute du SQL fourni par un utilisateur doit le
respecter.

## 1. Objectifs

- Retour **instantané** pendant l'écriture (pas d'aller-retour serveur à chaque essai).
- Correction **fiable et non trichable** : la solution ne quitte jamais le serveur.
- **Aucun risque** pour la base applicative.

## 2. Vue d'ensemble

```mermaid
sequenceDiagram
    participant E as Étudiant (navigateur)
    participant P as PGlite (WASM, dans l'onglet)
    participant A as API Laravel
    participant S as PostgreSQL revision_sandbox

    E->>A: GET /tps/{slug}
    A-->>E: schemaSql, seedSql, exercices (sans solution)
    E->>P: exécute schemaSql + seedSql
    loop Essais libres
        E->>P: SELECT … (Ctrl+Entrée)
        P-->>E: lignes + durée
    end
    E->>A: POST /tp-exercises/{id}/attempts {sql}
    A->>S: SET ROLE sandbox_reader, statement_timeout, BEGIN READ ONLY
    A->>S: requête étudiant (LIMIT 1000)
    A->>S: requête solution
    A->>A: compare les deux jeux de résultats
    A-->>E: verdict {isCorrect, rowCount, durationMs, points, diff}
```

## 3. Côté navigateur : PGlite

- Bibliothèque : `@electric-sql/pglite` (PostgreSQL compilé en WebAssembly).
- Une instance par TP, créée paresseusement à l'ouverture de l'exercice, détruite en
  quittant la page. Chargement via `import()` dynamique pour ne pas alourdir le bundle
  initial (`optimizeDeps.exclude` est déjà configuré dans `vite.config.ts`).
- Initialisation : exécuter `schemaSql` puis `seedSql` reçus de l'API.
- Le bouton **Exécuter** lance la requête dans PGlite et affiche le résultat
  (≤ 200 lignes affichées, compteur total).
- Le bouton **Valider** envoie la requête au serveur. Seul le verdict serveur compte
  pour les points.
- Bouton **Réinitialiser la base** : recrée l'instance.

Code attendu : `frontend/src/features/tp-sql/sql/` (`createTpDatabase.ts`, `runQuery.ts`,
`useTpDatabase.ts`) avec tests Vitest.

## 4. Côté serveur : bac à sable

### 4.1 Isolation

| Mesure | Détail |
|---|---|
| Base séparée | `revision_sandbox`, jamais la base applicative. Connexion Laravel `sandbox` (rôle lecture seule) dans `config/database.php`, forcée dans `SandboxSqlRunner` (jamais injectée). Une seconde connexion `sandbox_admin` (propriétaire, `SANDBOX_ADMIN_*`, par défaut l'utilisateur `DB_USERNAME`) sert **uniquement** à `tp:sync` pour créer les schémas et accorder les droits. |
| Rôle dédié | `sandbox_reader` : `SELECT` uniquement sur le schéma de chaque TP, aucun droit `CREATE`, `TEMP`, ni sur `pg_catalog` sensible. Créé par `docker/postgres/init.sql`. |
| Schéma par TP | Chaque TP a son schéma (`tp_jointures`, `tp_agregats`…) chargé par une commande artisan `tp:sync`. La requête s'exécute avec `SET LOCAL search_path = tp_xxx`. |
| Transaction lecture seule | `BEGIN TRANSACTION READ ONLY` puis `ROLLBACK` systématique. |
| Délai | `SET LOCAL statement_timeout = '2s'` (variable `SANDBOX_STATEMENT_TIMEOUT_MS`). |
| Taille | La requête est encapsulée : `SELECT * FROM (<requête>) AS q LIMIT 1001` ; au-delà de 1000 lignes → erreur « résultat trop grand ». |
| Requête unique | Refus des requêtes contenant plusieurs instructions (analyse avec un tokenizer qui ignore chaînes et commentaires). |
| Débit | `throttle:tp-attempts` : 20 validations par minute et par utilisateur. |
| Longueur | 5000 caractères maximum (FormRequest). |

Seules les requêtes `SELECT` / `WITH … SELECT` sont attendues. Le rôle et la
transaction lecture seule restent la vraie protection : la vérification textuelle n'est
qu'un confort pour donner un message clair.

### 4.2 Composant unique

Tout passe par `App\Services\Sandbox\SandboxSqlRunner` :

```php
final class SandboxSqlRunner
{
    public function run(string $schema, string $sql, int $maxRows = 1000): SqlResult;
}
```

`SqlResult` contient `columns`, `rows`, `rowCount`, `durationMs`, ou une `SqlError`
(message PostgreSQL nettoyé, sans détails d'infrastructure). **Aucun autre code ne doit
exécuter du SQL fourni par un utilisateur.**

### 4.3 Correction

`App\Actions\Tp\GradeTpAttempt` :

1. Exécute la requête de l'étudiant et la solution (`tp_exercises.solution_sql`, jamais
   sérialisée dans une Resource).
2. Compare selon `tp_exercises.check_mode` :
   - `unordered` (défaut) : mêmes colonnes (noms insensibles à la casse, même ordre),
     même multiensemble de lignes.
   - `ordered` : mêmes lignes dans le même ordre (exercices avec `ORDER BY`).
   - `columns_any_name` : on ignore les noms de colonnes (alias libres).
3. Normalise les valeurs : numériques comparés à 1e-6 près, dates en ISO 8601,
   espaces de fin ignorés.
4. Produit un `diff` pédagogique : `columns`, `row_count`, `values` ou `order`, avec un
   extrait (3 lignes max) attendu et obtenu. Jamais la solution complète.
5. Calcule les points : `max_points − 25 % par indice révélé`, minimum 25 %. Points
   attribués une seule fois par exercice (premier succès).
6. Enregistre la tentative dans `tp_attempts` (sql, verdict, durée, points).

## 5. Erreurs renvoyées à l'étudiant

| Cas | HTTP | Message |
|---|---|---|
| Erreur de syntaxe / colonne inconnue | 200, `isCorrect=false`, `error` | Message PostgreSQL (ligne, position) |
| Délai dépassé | 200, `error.code = timeout` | « La requête a dépassé 2 secondes. » |
| Plusieurs instructions | 422 | « Une seule requête à la fois. » |
| Écriture tentée | 200, `error.code = read_only` | « Les TP sont en lecture seule. » |
| Trop de lignes | 200, `error.code = too_many_rows` | « Plus de 1000 lignes : ajoute un filtre. » |
| Trop de validations | 429 | « Patiente quelques secondes. » |

## 6. Créer un TP

### 6.1 TP de la plateforme (équipe, en fichiers)

1. Écrire le dossier `backend/database/tps/<slug>/` : `schema.sql`, `seed.sql`,
   `tp.php` (tableau PHP : code, titre, difficulté, position, TP prérequis, exercices avec
   énoncé, indices, solution, mode). Format PHP plutôt que YAML pour éviter une dépendance
   (`symfony/yaml`) : voir `database/tps/jointures/tp.php`.
2. `php artisan tp:sync <slug>` (sans argument : tous les TP ; `--skip-sandbox` pour ne
   remplir que les tables, par exemple en SQLite) : recrée le schéma dans `revision_sandbox`, applique les
   droits du rôle, met à jour les tables `tps` et `tp_exercises`.
3. Tester chaque solution : `php artisan tp:check <slug>` (exécute chaque solution et
   vérifie qu'elle passe sa propre correction).

### 6.2 TP créés par les utilisateurs (import Markdown)

Format : [12-format-workshop-markdown.md](12-format-workshop-markdown.md#tp-sql). Le schéma et
les données sont écrits par l'utilisateur : ils ne passent **jamais** par `sandbox_admin`
(propriétaire, souvent superutilisateur). `App\Services\Sandbox\SandboxTpLoader` :

| Mesure | Détail |
|---|---|
| Filtre textuel | `AuthorScriptInspector` : seulement CREATE TABLE / INDEX / TYPE, ALTER TABLE, INSERT ; pas de nom qualifié `schema.table`, pas de `pg_*`, `dblink`, `set_config`, `OWNER TO`, trigger, règle. Confort et messages clairs. |
| Rôle par TP | `sandbox_admin` crée `rc_tp_u<id>` : LOGIN avec mot de passe aléatoire à usage unique, NOSUPERUSER, NOCREATEDB, NOCREATEROLE, NOINHERIT, NOBYPASSRLS. Il possède seulement son schéma `tp_u<id>`. **C'est la vraie protection** : même `RESET ROLE` ne donne rien, la session n'a jamais été privilégiée. |
| Accès | `REVOKE ALL ON SCHEMA public FROM PUBLIC`, `REVOKE TEMPORARY ON DATABASE … FROM PUBLIC` ; aucun droit sur les schémas des autres TP. |
| Exécution | Connexion dédiée `sandbox_author` ouverte avec ce rôle, une transaction, `statement_timeout` 5 s par partie. |
| Après chargement | Le rôle passe NOLOGIN ; `sandbox_reader` reçoit USAGE + SELECT ; les élèves passent par `SandboxSqlRunner` comme pour les autres TP. |
| Vérification | Chaque solution s'exécute par `SandboxSqlRunner` ; erreur ou 0 ligne → 422, rien n'est gardé (schéma et rôle supprimés). L'aperçu utilise un schéma jetable `tp_check_<aléa>`. |
| Suppression | `DROP OWNED BY` + `DROP ROLE` + `DROP SCHEMA … CASCADE`. |

En production, `SANDBOX_ADMIN_*` doit pouvoir créer des rôles (`CREATEROLE`) et des schémas
dans `revision_sandbox` ; il n'a pas besoin d'être superutilisateur.

## 7. Tests obligatoires

- Unitaires : comparaison des résultats (chaque `check_mode`, normalisation), tokenizer
  multi-instructions, calcul des points.
- Feature (avec PostgreSQL) : `INSERT`/`DROP`/`pg_sleep(5)` refusés, timeout respecté,
  solution absente de toutes les réponses JSON, limite de débit.
- Frontend : `runQuery` sur une instance PGlite de test (à écrire : PGlite charge du WASM,
  à faire tourner dans un test Playwright plutôt que sous jsdom).

TP d'utilisateurs : `tests/Unit/WorkshopMarkdown/TpMarkdownParserTest.php` (format, filtre
`AuthorScriptInspector`), `tests/Feature/Api/V1/StudioTpTest.php` (chargeur simulé : aperçu,
erreurs par ligne, TP privé puis partagé, points, 503). Le chargement réel a été vérifié sur
PostgreSQL (aperçu, import, correction serveur).

État actuel : unitaires `tests/Unit/Sandbox`, Feature `tests/Feature/Api/V1/TpTest.php`
(runner simulé : verrous, indices, points, absence des solutions). Les refus `INSERT`,
`pg_sleep`, timeout sont vérifiés à la main sur PostgreSQL et par `php artisan tp:check`.
