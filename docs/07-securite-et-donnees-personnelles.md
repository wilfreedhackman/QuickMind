# 07 · Sécurité et données personnelles

## 1. Données traitées

| Donnée | Pourquoi | Durée de conservation |
|---|---|---|
| Nom, e-mail, mot de passe (haché bcrypt/argon2) | Compte | Tant que le compte existe |
| Promo (cohorte), rôle | Classement, droits | Idem |
| Préférences (thème, objectif, rappel) | Confort | Idem |
| Progression, tentatives de quiz et de TP, SQL soumis | Apprentissage, classement | 2 ans après la fin de l'année scolaire |
| Journaux techniques (IP, user-agent) | Sécurité | 30 jours |

**Minimisation** : pas de date de naissance, pas d'adresse, pas de photo obligatoire,
pas de traceur publicitaire, pas d'outil d'analyse tiers sans décision explicite (ADR).

## 2. Droits des utilisateurs (RGPD)

- **Accès / portabilité** : export JSON de ses données depuis le profil (`GET /me/export`, lot 3).
- **Rectification** : modification du profil.
- **Effacement** : suppression du compte (`DELETE /me`) → suppression des données
  personnelles, tentatives anonymisées (conservées pour les statistiques de la promo).
- Le classement n'affiche que le prénom et l'initiale du nom.
- Mention d'information et contact du responsable dans le pied de page (lot 3).

## 3. Modèle de menaces (résumé)

| Menace | Mesure |
|---|---|
| Vol de session / XSS | Cookies `HttpOnly`, `Secure` en prod, `SameSite=Lax`. React échappe par défaut ; `dangerouslySetInnerHTML` interdit sauf rendu Markdown passé par un assainisseur (DOMPurify). En-têtes CSP en prod. |
| CSRF | Sanctum SPA : cookie `XSRF-TOKEN` + en-tête `X-XSRF-TOKEN` (géré par axios). Domaines « stateful » limités par `SANCTUM_STATEFUL_DOMAINS`. |
| Brute force sur la connexion | `throttle:login` : 5 essais/minute par e-mail + IP. |
| Injection SQL (application) | Eloquent / requêtes préparées uniquement. Pas de `DB::raw` avec une entrée utilisateur. |
| Abus du bac à sable SQL | Voir [06-moteur-tp-sql.md](06-moteur-tp-sql.md) : base séparée, rôle lecture seule, timeout, limite de lignes, débit. |
| Triche (quiz, TP) | Bonnes réponses et solutions jamais envoyées au client ; correction côté serveur ; points attribués une fois. |
| Élévation de privilèges | Policies Laravel sur chaque ressource ; rôle vérifié côté serveur, jamais déduit du client. |
| Fuite de secrets | `.env` jamais commité (`.gitignore`), secrets en variables d'environnement en CI/prod, rotation en cas de fuite. |
| Dépendances vulnérables | Dependabot + `npm audit` / `composer audit` en CI. |
| Énumération des comptes | Message identique « Identifiants incorrects » ; réinitialisation de mot de passe qui répond toujours « e-mail envoyé si le compte existe ». |

## 4. Règles pour les développeurs

1. Aucune donnée personnelle réelle dans le dépôt, les seeders, les tests ou les
   captures. Utiliser les factories (Faker `fr_FR`).
2. Ne jamais journaliser : mots de passe, jetons, cookies, contenu complet des requêtes
   d'authentification.
3. Toute nouvelle donnée personnelle collectée → mise à jour de ce document + ADR.
4. Toute route qui écrit → FormRequest (validation) + Policy (autorisation) + test
   d'un accès refusé.
5. Les messages d'erreur renvoyés au client ne contiennent ni trace, ni requête SQL
   applicative, ni chemin de fichier (`APP_DEBUG=false` hors local).

## 5. Configuration de production (à vérifier à chaque mise en ligne)

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` unique.
- HTTPS partout, HSTS.
- `SESSION_SECURE_COOKIE=true`, `SESSION_DOMAIN` et `SANCTUM_STATEFUL_DOMAINS` au domaine réel.
- `FRONTEND_URL` exact pour CORS (pas de `*`).
- Mot de passe distinct pour `sandbox_reader`, réseau base de données non exposé.
- Sauvegardes quotidiennes de la base applicative, chiffrées, testées une fois par trimestre.

## 6. Signaler une faille

Voir [`SECURITY.md`](../SECURITY.md).
