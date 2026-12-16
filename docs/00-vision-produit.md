# 00. Vision produit

## Problème

Les étudiants révisent avec des supports éparpillés (PDF de cours, énoncés de TP,
annales) et sans retour immédiat sur leur niveau. Les TP SQL en particulier
demandent d'installer une base de données, ce qui freine la pratique régulière.

## Proposition

**Revision Cours** regroupe la révision dans une seule application :

1. des **workshops** : parcours thématiques découpés en leçons courtes ;
2. des **quiz** chronométrés pour se tester ;
3. des **questions-réponses pas à pas** : on réfléchit, on révèle la réponse, on s'auto-évalue ;
4. des **TP SQL** exécutables **directement dans le navigateur**, avec correction automatique ;
5. une **gamification** légère : points, série de jours, classement de promo, badges ;
6. une interface agréable et **personnalisable** (5 thèmes), sur mobile et ordinateur.

## Utilisateurs

| Persona | Besoin principal | Rôle applicatif |
|---|---|---|
| **Particulier qui révise** (cible principale) | Créer ses cours en quelques minutes (fichier Markdown généré par une IA), réviser vite, pratiquer le SQL, voir sa progression | `student` |
| **Auteur qui partage** | Mettre un de ses cours dans l'espace public pour que d'autres le révisent | `student` |
| **Administrateur** | Gérer les comptes et, plus tard, modérer l'espace public | `admin` |

Il n'y a **pas de rôle enseignant** : chacun crée et gère ses propres cours (ADR-0005).

## Objectifs mesurables (v1)

| Objectif | Indicateur | Cible |
|---|---|---|
| Pratique régulière | Utilisateurs actifs 3 jours / 7 | 40 % des inscrits |
| TP SQL accessibles | Temps entre l'ouverture d'un TP et la 1re exécution | < 30 s |
| Qualité perçue | Score Lighthouse performance et accessibilité (mobile) | ≥ 90 |
| Fiabilité | Taux d'erreurs 5xx de l'API | < 0,5 % |

## Périmètre

### Inclus en v1 (MVP)
- Inscription, connexion, profil, choix du thème.
- Catalogue de workshops, détail, leçons (contenu Markdown), progression.
- Quiz QCM avec correction et score.
- Questions-réponses pas à pas avec auto-évaluation.
- TP SQL : liste, exercice avec éditeur, exécution locale (PGlite), validation serveur.
- Classement hebdomadaire / mensuel / global de la promo.
- Création de cours par import d'un fichier Markdown (3 prompts fournis : cours complet, quiz
  seul, fiches pas à pas), correction dans « Mes workshops », partage dans l'espace public.

### Hors périmètre v1
- Application mobile native (le site est responsive et installable en PWA plus tard).
- Visio, chat, forum.
- Paiement.
- TP MongoDB exécutables (prévu en v2, voir roadmap).

## Principes

- **Mobile d'abord**, desktop soigné.
- **Feedback immédiat** : chaque action d'apprentissage renvoie un résultat en moins d'une seconde.
- **Accessible** : WCAG 2.2 niveau AA.
- **Sobriété des données** : on ne collecte que ce qui sert l'apprentissage.
