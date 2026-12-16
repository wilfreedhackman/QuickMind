---
titre: Git et GitHub
description: Commits, branches et pull requests : versionne ton code sans peur de tout casser.
categorie: algo
couleur: rose
illustration: cube
---

# Leçon : Enregistrer une version
Type : cours
Durée : 10 min

## Le trio add, commit, log

1. `git add fichier` place une modification dans l'**index** ;
2. `git commit -m "message"` enregistre l'index comme une nouvelle version ;
3. `git log --oneline` affiche l'historique.

```bash
git add README.md
git commit -m "docs: présenter le projet"
```

# Leçon : Travailler en branches
Type : atelier
Durée : 15 min

## Une branche par idée

Une branche est un pointeur mobile vers un commit. Elle permet d'essayer sans toucher à `main`.

```bash
git switch -c feat/connexion
# … modifications, commits …
git switch main
git merge feat/connexion
```

# Quiz

## Que fait `git add` ?
- [ ] Envoie les commits sur GitHub
- [x] Prépare des modifications pour le prochain commit
- [ ] Crée une branche
Explication : `git add` met à jour l'index (zone de préparation) ; c'est `git commit` qui crée la version.

## Quelle commande crée une branche et s'y place ?
- [x] git switch -c ma-branche
- [ ] git branch --delete ma-branche
- [ ] git push ma-branche
Explication : `git switch -c` (ou l'ancien `git checkout -b`) crée la branche puis la sélectionne.

# Pas à pas

## Pull request
Question : À quoi sert une pull request ?
Indice : Avant de fusionner dans main, quelqu'un d'autre regarde.
Réponse : Une pull request propose de fusionner une branche ; elle sert à **relire** le code, à lancer les **tests** automatiques et à **discuter** avant la fusion.
