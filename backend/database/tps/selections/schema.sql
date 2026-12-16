-- Jeu de données « université » (fictif). Exécuté dans PGlite et dans le bac à sable.
CREATE TABLE etudiants (
  id INTEGER PRIMARY KEY,
  nom TEXT NOT NULL,
  promo TEXT NOT NULL,
  ville TEXT NOT NULL,
  annee_naissance INTEGER NOT NULL
);

CREATE TABLE cours (
  id INTEGER PRIMARY KEY,
  intitule TEXT NOT NULL,
  semestre TEXT NOT NULL,
  credits INTEGER NOT NULL
);

CREATE TABLE inscriptions (
  etudiant_id INTEGER NOT NULL REFERENCES etudiants(id),
  cours_id INTEGER NOT NULL REFERENCES cours(id),
  note NUMERIC(4,1),
  PRIMARY KEY (etudiant_id, cours_id)
);
