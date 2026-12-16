# 09 · Conventions de code

## 1. Général

- Code (identifiants) en **anglais**, textes affichés et documentation en **français**.
- Commentaires : expliquer le *pourquoi*, pas le *quoi*.
- Encodage UTF-8, fins de ligne LF, indentation 2 espaces (front) / 4 espaces (PHP),
  imposés par `.editorconfig`.

## 2. Frontend (React + TypeScript)

### Structure par fonctionnalité

```
src/
  app/            # point d'entrée, routeur, fournisseurs
  shared/         # code réutilisable sans logique métier
    api/          # http.ts, queryClient.ts
    theme/        # thèmes
    ui/           # composants génériques (AppShell, Button…)
  features/
    workshops/
      api/        # types.ts + hooks TanStack Query (useWorkshops.ts)
      components/ # composants propres à la fonctionnalité
      pages/      # composants de route
```

Une fonctionnalité n'importe jamais depuis une autre `features/*`. Ce qui est partagé
remonte dans `shared/`.

### Nommage

| Élément | Convention | Exemple |
|---|---|---|
| Composant, fichier de composant | PascalCase | `WorkshopCard.tsx` |
| Hook | `use` + camelCase | `useWorkshops.ts` |
| Fonction, variable | camelCase | `nextTheme` |
| Type, interface | PascalCase, sans préfixe `I` | `Workshop` |
| Constante globale | SCREAMING_SNAKE_CASE | `THEMES` |
| Test | à côté du fichier, `.test.ts(x)` | `themes.test.ts` |

### Règles

- Composants fonctionnels uniquement, exports nommés (pas d'`export default` sauf
  contraintes d'outil).
- TypeScript strict, pas de `any` (utiliser `unknown` puis affiner).
- Données serveur : **toujours** via TanStack Query + `shared/api/http.ts`. Jamais de
  `fetch` direct, jamais de données serveur copiées dans un état local.
- Formulaires : react-hook-form + schéma zod.
- Validation des réponses d'API critiques avec zod (TP, quiz).
- Imports absolus avec `@/` (`@/shared/api/http`).
- Styles : utilitaires Tailwind basés sur les jetons (voir doc 05). Pas de CSS-in-JS.
- Routes et libellés d'URL en français (`/classement`, `/profil`).

## 3. Backend (Laravel)

### Structure

```
app/
  Actions/<Domaine>/      # une classe = un cas d'usage (GradeTpAttempt)
  Enums/                  # enums PHP adossés à des chaînes
  Http/
    Controllers/Api/V1/   # contrôleurs fins
    Requests/Api/V1/      # FormRequest (validation + authorize)
    Resources/            # JsonResource (sortie camelCase)
  Models/
  Policies/
  Services/               # intégrations techniques (Sandbox/SandboxSqlRunner)
```

### Nommage

| Élément | Convention | Exemple |
|---|---|---|
| Modèle | singulier PascalCase | `Workshop` |
| Table | pluriel snake_case | `workshops` |
| Colonne | snake_case | `lessons_count` |
| Clé JSON | camelCase | `lessonsCount` |
| Contrôleur | `<Ressource>Controller` | `WorkshopController` |
| Action | verbe + complément | `StartQuizAttempt` |
| FormRequest | `<Action><Ressource>Request` | `StoreTpAttemptRequest` |
| Test | `test_` + phrase en snake_case | `test_la_liste_ne_contient_que_les_workshops_publies` |

### Règles

- `declare(strict_types=1);` en tête des nouveaux fichiers, types de retour partout.
- Contrôleur : valider (FormRequest) → autoriser (Policy) → appeler une Action →
  renvoyer une Resource. Pas de logique métier dans le contrôleur.
- Pas de requêtes N+1 : `with()` / `withCount()`, et `Model::preventLazyLoading()` hors prod.
- Migrations réversibles (`down()` implémentée), jamais modifiées une fois sur `main` :
  on en crée une nouvelle.
- Colonnes secrètes (`solution_sql`, `is_correct`) dans `$hidden` **et** absentes des Resources.
- Pas de `env()` hors des fichiers `config/`.

## 4. SQL des TP

- Mots-clés en MAJUSCULES, identifiants en snake_case, une clause par ligne dans les
  solutions de référence.
