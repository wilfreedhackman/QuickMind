# Politique de sécurité

## Signaler une vulnérabilité

N'ouvre **pas** d'issue publique. Écris aux mainteneurs du dépôt par message privé
(GitHub : onglet *Security* > *Report a vulnerability* si activé), en indiquant :

- la description et l'impact ;
- les étapes pour reproduire ;
- la version ou le commit concerné.

Nous accusons réception sous 72 h et publions un correctif dès que possible.

## Règles pour les contributeurs

- Aucun secret (clé, mot de passe, jeton) dans le code, les tests, les issues ou les captures.
- Les requêtes SQL des étudiants ne s'exécutent **jamais** sur la base principale :
  uniquement dans le bac à sable (voir `docs/06-moteur-tp-sql.md`).
- Toute route d'API qui modifie des données exige l'authentification et une Policy.
- Les dépendances sont surveillées par Dependabot ; une alerte critique est traitée
  avant toute nouvelle fonctionnalité.

Détails : [`docs/07-securite-et-donnees-personnelles.md`](docs/07-securite-et-donnees-personnelles.md).
