---
titre: Docker et conteneurs
description: Images, conteneurs, volumes et Compose : lance ton premier service sans rien installer d'autre.
categorie: reseaux
couleur: orange
illustration: cube
---

# Leçon : Images et conteneurs
Type : cours
Durée : 15 min

## Une image, des conteneurs

Une **image** est un modèle en lecture seule ; un **conteneur** en est une instance qui tourne.

```bash
# Lance nginx et publie le port 80 du conteneur sur le port 8080
docker run --rm -p 8080:80 nginx
```

- `docker ps` liste les conteneurs actifs ;
- `docker images` liste les images présentes.

# Leçon : Volumes et persistance
Type : exercice
Durée : 20 min

## Pourquoi un volume ?

Un conteneur supprimé perd tout ce qu'il a écrit. Un **volume** garde les données en dehors.

| Commande | Effet |
|---|---|
| `docker volume create data` | crée un volume |
| `docker run -v data:/var/lib/postgresql/data postgres` | le monte dans le conteneur |

> Exercice : lance PostgreSQL avec un volume, crée une table, supprime le conteneur, relance-le.

# Quiz

## Que fait `docker ps` ?
- [x] Liste les conteneurs en cours d'exécution
- [ ] Supprime les images inutilisées
- [ ] Construit une image à partir d'un Dockerfile
- [ ] Arrête le démon Docker
Explication : `docker ps` affiche les conteneurs actifs ; ajoute `-a` pour voir aussi ceux qui sont arrêtés.

## Quel fichier décrit plusieurs services à lancer ensemble ?
- [ ] Dockerfile
- [x] compose.yaml
- [ ] .dockerignore
Explication : Docker Compose lit `compose.yaml` (ou `docker-compose.yml`) pour démarrer plusieurs conteneurs reliés.

## Que devient un fichier écrit dans un conteneur sans volume, après `docker rm` ?
- [ ] Il est copié dans l'image
- [ ] Il est déplacé dans un volume anonyme nommé
- [x] Il est perdu
Explication : La couche inscriptible du conteneur disparaît avec lui ; seul un volume (ou un bind mount) conserve les données.

# Pas à pas

## Image ou conteneur ?
Question : Quelle est la différence entre une image et un conteneur ?
Indice : Pense à une classe et à ses objets.
Réponse : L'image est un **modèle figé** (système de fichiers + commande de démarrage). Le conteneur est une **instance** de cette image, avec sa propre couche inscriptible et son propre cycle de vie.

```bash
docker run -d --name web1 nginx
docker run -d --name web2 nginx
```

## Garder les données
Question : Comment conserver les données d'une base PostgreSQL entre deux redémarrages ?
Indice : Le conteneur peut disparaître, pas ce qu'il monte.
Réponse : On monte un **volume** sur le dossier de données de PostgreSQL ; supprimer le conteneur ne supprime pas le volume.

```bash
docker run -d -v pgdata:/var/lib/postgresql/data postgres:17
```
