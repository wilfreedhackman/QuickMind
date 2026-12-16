# ADR-0005 · Cours créés par les utilisateurs, import Markdown et espace public

- **Statut** : accepté
- **Date** : 2026-12-17

## Contexte

La v1 prévoyait des rôles `teacher` / `admin` qui publient le contenu pour une promo
(US-ADM). L'équipe produit a recadré le besoin : la plateforme sert à des **particuliers**
qui révisent. Chacun crée ses propres cours ; la façon la plus rapide est de faire générer un
fichier Markdown par une IA, puis de l'importer.

## Décision

- Plus de back-office réservé à un rôle : tout utilisateur connecté a « Créer un cours » et
  « Mes workshops ». `workshops.owner_id` (nullable) désigne l'auteur ; `null` = exemple de la
  plateforme, visible de tous.
- Un cours est **privé** par défaut. `workshops.is_public` le partage dans l'**espace public**
  (`GET /workshops?space=public`), révisable par tout utilisateur connecté ; seul l'auteur le modifie.
- Import d'un fichier `.md` au format de [`docs/12`](../12-format-workshop-markdown.md),
  avec un aperçu qui liste les erreurs par ligne avant d'enregistrer. Le cours importé est publié.
- Droits : `WorkshopPolicy` (propriétaire seulement) ; un cours qui n'est pas à soi répond 404
  pour ne pas révéler son existence.
- Le défi du jour tire les questions des exemples et des cours de l'utilisateur.
- Les **TP SQL** suivent le même modèle (`tps.owner_id`, `tps.is_public`, import d'un `.md`
  `type: tp-sql`). Le SQL de l'auteur s'exécute avec un rôle PostgreSQL propre à chaque TP, sans
  privilège (docs/06 §6.2) ; l'auteur ne gagne pas de points sur ses propres TP.

## Options étudiées

| Option | Avantages | Inconvénients |
|---|---|---|
| Import Markdown + formulaires d'édition | Création en quelques minutes avec une IA ; fichier lisible et versionnable | Format à documenter et à garder aligné avec les prompts |
| Formulaires seuls (back-office enseignant) | Pas de format à apprendre | Long à remplir ; ne correspond pas à l'usage visé |
| Appel direct d'une IA par l'API | Aucun copier-coller | Coût, clé d'API et modération à gérer côté serveur |

## Conséquences

- Le rôle `users.role` reste en base (`student` par défaut) mais ne donne plus de droits sur les
  workshops ; `admin` reste possible pour une future modération de l'espace public.
- US-ADM-01/02 sont remplacées par US-CRE-01 à 05 (US-CRE-05 : TP SQL importés) ; US-ADM-04
  (suivi de promo) sort du périmètre.
- Le compte `SANDBOX_ADMIN_*` doit avoir `CREATEROLE` en production.
- Les contenus partagés ne sont pas modérés : à prévoir avant une ouverture large (signalement).
