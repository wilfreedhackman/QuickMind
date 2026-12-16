# 08 · Qualité et tests

## 1. Pyramide de tests

| Niveau | Outil | Où | Ce qu'on teste |
|---|---|---|---|
| Unitaire front | Vitest | `frontend/src/**/*.test.ts(x)` | Fonctions pures, hooks, utilitaires de thème, comparaison SQL côté client |
| Composant | Vitest + Testing Library + MSW | `frontend/src/**/*.test.tsx` | Rendu, interactions, états chargement/erreur/vide, accessibilité de base |
| Unitaire back | PHPUnit | `backend/tests/Unit` | Actions, services (correction SQL, calcul des points) |
| Feature back | PHPUnit + PostgreSQL | `backend/tests/Feature` | Chaque endpoint : succès, validation (422), non authentifié (401), interdit (403), introuvable (404) |
| Bout en bout | Playwright | `frontend/e2e` | Parcours critiques : connexion, faire un quiz, valider un TP, changer de thème |

Règle : **chaque endpoint a au moins un test feature par code de retour documenté** dans
l'OpenAPI.

## 2. Couverture visée

- Backend : 80 % des lignes sur `app/Actions`, `app/Services`, `app/Http`.
- Frontend : 70 % des lignes sur `src/features` et `src/shared`.
- La couverture est un indicateur, pas un objectif : un test doit vérifier un
  comportement, pas une implémentation.

## 3. Contrôles statiques

| Partie | Outil | Commande |
|---|---|---|
| Front, types | TypeScript strict | `npm run typecheck` |
| Front, lint | oxlint | `npm run lint` |
| Front, format | Prettier | `npm run format:check` |
| Back, format | Laravel Pint | `composer lint` |
| Back, analyse | Larastan niveau 6 | `composer analyse` |

Tout est lancé par `make lint` en local et par la CI sur chaque pull request.

## 4. Écrire un bon test

- Nom en français qui décrit le comportement : `it('affiche le badge du nombre de leçons')`,
  `test_un_visiteur_ne_voit_pas_les_workshops_brouillons`.
- Structure *Arrange / Act / Assert*, une seule raison d'échouer.
- Front : requêtes réseau simulées avec MSW, jamais d'appel réel. Sélecteurs par rôle
  ou texte (`getByRole`), pas par classe CSS.
- Back : base réinitialisée par `RefreshDatabase`, données par factories.
- Pas de `sleep`, pas de dépendance à l'heure (utiliser `Carbon::setTestNow`, `vi.useFakeTimers`).

## 5. Definition of Done

Une tâche est terminée quand :

1. Les critères d'acceptation de la user story sont remplis.
2. Les tests (nouveaux et existants) passent, contrôles statiques verts.
3. L'OpenAPI et `04-contrat-api.md` sont à jour si l'API change.
4. L'interface respecte le design system dans **les 5 thèmes**, en mobile et desktop.
5. L'accessibilité de base est vérifiée (clavier, focus, contraste).
6. Le `CHANGELOG.md` a une ligne dans `[Non publié]` si le changement est visible.
7. La pull request est relue et approuvée par au moins une personne.

## 6. Revue de code

Le relecteur vérifie, dans l'ordre : correction fonctionnelle, sécurité (autorisations,
données exposées), tests, lisibilité, respect des conventions. Les remarques de pur
style sont déléguées aux outils.
