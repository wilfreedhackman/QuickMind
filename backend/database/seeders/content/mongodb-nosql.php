<?php

/* Contenu de démonstration : workshop « MongoDB & NoSQL ». */
return [
    'lessons' => [
        ['Documents et collections', 'cours', 14, <<<'MD'
## Le modèle document

MongoDB stocke des **documents** JSON (en réalité du BSON) regroupés dans des **collections**.
Contrairement à une table SQL, deux documents d'une même collection peuvent avoir des champs différents.

```json
{
  "_id": "65a1…",
  "nom": "Awa Diallo",
  "promo": "P2026",
  "competences": ["SQL", "Python"]
}
```

- Une base contient des collections.
- Une collection contient des documents.
- Chaque document a un identifiant unique `_id`.

> À retenir : on modélise selon **la façon dont l'application lit les données**.
MD],
        ['Requêtes find et projections', 'exercice', 18, <<<'MD'
## Lire des documents

`find(filtre, projection)` renvoie les documents qui correspondent au filtre.

```js
db.etudiants.find({ promo: "P2026" }, { nom: 1, _id: 0 })
```

Les **opérateurs** commencent par `$` :

- `$gt`, `$gte`, `$lt`, `$lte` pour comparer ;
- `$in` pour une liste de valeurs ;
- `$and`, `$or` pour combiner.

```js
db.etudiants.find({ annee: { $gte: 2003 }, ville: { $in: ["Rabat", "Lyon"] } })
```
MD],
        ['Index et performances', 'cours', 22, <<<'MD'
## Pourquoi indexer ?

Sans index, MongoDB lit **toute** la collection (*COLLSCAN*). Un index permet de trouver
les documents directement (*IXSCAN*).

```js
db.etudiants.createIndex({ promo: 1, nom: 1 })
db.etudiants.find({ promo: "P2026" }).explain("executionStats")
```

- Un index composé sert aussi les requêtes sur son **préfixe** (`promo` seul).
- Chaque index ralentit un peu les écritures : n'indexe que ce qui est lu souvent.
MD],
        ['Pipeline d’agrégation', 'atelier', 25, <<<'MD'
## Les étapes du pipeline

Un pipeline enchaîne des **étapes** ; chacune reçoit les documents de la précédente.

```js
db.inscriptions.aggregate([
  { $match: { semestre: "S3" } },
  { $group: { _id: "$cours", moyenne: { $avg: "$note" } } },
  { $sort: { moyenne: -1 } }
])
```

| Étape | Rôle |
|---|---|
| `$match` | filtrer |
| `$group` | regrouper et calculer |
| `$project` | choisir / renommer des champs |
| `$unwind` | « déplier » un tableau |

Place `$match` **le plus tôt possible** pour profiter des index.
MD],
        ['Modélisation : imbriquer ou référencer', 'cas', 20, <<<'MD'
## Imbriquer ou référencer ?

**Imbriquer** (sous-document) quand les données sont lues ensemble et restent petites :

```json
{ "nom": "Awa", "adresse": { "ville": "Casablanca", "cp": "20000" } }
```

**Référencer** (`_id` d'un autre document) quand la relation est « plusieurs à plusieurs »
ou que la liste peut grossir sans limite.

### Cas pratique

Un blog : les commentaires d'un article. Peu nombreux et toujours affichés avec l'article ?
On imbrique. Des milliers de commentaires paginés ? On référence.
MD],
    ],
    'quiz' => [
        ['Quel étage d’un pipeline d’agrégation filtre les documents ?', ['$group', '$match', '$project', '$unwind'], 1, '$match garde uniquement les documents qui correspondent au filtre, comme WHERE en SQL.'],
        ['Quel champ identifie chaque document de façon unique ?', ['id', 'key', '_id', 'uuid'], 2, 'MongoDB crée automatiquement un champ _id unique dans chaque document.'],
        ['Que signifie COLLSCAN dans un plan d’exécution ?', ['Un parcours de l’index', 'Un parcours de toute la collection', 'Une collection supprimée', 'Un tri en mémoire'], 1, 'COLLSCAN indique que MongoDB lit tous les documents : il manque probablement un index.'],
        ['Quel opérateur teste l’appartenance à une liste de valeurs ?', ['$all', '$or', '$in', '$exists'], 2, '$in correspond si la valeur du champ est l’une des valeurs de la liste.'],
        ['Quand faut-il plutôt référencer que imbriquer ?', ['Quand les données sont toujours lues ensemble', 'Quand la liste peut grossir sans limite', 'Pour un objet adresse', 'Jamais'], 1, 'Une liste non bornée ferait grossir le document au-delà de la limite de 16 Mo : on référence.'],
        ['Quelle étape « déplie » un tableau en plusieurs documents ?', ['$unwind', '$split', '$flat', '$expand'], 0, '$unwind produit un document par élément du tableau.'],
    ],
    'qa' => [
        ['Document vs ligne', 'Quelle différence entre un document MongoDB et une ligne SQL ?', 'Pense à la structure imposée par une table.', 'Un document est **auto-décrit** et peut contenir des sous-documents et des tableaux. Deux documents d’une même collection n’ont pas forcément les mêmes champs, alors qu’une ligne respecte le schéma de sa table.', "{ nom: 'Awa', competences: ['SQL', 'Python'] }", 'js'],
        ['Projection', 'Comment n’afficher que le nom des étudiants, sans _id ?', 'Le deuxième argument de find().', 'On passe une **projection** : 1 pour inclure un champ, 0 pour l’exclure. `_id` est inclus par défaut, il faut l’exclure explicitement.', 'db.etudiants.find({}, { nom: 1, _id: 0 })', 'js'],
        ['Index composé', 'Un index { promo: 1, nom: 1 } sert-il une requête sur nom seul ?', 'Un index composé se lit de gauche à droite.', 'Non. Un index composé sert les requêtes sur un **préfixe** de ses champs : promo, ou promo + nom. Une requête sur nom seul ne peut pas l’utiliser efficacement.', 'db.etudiants.createIndex({ promo: 1, nom: 1 })', 'js'],
        ['Ordre des étapes', 'Pourquoi placer $match au début du pipeline ?', 'Combien de documents traversent les étapes suivantes ?', 'Un **$match** en tête réduit le nombre de documents traités par les étapes suivantes et peut utiliser un index. Placé après un $group, il ne profite d’aucun index.', "[{ \$match: { semestre: 'S3' } }, { \$group: { _id: '\$cours', n: { \$sum: 1 } } }]", 'js'],
        ['Limite de taille', 'Quelle est la taille maximale d’un document ?', 'C’est une limite fixe du format BSON.', 'Un document ne peut pas dépasser **16 Mo**. C’est une raison de plus pour référencer les listes qui grossissent sans limite.', null, null],
    ],
];
