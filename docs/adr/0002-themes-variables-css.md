# ADR-0002 · Thèmes par variables CSS et attribut `data-theme`

- **Statut** : accepté
- **Date** : 2026-12-16

## Contexte

La plateforme propose 5 thèmes (nuit, lin, ocean, aurore, menthe) et doit pouvoir en
ajouter sans retoucher les composants. Le changement doit être instantané, sans
rechargement ni flash au démarrage.

## Décision

- Chaque thème redéfinit les mêmes **8 jetons** CSS (`--rc-bg`, `--rc-surface`…)
  sous un sélecteur `[data-theme='…']`.
- Tailwind 4 mappe ces jetons vers des utilitaires (`bg-surface`, `text-muted`…) via
  `@theme inline`.
- Le thème actif est posé sur `<html data-theme>` par `ThemeProvider`, mémorisé en
  `localStorage` puis synchronisé avec le profil.

## Options étudiées

| Option | Avantages | Inconvénients |
|---|---|---|
| Variables CSS + `data-theme` | Instantané, zéro JS au rendu, extensible | Discipline : interdiction des couleurs en dur |
| Mode `dark:` de Tailwind | Natif | Seulement 2 thèmes |
| Thème en contexte JS (CSS-in-JS) | Typé | Coût à l'exécution, re-rendus |

## Conséquences

- Règle de lint/revue : aucune couleur de palette en dur dans les composants.
- Chaque nouveau thème doit passer la vérification de contraste AA.
