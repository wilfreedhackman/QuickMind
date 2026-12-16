# 05 · Design system

> **Maquette de référence** : <https://claude.ai/artifact/CQC8LhRFJ9qjEtQec155Vt>
> (deux pages : *Mobile* et *Desktop*). En cas de doute, la maquette fait foi pour
> l'apparence, et ce document fait foi pour les jetons et les règles.

## 1. Principes

1. **Cartes vivantes, interface sobre.** La couleur vient des dégradés des cartes et
   des illustrations en verre. Le reste de l'interface (fonds, textes, bordures) reste
   neutre et suit le thème.
2. **Multithème par jetons.** Un composant ne connaît pas les couleurs. Il utilise des
   jetons (`bg`, `surface`, `fg`…) que chaque thème redéfinit.
3. **Mobile d'abord, desktop riche.** La mise en page mobile est la base. Le desktop
   ajoute une barre latérale et des colonnes, sans changer les composants.
4. **Lisible avant tout.** Contraste AA minimum (4,5:1 pour le texte courant) dans
   **chaque** thème.

## 2. Thèmes

Les thèmes sont appliqués par l'attribut `data-theme` sur `<html>`. Le choix est
mémorisé dans `localStorage` (`rc-theme`) puis synchronisé avec le profil
(`PATCH /me`, champ `theme`).

| Jeton CSS | Utilitaire Tailwind | Rôle | nuit | lin | ocean | aurore | menthe |
|---|---|---|---|---|---|---|---|
| `--rc-bg` | `bg-bg` | Fond de page | `#111113` | `#F3EFE7` | `#0A1428` | `#190F27` | `#E7F3EC` |
| `--rc-surface` | `bg-surface` | Cartes neutres, panneaux | `#1C1C1F` | `#FFFFFF` | `#132240` | `#251839` | `#FFFFFF` |
| `--rc-surface-2` | `bg-surface-2` | Champs, puces, état désactivé | `#2A2A2F` | `#E6DFD2` | `#1D3058` | `#33234D` | `#CFE5D8` |
| `--rc-text` | `text-fg` | Texte principal | `#FFFFFF` | `#141414` | `#EEF3FF` | `#F7F0FF` | `#0E1F17` |
| `--rc-muted` | `text-muted` | Texte secondaire | `#A6A6B0` | `#5E5850` | `#A3B3D1` | `#BCA9D6` | `#4C6357` |
| `--rc-nav-bg` | `bg-nav` | Pilule de navigation | `#FFFFFF` | `#141414` | `#EEF3FF` | `#F7F0FF` | `#0E1F17` |
| `--rc-nav-active` | `bg-nav-active` | Onglet actif | `#111113` | `#FFFFFF` | `#0A1428` | `#190F27` | `#FFFFFF` |
| `--rc-line` | `border-line` | Bordures, séparateurs | blanc 8 % | noir 7 % | blanc 8 % | blanc 8 % | noir 7 % |

Couleurs sémantiques communes à tous les thèmes : `success` `#1F9D55`, `danger` `#C93434`.

Les valeurs vivent dans `frontend/src/styles/index.css` et la liste des thèmes dans
`frontend/src/shared/theme/themes.ts`. **Ajouter un thème** = ajouter un bloc
`[data-theme='…']` avec les 8 jetons, l'ajouter à `THEMES`, vérifier les contrastes,
ajouter l'identifiant à l'enum `ThemeId` de l'OpenAPI et à la validation backend.

## 3. Dégradés des cartes

Identiques dans tous les thèmes (le texte posé dessus est toujours `#141414`).

| Nom | Utilitaire | Dégradé (135°) | Usage par défaut |
|---|---|---|---|
| blue | `bg-grad-blue` | `#A7E3FF → #7FB2FF → #8C7BFF` | Données / SQL |
| pink | `bg-grad-pink` | `#FFB3D9 → #F07BD0 → #B36BFF` | Algorithmique |
| green | `bg-grad-green` | `#C4F7D4 → #5FE0A8 → #2BC4C4` | Réseaux |
| orange | `bg-grad-orange` | `#FFD39B → #FF9D7A → #FF6B8B` | IA |
| violet | `bg-grad-violet` | `#D9CCFF → #9C8CFF → #5A8BFF` | Sécurité |

Le dégradé d'un workshop est stocké en base (`workshops.gradient`) et renvoyé par l'API.

## 4. Typographie

| Usage | Police | Taille / graisse |
|---|---|---|
| Titre d'écran | Plus Jakarta Sans | 28–34 px, 800, interlettrage −0,02 em |
| Titre de carte | Plus Jakarta Sans | 22–26 px, 800 |
| Texte courant | Plus Jakarta Sans | 15–16 px, 500 |
| Libellés, badges | Plus Jakarta Sans | 12–13 px, 700 |
| Code SQL, résultats | JetBrains Mono | 13–14 px, 500 |

Les polices sont chargées depuis Google Fonts dans `index.html` (`display=swap`).

## 5. Espacements, rayons, ombres

- Grille de 4 px. Marges d'écran : 20 px en mobile, 32–40 px en desktop.
- Rayons : cartes de workshop 28 px, panneaux 20 px, boutons et puces 999 px (pilule),
  champs 14 px.
- Ombres : uniquement sur les cartes empilées et la pilule de navigation
  (`0 18px 40px -18px rgb(0 0 0 / .45)`).

## 6. Composants

| Composant | Fichier | Règles |
|---|---|---|
| **AppShell** | `shared/ui/AppShell.tsx` | Mobile : pilule flottante en bas (5 onglets). Desktop (≥ 1024 px) : barre latérale à gauche. |
| **WorkshopCard** | `features/workshops/components/WorkshopCard.tsx` | Carte en dégradé, légèrement inclinée (rotation alternée −3° / +2°), empilée avec chevauchement négatif. Badge « X leçons » en haut à gauche, illustration en verre en haut à droite, titre en bas. |
| **GlassIllustration** | à créer `shared/ui/GlassIllustration.tsx` | Objets 3D en verre : `db`, `cube`, `planet`, `bulb`, `shield`. SVG inline, reprendre ceux de la maquette. Décoratifs : `aria-hidden`. |
| **Badge / Chip** | à créer `shared/ui/` | Pilule `surface-2`, texte 12–13 px 700. Variante sur dégradé : fond blanc 70 %. |
| **Button** | à créer `shared/ui/Button.tsx` | Primaire : fond `fg`, texte `bg`. Secondaire : `surface-2`. Désactivé : `surface-2` + `muted`, jamais d'opacité seule. |
| **ProgressRing / Bar** | à créer | Piste `surface-2`, remplissage `fg` ou couleur du dégradé. |
| **QuizOption** | `features/quiz/` | Carte `surface`, bordure `line`. États : sélectionnée, correcte (`success`), fausse (`danger`). |
| **QaStep** | `features/qa/` | Fil d'étapes vertical numéroté, carte question → bouton « Voir la réponse » → réponse + exemple de code. |
| **SqlEditor** | `features/tp-sql/` | Éditeur monospace, numéros de ligne, raccourci Ctrl/Cmd+Entrée pour exécuter. |
| **ResultTable** | `features/tp-sql/` | Table monospace, en-têtes `muted`, défilement horizontal, compteur de lignes et durée. |

## 7. Écrans (voir la maquette)

| Écran | Mobile | Desktop |
|---|---|---|
| Accueil | Workshop en cours, série, stats, graphe temps passé | Grille 2 colonnes + panneau classement |
| Workshops | **Cartes empilées inclinées** (écran de référence) | Grille de cartes, filtres par catégorie |
| Détail workshop | Liste de leçons avec états | Leçons + panneau résumé |
| Quiz | Question, 4 options, minuteur | Question + panneau progression |
| Pas à pas (Q&R) | Fil d'étapes | Fil + panneau sommaire |
| TP SQL (liste) | Cartes TP avec statut et note | Tableau |
| TP SQL (exercice) | Onglets Énoncé / Schéma / Éditeur / Résultat | 3 colonnes : énoncé + schéma, éditeur, résultat |
| Classement | Podium + liste | Podium + tableau |
| Profil | Infos, sélecteur de thème | Idem en 2 colonnes |

## 8. Accessibilité

- Contraste AA dans chaque thème (vérifier avec l'outil de contraste du navigateur).
- Toute action est atteignable au clavier, focus visible (`outline` 2 px couleur `fg`).
- Les inclinaisons et animations respectent `prefers-reduced-motion` (rotation à 0,
  pas de transition).
- Les illustrations sont décoratives (`aria-hidden="true"`), le titre de carte est le
  nom accessible du lien.
- Les retours correct/faux du quiz et des TP ne reposent jamais sur la couleur seule
  (icône + texte).

## 9. Règles pour le code

- Interdit : couleurs hexadécimales en dur dans les composants, `style={{color:…}}`
  pour la palette, classes Tailwind de palette (`bg-zinc-900`, `text-white`…).
- Autorisé : utilitaires de jetons (`bg-surface`, `text-muted`…), `bg-grad-*`, et le
  texte `#141414` sur les dégradés via la classe `text-[#141414]` encapsulée dans
  `WorkshopCard`.
