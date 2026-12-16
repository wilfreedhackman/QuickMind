---
type: tp-sql
titre: Bibliothèque municipale
description: Livres, adhérents et emprunts : filtres, jointures et comptages.
difficulte: 2
duree: 40
---

# Schéma

```sql
CREATE TABLE auteurs (
  id INTEGER PRIMARY KEY,
  nom TEXT NOT NULL,
  pays TEXT NOT NULL
);

CREATE TABLE livres (
  id INTEGER PRIMARY KEY,
  titre TEXT NOT NULL,
  annee INTEGER NOT NULL,
  auteur_id INTEGER NOT NULL REFERENCES auteurs(id)
);

CREATE TABLE emprunts (
  id INTEGER PRIMARY KEY,
  livre_id INTEGER NOT NULL REFERENCES livres(id),
  adherent TEXT NOT NULL,
  date_emprunt DATE NOT NULL,
  rendu BOOLEAN NOT NULL DEFAULT false
);
```

# Données

```sql
INSERT INTO auteurs (id, nom, pays) VALUES
  (1, 'Victor Hugo', 'France'),
  (2, 'Chinua Achebe', 'Nigeria'),
  (3, 'Jane Austen', 'Royaume-Uni');

INSERT INTO livres (id, titre, annee, auteur_id) VALUES
  (1, 'Les Misérables', 1862, 1),
  (2, 'Notre-Dame de Paris', 1831, 1),
  (3, 'Le monde s''effondre', 1958, 2),
  (4, 'Orgueil et Préjugés', 1813, 3),
  (5, 'Emma', 1815, 3);

INSERT INTO emprunts (id, livre_id, adherent, date_emprunt, rendu) VALUES
  (1, 1, 'Léa', '2026-09-02', true),
  (2, 3, 'Sami', '2026-09-10', false),
  (3, 4, 'Léa', '2026-10-01', false),
  (4, 1, 'Noé', '2026-10-05', true),
  (5, 5, 'Sami', '2026-11-12', false);
```

# Exercice : Livres anciens
Points : 10
Affiche le titre et l'année des livres publiés **avant 1850** (colonnes `titre`, `annee`).
Indice : Filtre avec WHERE sur la colonne annee.
Solution :
```sql
SELECT titre, annee FROM livres WHERE annee < 1850
```

# Exercice : Livres et auteurs
Points : 10
Affiche le titre de chaque livre et le nom de son auteur (colonnes `titre`, `nom`).
Indice : La colonne livres.auteur_id renvoie vers auteurs.id.
Indice : JOIN auteurs a ON a.id = l.auteur_id
Solution :
```sql
SELECT l.titre, a.nom FROM livres l JOIN auteurs a ON a.id = l.auteur_id
```

# Exercice : Emprunts en cours
Points : 15
Ordre : imposé
Pour chaque adhérent qui a encore un livre à rendre, affiche son nom et le nombre de livres
non rendus (colonnes `adherent`, `nb`), triés par nombre décroissant puis par nom.
Indice : Garde seulement les emprunts où rendu vaut false.
Indice : GROUP BY adherent, puis ORDER BY nb DESC, adherent.
Solution :
```sql
SELECT adherent, COUNT(*) AS nb
FROM emprunts
WHERE NOT rendu
GROUP BY adherent
ORDER BY nb DESC, adherent
```
