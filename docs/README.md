# Documentation de Revision Cours

Lis les documents dans l'ordre la première fois. Ensuite, sers-t'en comme référence.

| # | Document | À lire quand… |
|---|---|---|
| 00 | [Vision produit](00-vision-produit.md) | Tu découvres le projet |
| 01 | [Spécifications fonctionnelles](01-specifications-fonctionnelles.md) | Tu commences une user story |
| 02 | [Architecture](02-architecture.md) | Tu ajoutes un module ou un flux |
| 03 | [Modèle de données](03-modele-de-donnees.md) | Tu écris une migration |
| 04 | [Contrat d'API](04-contrat-api.md) · [OpenAPI](api/openapi.yaml) | Tu touches à l'API |
| 05 | [Design system](05-design-system.md) | Tu touches à l'interface |
| 06 | [Moteur des TP SQL](06-moteur-tp-sql.md) | Tu travailles sur les TP |
| 07 | [Sécurité et données personnelles](07-securite-et-donnees-personnelles.md) | Toujours, avant une PR |
| 08 | [Qualité et tests](08-qualite-et-tests.md) | Tu écris des tests, tu relis une PR |
| 09 | [Conventions de code](09-conventions-de-code.md) | Tu écris du code |
| 10 | [Git, CI et livraison](10-git-et-livraison.md) | Tu ouvres une PR, tu livres |
| 11 | [Roadmap](11-roadmap.md) | Tu choisis la prochaine tâche |
| 12 | [Format d'un workshop en Markdown](12-format-workshop-markdown.md) | Tu touches à l'import ou aux prompts |

## Décisions d'architecture (ADR)

| ADR | Sujet |
|---|---|
| [0001](adr/0001-stack-react-vite-laravel.md) | React (Vite) en SPA et Laravel en API |
| [0002](adr/0002-themes-variables-css.md) | Thèmes par variables CSS |
| [0003](adr/0003-bac-a-sable-sql-pglite.md) | TP SQL : PGlite + bac à sable serveur |
| [0004](adr/0004-auth-sanctum-spa.md) | Authentification Sanctum SPA |
| [0005](adr/0005-cours-crees-par-les-utilisateurs.md) | Cours créés par les utilisateurs, import Markdown, espace public |

Nouvelle décision structurante → copier [`adr/0000-modele.md`](adr/0000-modele.md),
numéroter, ouvrir une PR.

## Maquette

<https://claude.ai/artifact/CQC8LhRFJ9qjEtQec155Vt> (pages Mobile et Desktop).

## Mettre à jour la documentation

La documentation vit avec le code : une PR qui change un comportement documenté met
à jour le document concerné dans la même PR.
