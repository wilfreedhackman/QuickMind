# 01. Spécifications fonctionnelles

Chaque fonctionnalité est décrite par des **user stories** identifiées (`US-<module>-<n>`)
et des **critères d'acceptation** au format *Étant donné / Quand / Alors*.
Les identifiants sont repris dans les issues, les branches et les tests.

Maquette de référence : voir [`05-design-system.md`](05-design-system.md).

## Navigation et routes (frontend)

| Route | Écran | Accès |
|---|---|---|
| `/bienvenue` | Onboarding | public |
| `/connexion`, `/inscription` | Authentification | public |
| `/mot-de-passe-oublie`, `/reinitialisation?token=&email=` | Mot de passe oublié, nouveau mot de passe (lien de l'e-mail) | public |
| `/` | Accueil (aperçu) | connecté |
| `/workshops` | Liste des workshops | connecté |
| `/workshops/:slug` | Détail d'un workshop | connecté |
| `/workshops/:slug/lecons/:position` | Leçon | connecté |
| `/workshops/:slug/quiz` | Quiz | connecté |
| `/defi-du-jour` | Défi du jour (même écran que le quiz, questions de tous les workshops) | connecté |
| `/workshops/:slug/pas-a-pas` | Questions-réponses pas à pas | connecté |
| `/tp` | Liste des TP SQL | connecté |
| `/tp/:slug/exercices/:position` | Exercice de TP | connecté |
| `/classement` | Classement | connecté |
| `/profil` | Profil et thèmes | connecté |
| `/creer` | Créer un cours (prompt, dépôt du .md, aperçu, import) | connecté |
| `/mes-workshops`, `/mes-workshops/:id` | Mes cours : liste, correction, publication, partage | connecté |
| `/espace-public` | Cours partagés par les utilisateurs, avec recherche | connecté |

**Navigation principale** : 5 entrées (Accueil, Workshops, TP SQL, Classement, Profil).
Mobile : barre flottante en pilule, en bas. Desktop (≥ 768 px) : barre latérale gauche.
L'entrée active est mise en évidence ; les écrans enfants (détail, quiz…) activent
l'entrée de leur parent.

---

## AUTH : comptes

**US-AUTH-01** En tant que visiteur, je veux créer un compte avec nom, e-mail et mot de passe.
- Mot de passe ≥ 8 caractères ; e-mail unique ; message d'erreur sous le champ fautif.
- Après inscription, je suis connecté et redirigé vers l'accueil.

**US-AUTH-02** En tant qu'utilisateur, je veux me connecter et rester connecté.
- Session par cookie (Sanctum SPA). Option « rester connecté ».
- 5 échecs en 1 minute → blocage temporaire (429) avec message clair.

**US-AUTH-03** Mot de passe oublié par e-mail (lien valable 60 minutes).

**US-AUTH-04** Déconnexion depuis le profil.

## ONB : onboarding

**US-ONB-01** À la première visite, je vois l'écran de bienvenue (visuel en verre,
titre, bouton « Commencer », lien « J'ai déjà un compte »).
- Étant donné un visiteur non connecté, quand il ouvre l'application, alors il arrive sur `/bienvenue`.

## HOME : accueil

**US-HOME-01** Je vois ma progression du workshop en cours (carte en dégradé,
barre de progression, « x/y leçons ») et je peux reprendre en un clic.
**US-HOME-02** Je vois le **défi du jour** (quiz court) avec un bouton « Jouer ».
**US-HOME-03** Je vois mon **temps de révision** du mois (barres théorie / pratique
par jour) et les totaux.
**US-HOME-04** Je vois ma **série** (jours consécutifs d'activité) et le nombre de leçons terminées.
**US-HOME-05** (desktop) Je vois le top 4 du classement et mon prochain TP.

Règle : un jour compte dans la série si l'étudiant a terminé au moins une leçon,
un quiz, une série pas à pas ou un exercice de TP ce jour-là (fuseau de l'utilisateur).

## WS : workshops

**US-WS-01 Liste des workshops**, reproduisant l'écran « Courses » de l'inspiration :
- cartes **empilées** qui se chevauchent légèrement (≈ 14 px), **inclinées** en alternance
  (entre −2° et +2°), coins arrondis 30 px ;
- fond en **dégradé vif** propre au workshop ;
- **illustration en verre** qui dépasse du haut de la carte, à droite ;
- **badge pilule** « N leçons » en haut à gauche ;
- titre et description en bas à gauche, texte sombre ;
- au survol / focus, la carte se redresse et se soulève ;
- desktop : grille de 3 colonnes de cartes inclinées, filtres par catégorie.
- Critère : étant donné 5 workshops publiés, quand j'ouvre `/workshops`, alors je vois
  5 cartes dans l'ordre défini par l'auteur ; les brouillons n'apparaissent pas.

**US-WS-02 Détail** : en-tête en dégradé, durée, nombre de leçons, progression,
liste des leçons avec statut (terminée / en cours / verrouillée), boutons
« Lancer le quiz » et « Questions-réponses pas à pas », ressources téléchargeables.
- Une leçon est verrouillée tant que la précédente n'est pas terminée
  (sauf si l'auteur désactive le verrouillage).

**US-WS-03 Leçon** : contenu Markdown (titres, code coloré, images), bouton
« Marquer comme terminée » qui fait avancer la progression.

## QUIZ

**US-QUIZ-01** Je réponds à une série de QCM (4 propositions, une seule bonne réponse),
une question par écran, avec barre de progression et minuteur.
**US-QUIZ-02** Après ma réponse, je vois immédiatement si elle est juste (vert) ou fausse
(rouge, avec la bonne réponse en vert) et une phrase d'explication.
**US-QUIZ-03** À la fin, je vois mon score, ma précision, le temps et les points gagnés.
- La correction est faite **par le serveur** : le client n'a jamais la bonne réponse avant
  d'avoir répondu.
- Points : 3 par bonne réponse, bonus de 25 points pour le défi du jour terminé.

## QA : questions-réponses pas à pas

**US-QA-01** Je parcours une série de N questions (5 par défaut) avec un indicateur d'étapes.
**US-QA-02** Pour chaque question, je vois un **indice**, puis je clique « Voir la réponse »
qui révèle l'explication et un exemple de code.
**US-QA-03** Je m'auto-évalue : « J'ai compris » ou « À revoir ».
**US-QA-04** À la fin, un récapitulatif liste les notions comprises et à revoir ;
les notions « à revoir » sont reproposées le lendemain (répétition espacée simple).

## TP : TP SQL

**US-TP-01 Liste des TP** : TP en cours mis en avant, filtres (Tous / À faire / Terminés),
pour chaque TP : code, sujet, nombre d'exercices, durée, difficulté (1 à 3), statut
(Terminé avec note, En cours x/y, À faire, Verrouillé). Desktop : tableau.
**US-TP-02 Exercice** : consigne, schéma des tables (colonnes, PK, FK), éditeur SQL avec
coloration et numéros de ligne, boutons « Indice » et « Exécuter », tableau de résultat.
**US-TP-03 Exécution locale** : « Exécuter » lance la requête dans **PGlite** (navigateur)
sur le jeu de données du TP ; résultat en moins d'une seconde ; erreurs SQL affichées
lisiblement (ligne, message).
**US-TP-04 Validation** : « Valider » envoie la requête au serveur, qui l'exécute dans le
bac à sable et compare au résultat attendu ; message « Requête correcte · N lignes » ou
explication de l'écart (colonnes, nombre de lignes, ordre si demandé).
**US-TP-05** Les indices sont révélés un par un et chaque indice utilisé réduit les points
de l'exercice (−20 % par indice, minimum 40 %).
- Détails techniques : [`06-moteur-tp-sql.md`](06-moteur-tp-sql.md).

## LB : classement

**US-LB-01** Je vois le classement de ma promo par **semaine / mois / tout**, avec un podium
(top 3) et la liste des suivants ; ma ligne est mise en évidence.
**US-LB-02** (desktop) Je vois ma position, mes points de la semaine et l'écart avec le rang supérieur.
- Le classement est recalculé au plus toutes les 5 minutes (cache).

## PROF : profil et thèmes

**US-PROF-01** Je vois mon avatar (initiales par défaut), ma promo, mes statistiques
(leçons, série, points).
**US-PROF-02** Je choisis un **thème** parmi Nuit, Lin, Océan, Aurore, Menthe ; le changement
est **immédiat** sur tous les écrans, mémorisé localement et synchronisé sur mon compte.
- Étant donné un thème choisi sur mobile, quand je me connecte sur ordinateur,
  alors le même thème s'applique.
**US-PROF-03** Je règle un rappel quotidien, mon objectif de minutes par jour et la langue.

## CRE : créer ses cours et les partager

Chaque utilisateur crée ses propres cours ; il n'y a pas de rôle enseignant (ADR-0005).
Format du fichier : [12-format-workshop-markdown.md](12-format-workshop-markdown.md).

**US-CRE-01 Générer le fichier** : sur `/creer`, je choisis un type (cours complet, quiz seul,
fiches pas à pas), un sujet, un niveau et des consignes ; je copie le prompt pour l'IA de mon choix.
**US-CRE-02 Importer** : je dépose le `.md` (ou je colle son texte) ; un aperçu montre la carte et
ce qui va être créé, ou les erreurs avec leur numéro de ligne. « Créer le cours » l'enregistre.
**US-CRE-03 Gérer mes cours** : dans `/mes-workshops`, je corrige les infos, leçons, questions
et cartes, je les réordonne, je dépublie ou je supprime un cours.
**US-CRE-05 Créer un TP SQL** : je choisis le format « TP SQL », l'IA écrit le schéma, les
données et les exercices ; à l'import, le serveur exécute tout dans le bac à sable et vérifie
chaque solution. Mon TP apparaît dans « TP SQL » et « Mes workshops » (partage, suppression).
**US-CRE-04 Espace public** : je coche « Partager dans l'espace public » ; mon cours apparaît
dans `/espace-public` avec mon nom, et tout utilisateur connecté peut le réviser.

Critères d'acceptation (livrés) :
- Un cours importé appartient à son auteur, est **publié** et **privé** : il apparaît en tête de
  ses Workshops, jamais chez les autres tant qu'il n'est pas partagé.
- Les 5 workshops de la plateforme (sans auteur) restent visibles de tous, comme exemples.
- Un fichier invalide n'enregistre rien ; jusqu'à 20 erreurs en français, « Ligne N : … ».
- Une question a 2 à 6 propositions et **exactement une** bonne réponse ; la bonne réponse
  n'est renvoyée qu'à l'auteur.
- Seul l'auteur modifie ou supprime son cours ; le cours d'un autre répond 404 (même partagé).
- Publier exige au moins une leçon, une question ou une carte. L'écran du workshop masque ce
  qui est vide (pas de bouton quiz sans question).
- Le défi du jour tire les questions des exemples et de **mes** cours.
- Les positions restent continues (1..n) pour que `/workshops/{slug}/lecons/{n}` reste valide.
- TP SQL importé : le SQL de l'auteur ne s'exécute qu'avec un rôle PostgreSQL propre au TP
  (docs/06 §6.2) ; une solution qui échoue ou ne renvoie rien bloque l'import, avec la ligne.
  Pas de points pour l'auteur sur son propre TP. Les TP partagés apparaissent dans l'espace public.
- Hors périmètre pour l'instant : modification d'un TP importé dans l'interface (supprimer puis
  réimporter), modération et signalement des contenus partagés, copie d'un cours public.

## Exigences non fonctionnelles

| Catégorie | Exigence |
|---|---|
| Performance | LCP < 2,5 s en 4G ; réponse API p95 < 300 ms (hors validation SQL < 2 s) |
| Accessibilité | WCAG 2.2 AA, navigation clavier complète, `prefers-reduced-motion` respecté |
| Compatibilité | 2 dernières versions de Chrome, Firefox, Safari, Edge ; iOS 17+, Android 12+ |
| Responsive | de 360 px à 1920 px de large |
| Langue | interface en français, textes centralisés pour une traduction future |
| PWA | installable (manifeste, icônes, service worker) ; la coquille de l'application s'ouvre hors ligne avec un message clair ; les réponses de l'API ne sont jamais mises en cache |
| Disponibilité | 99,5 % mensuel |
| RGPD | voir [`07-securite-et-donnees-personnelles.md`](07-securite-et-donnees-personnelles.md) |
