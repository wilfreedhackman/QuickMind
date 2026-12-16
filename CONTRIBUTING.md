# Contribuer à Revision Cours

Merci de contribuer ! Ce guide décrit le **flux de travail**. Les règles de code
détaillées sont dans [`AGENTS.md`](AGENTS.md) et [`docs/09-conventions-de-code.md`](docs/09-conventions-de-code.md).

## 1. Choisir une tâche

- Chaque tâche correspond à une **issue** GitHub (modèles : bug, fonctionnalité).
- Une issue de fonctionnalité référence la user story de
  [`docs/01-specifications-fonctionnelles.md`](docs/01-specifications-fonctionnelles.md)
  (ex. `US-WS-01`) et reprend ses critères d'acceptation.
- Assigne-toi l'issue avant de commencer.

## 2. Créer une branche

```bash
git switch main && git pull
git switch -c feat/ws-01-liste-workshops
```

| Préfixe | Usage |
|---|---|
| `feat/` | nouvelle fonctionnalité |
| `fix/` | correction de bug |
| `docs/` | documentation seule |
| `refactor/` | réorganisation sans changement de comportement |
| `test/` | tests seuls |
| `chore/` | outillage, dépendances, CI |

## 3. Commits

Format **Conventional Commits** : `type(portée): description à l'impératif`.

```
feat(workshops): afficher les cartes empilées
fix(api): renvoyer 404 pour un workshop brouillon
docs(contrat): décrire POST /tp/{id}/attempts
```

Portées courantes : `workshops`, `quiz`, `qa`, `tp-sql`, `leaderboard`, `profile`, `auth`,
`theme`, `api`, `ui`, `ci`, `docs`.
Un changement cassant ajoute `!` (`feat(api)!: …`) et une section `BREAKING CHANGE:`.

## 4. Avant d'ouvrir la PR

```bash
make lint && make test
cd frontend && npm run build
```

Vérifie aussi :
- le rendu en **mobile et desktop**, dans **un thème clair et un thème sombre** ;
- l'OpenAPI si une route change ;
- le `CHANGELOG.md` (section « Non publié ») si le comportement visible change.

## 5. Pull request

- Titre au format Conventional Commits. Description via le modèle de PR.
- Une PR = une intention. Vise moins de 400 lignes modifiées.
- Captures d'écran obligatoires pour tout changement d'interface.
- Au moins **une relecture approuvée** et la **CI verte** avant fusion.
- Fusion en **squash merge** ; la branche est supprimée ensuite.

## 6. Relecture

Le relecteur vérifie, dans l'ordre :
1. le respect de la spec et des critères d'acceptation ;
2. la sécurité (autorisation, validation, données exposées) ;
3. les tests (cas nominal, erreurs, limites) ;
4. la lisibilité et le respect des conventions.

Les commentaires bloquants sont préfixés `[bloquant]`, les suggestions `[suggestion]`,
les questions `[question]`.

## 7. Documentation

Toute décision structurante (choix de librairie, changement de modèle de données,
nouvelle façon de faire) fait l'objet d'un **ADR** dans `docs/adr/` à partir du modèle
[`docs/adr/0000-modele.md`](docs/adr/0000-modele.md).
