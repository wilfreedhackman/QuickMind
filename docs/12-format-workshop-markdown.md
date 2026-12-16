# Format d'un workshop en Markdown

Chaque utilisateur crée ses cours et ses TP SQL en important **un fichier `.md`** (page « Créer un cours »,
`/creer`). En général, il le fait écrire par une IA : la page fournit un prompt par type de
workshop, qui décrit ce format. L'API lit le fichier, remplit la base (workshop, leçons, quiz,
cartes pas à pas) et l'interface l'affiche comme n'importe quel workshop.

- Parseur : `backend/app/Services/WorkshopMarkdown/WorkshopMarkdownParser.php` (tests :
  `tests/Unit/WorkshopMarkdown`).
- Exemple complet : [`backend/database/seeders/content/docker-conteneurs.md`](../backend/database/seeders/content/docker-conteneurs.md),
  aussi servi par le frontend (`/exemple-workshop.md`, bouton « Télécharger un exemple de fichier »).
- Prompts : `frontend/src/features/studio/api/prompts.ts`. **Toute évolution du format met à
  jour le parseur, les prompts, l'exemple et ce document ensemble.**

## Les 4 types

Les trois premiers créent un **workshop** ; le quatrième crée un **TP SQL** (voir plus bas).

| Type | Contenu demandé à l'IA | Sections |
|---|---|---|
| Cours complet | 3 à 6 leçons, un quiz de 8 à 12 questions, 5 à 8 cartes | `# Leçon : …`, `# Quiz`, `# Pas à pas` |
| Quiz seul | 15 à 20 questions de QCM | `# Quiz` |
| Fiches pas à pas | 10 à 15 cartes question → indice → réponse | `# Pas à pas` |
| TP SQL | 3 à 5 tables de données fictives, 6 à 10 exercices corrigés | `# Schéma`, `# Données`, `# Exercice : …` |

Le type n'est qu'un choix de prompt : un fichier peut combiner les sections librement, il en faut
**au moins une**. L'interface masque ce qui est vide (pas de bouton quiz sans question, etc.).

## Structure

~~~~markdown
---
titre: Docker et conteneurs
description: Images, conteneurs, volumes et Compose.
categorie: reseaux        # donnees, algo, reseaux, ia, securite
couleur: vert             # facultatif : bleu, rose, vert, orange, violet
illustration: planete     # facultatif : base-de-donnees, cube, planete, ampoule, bouclier
---

# Leçon : Images et conteneurs
Type : cours              # facultatif : cours, exercice, atelier, cas
Durée : 15 min            # facultatif : estimée d'après la longueur sinon

## Un sous-titre
Du Markdown libre : listes, **gras**, `code`, blocs de code…

# Quiz

## Quelle commande liste les conteneurs en cours ?
- [ ] docker images
- [x] docker ps
- [ ] docker build
Explication : `docker ps` liste les conteneurs ; `-a` ajoute ceux qui sont arrêtés.

# Pas à pas

## Volume
Question : Pourquoi utiliser un volume ?
Indice : Que devient le contenu d'un conteneur supprimé ?
Réponse : Le volume garde les données hors du conteneur…

```bash
docker run -v donnees:/var/lib/postgresql/data postgres
```
~~~~

## Règles

**En-tête** (entre deux lignes `---`, obligatoire) : `titre` et `description` sont requis ;
`categorie` vaut `donnees` si elle manque. Les clés et valeurs acceptent les accents ou non, et quelques
synonymes (`title`, `category`, `data`, `cloud`, `cybersecurite`, `blue`…). Sans couleur ni
illustration, celles de la catégorie s'appliquent. `duree` (minutes) est facultative : sinon,
somme des leçons et des questions.

**Leçons** : `# Leçon : <titre>`, puis le contenu en Markdown. Les titres `##` et plus restent
dans la leçon. Les lignes `Type :` et `Durée :` au tout début sont facultatives.

**Quiz** : chaque `## <question>` a de 2 à 6 propositions `- [ ]` / `- [x]` et **exactement une**
bonne réponse ; `Explication :` est facultative mais conseillée. Toutes les questions alimentent
le défi du jour de l'auteur.

**Pas à pas** : chaque `## <titre court>` contient `Question :`, `Indice :` et `Réponse :` ; la
réponse peut faire plusieurs lignes. Un bloc de code à la fin devient l'exemple de code de la carte.

**Tolérances** : fin de ligne Windows, BOM, fichier entouré d'un bloc ```` ```markdown ````
(réponse d'IA copiée telle quelle). Les `#` à l'intérieur d'un bloc de code ne sont pas des titres.

**Limites** : 500 Ko, 50 leçons, 100 questions, 100 cartes ; longueurs des champs identiques à
celles des formulaires de « Mes workshops ».

## Erreurs

L'aperçu (`POST /me/workshops/import/preview`) et l'import répondent 422 avec
`errors.markdown` : jusqu'à 20 messages en français, préfixés par la ligne quand elle est connue,
par exemple `Ligne 9 : « Que vaut len([1, 2, 3]) ? » doit avoir exactement une bonne réponse
« - [x] », elle en a 2.` Rien n'est enregistré tant que le fichier n'est pas valide.

## Après l'import

Le cours appartient à son auteur, est **publié** (visible tout de suite dans ses Workshops) et
**privé**. L'auteur peut tout corriger dans « Mes workshops » (`/mes-workshops/{id}`), le
dépublier, ou cocher « Partager dans l'espace public ».

## TP SQL

Un fichier dont l'en-tête contient `type: tp-sql` crée un **TP SQL** (page « Créer un cours »,
format « TP SQL », ou bouton « Créer un TP » de la liste des TP). Parseur :
`TpMarkdownParser.php` ; exemple : [`backend/database/seeders/content/tp-bibliotheque.md`](../backend/database/seeders/content/tp-bibliotheque.md)
(servi aussi en `/exemple-tp.md`).

~~~~markdown
---
type: tp-sql
titre: Bibliothèque municipale
description: Livres, adhérents et emprunts.
difficulte: 2             # 1, 2, 3 ou facile, moyen, difficile
duree: 40                 # facultatif : 8 min par exercice sinon
---

# Schéma
```sql
CREATE TABLE livres (
  id INTEGER PRIMARY KEY,
  titre TEXT NOT NULL,
  annee INTEGER NOT NULL
);
```

# Données
```sql
INSERT INTO livres VALUES (1, 'Les Misérables', 1862), (2, 'Emma', 1815);
```

# Exercice : Livres anciens
Points : 10               # facultatif, 1 à 100 (10 par défaut)
Ordre : libre             # facultatif : libre, imposé (ORDER BY), alias libres
Affiche le titre des livres publiés avant 1850 (colonne titre).
Indice : Filtre avec WHERE.
Indice : WHERE annee < 1850
Solution :
```sql
SELECT titre FROM livres WHERE annee < 1850
```
~~~~

**Schéma** (obligatoire) et **Données** (facultatives) : un bloc ````sql```. Seules les
instructions `CREATE TABLE`, `CREATE INDEX`, `CREATE TYPE`, `ALTER TABLE` et `INSERT INTO` sont
acceptées, sans nom de schéma (`public.t` refusé), sans fonction système (`pg_…`, `dblink`…),
300 000 caractères au plus par partie.

**Exercices** (1 à 30) : un énoncé (2 000 caractères), 0 à 5 indices (`Indice :`, un par ligne),
une **solution** obligatoire : une seule requête `SELECT` / `WITH`, jamais envoyée au navigateur.
`Ordre` choisit la correction : `libre` (mêmes lignes, ordre indifférent), `imposé` (même ordre),
`alias libres` (noms de colonnes ignorés).

**Vérification réelle** : l'aperçu et l'import exécutent le schéma et les données dans le bac à
sable PostgreSQL (rôle propre au TP, 5 s au plus, voir [06 §6](06-moteur-tp-sql.md)), puis chaque
solution : elle doit réussir **et** renvoyer au moins une ligne. Une erreur PostgreSQL est renvoyée
avec la ligne du fichier, ex. `Ligne 27 : la solution de « Produits chers » échoue : relation
"produit" does not exist`. Le TP créé est publié, privé, listé dans « TP SQL » et « Mes workshops »
(partage, suppression). Pour le corriger : le supprimer et réimporter le fichier corrigé.
L'auteur ne gagne pas de points sur son propre TP ; les autres, oui.
