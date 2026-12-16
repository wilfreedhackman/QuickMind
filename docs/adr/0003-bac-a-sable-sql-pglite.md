# ADR-0003 · TP SQL : PGlite dans le navigateur et validation serveur en bac à sable

- **Statut** : accepté
- **Date** : 2026-12-16

## Contexte

Les étudiants écrivent beaucoup de requêtes pendant un TP. Il faut un retour rapide,
une correction impossible à tricher et aucune exposition de la base applicative.

## Décision

- **Essais** : exécutés localement dans **PGlite** (PostgreSQL en WebAssembly), avec
  le schéma et les données du TP envoyés par l'API.
- **Validation** : la requête est rejouée côté serveur dans une base séparée
  `revision_sandbox`, avec un rôle en lecture seule, une transaction `READ ONLY`, un
  `statement_timeout` de 2 s et une limite de lignes. Le résultat est comparé à celui
  de la solution, qui ne quitte jamais le serveur.
- Toute exécution passe par `SandboxSqlRunner`. Détails : `docs/06-moteur-tp-sql.md`.

## Options étudiées

| Option | Avantages | Inconvénients |
|---|---|---|
| PGlite + validation serveur | Rapide, même dialecte (PostgreSQL), non trichable | ~3 Mo de WASM à charger à la demande |
| Tout côté serveur | Simple | Latence, charge serveur à chaque essai |
| Tout côté client (sql.js / SQLite) | Aucun serveur | Dialecte différent, solution exposée, triche facile |

## Conséquences

- PGlite est chargé en `import()` dynamique uniquement sur les pages de TP.
- Le serveur doit maintenir les schémas des TP dans la base bac à sable (`tp:sync`).
