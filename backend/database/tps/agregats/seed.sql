INSERT INTO etudiants (id, nom, promo, ville, annee_naissance) VALUES
  (1, 'Awa Diallo', 'P2026', 'Casablanca', 2003),
  (2, 'Yanis Benali', 'P2026', 'Rabat', 2002),
  (3, 'Inès Moreau', 'P2026', 'Lyon', 2004),
  (4, 'Lucas Martin', 'P2026', 'Casablanca', 2003),
  (5, 'Sara Haddad', 'P2027', 'Marrakech', 2005),
  (6, 'Noah Petit', 'P2027', 'Lyon', 2004),
  (7, 'Lina Chraibi', 'P2027', 'Rabat', 2005),
  (8, 'Hugo Lefèvre', 'P2026', 'Paris', 2002),
  (9, 'Maya Ndiaye', 'P2027', 'Dakar', 2004),
  (10, 'Adam Rami', 'P2026', 'Casablanca', 2003);

INSERT INTO cours (id, intitule, semestre, credits) VALUES
  (1, 'Bases de données', 'S3', 6),
  (2, 'Réseaux', 'S3', 4),
  (3, 'Algorithmique', 'S3', 6),
  (4, 'Développement web', 'S4', 5),
  (5, 'Machine Learning', 'S4', 6),
  (6, 'Cybersécurité', 'S5', 4);

INSERT INTO inscriptions (etudiant_id, cours_id, note) VALUES
  (1, 1, 16.5), (1, 4, 14.0),
  (2, 2, 12.0), (2, 5, 15.5),
  (3, 1, 18.0), (3, 3, 13.5),
  (4, 3, 11.0), (4, 4, 9.5),
  (5, 5, 17.0),
  (6, 1, 8.5), (6, 2, 10.0), (6, 6, NULL),
  (8, 4, 13.0), (8, 6, 15.0),
  (9, 5, 12.5), (9, 1, 14.5),
  (10, 2, 16.0);
