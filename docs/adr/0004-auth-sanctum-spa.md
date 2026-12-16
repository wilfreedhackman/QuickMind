# ADR-0004 · Authentification par Sanctum en mode SPA (cookies)

- **Statut** : accepté
- **Date** : 2026-12-16

## Contexte

La SPA React appelle l'API Laravel. Stocker un jeton dans `localStorage` l'expose en
cas de faille XSS.

## Décision

- **Laravel Sanctum, mode SPA** : session par cookie `HttpOnly`, protection CSRF par
  le cookie `XSRF-TOKEN` et l'en-tête `X-XSRF-TOKEN`.
- Le client appelle `GET /sanctum/csrf-cookie` avant la connexion ; axios est configuré
  avec `withCredentials` et `withXSRFToken`.
- En local, Vite fait proxy de `/api` et `/sanctum` vers `:8000` (même origine).
- Les jetons API Sanctum restent disponibles pour une future application mobile.

## Options étudiées

| Option | Avantages | Inconvénients |
|---|---|---|
| Sanctum SPA (cookies) | Pas de jeton accessible en JS, natif Laravel | Même domaine parent requis, CORS précis |
| Jeton Bearer en localStorage | Simple, multi-domaines | Vol de jeton en cas de XSS |
| OAuth (Passport) | Standard complet | Surdimensionné pour ce besoin |

## Conséquences

- Configurer `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, `FRONTEND_URL` par environnement.
- Les tests e2e doivent passer par le vrai flux de connexion.
