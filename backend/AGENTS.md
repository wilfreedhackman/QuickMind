# AGENTS.md : backend Laravel

Les règles générales sont dans [`../AGENTS.md`](../AGENTS.md) et priment sur ce fichier.

## Stack
- Laravel 13, PHP 8.3+, PostgreSQL 17, Sanctum (auth SPA par cookie).
- Tests : PHPUnit (`php artisan test`). Style : Laravel Pint. Analyse : Larastan (niveau 6, cible 8).

## Arborescence à respecter
```
app/
  Actions/            # un cas d'usage = une classe (ex. SubmitTpAttempt)
  Enums/              # enums PHP natifs (dégradés, illustrations, statuts…)
  Http/
    Controllers/Api/V1/
    Requests/         # FormRequest : validation + authorize()
    Resources/        # JsonResource : forme JSON du contrat (camelCase)
  Models/
  Policies/
  Services/Sandbox/   # exécution isolée des requêtes SQL des étudiants
database/
  factories/ migrations/ seeders/
tests/
  Feature/Api/V1/     # un fichier de test par ressource
  Unit/
```

## Recettes
- Nouvelle ressource API : migration → modèle + factory → FormRequest → Resource →
  contrôleur → route dans `routes/api.php` → test Feature → mise à jour de
  `docs/api/openapi.yaml`.
- Commandes : `composer lint`, `composer format`, `composer analyse`, `php artisan test`.
- Les tests utilisent SQLite en mémoire (voir `phpunit.xml`) ; les tests du moteur SQL
  qui ont besoin de PostgreSQL sont marqués `#[Group('pgsql')]` et tournent en CI.
