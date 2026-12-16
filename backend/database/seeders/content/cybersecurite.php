<?php

return [
    'lessons' => [
        ['Les principes CIA', 'cours', 12, <<<'MD'
## Confidentialité, intégrité, disponibilité

- **Confidentialité** : seules les personnes autorisées lisent les données.
- **Intégrité** : les données ne sont pas modifiées à l'insu de leur propriétaire.
- **Disponibilité** : le service reste accessible.

Toute mesure de sécurité protège au moins l'un de ces trois piliers.
MD],
        ['Injections SQL', 'exercice', 20, <<<'MD'
## Ne jamais concaténer

```php
// Dangereux
$sql = "SELECT * FROM users WHERE email = '$email'";
// Sûr : requête préparée
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
```

Avec `' OR '1'='1` comme e-mail, la première requête renvoie tous les utilisateurs.
MD],
        ['XSS et CSRF', 'cours', 18, <<<'MD'
## Deux attaques du navigateur

- **XSS** : un script injecté s'exécute chez la victime. Parade : échapper toute sortie, CSP.
- **CSRF** : un site tiers déclenche une action avec les cookies de la victime.
  Parade : jeton CSRF, cookies `SameSite`.
MD],
        ['Mots de passe et hachage', 'atelier', 15, <<<'MD'
## Stocker sans connaître

On stocke une **empreinte** lente et salée (bcrypt, Argon2), jamais le mot de passe.

```php
$hash = password_hash($motDePasse, PASSWORD_BCRYPT);
password_verify($saisie, $hash);
```
MD],
        ['Réagir à un incident', 'cas', 20, <<<'MD'
## Les étapes

1. **Détecter** et qualifier l'incident.
2. **Contenir** : isoler les machines touchées.
3. **Éradiquer** la cause, **restaurer** le service.
4. **Retour d'expérience** : corriger pour que ça ne se reproduise pas.
MD],
    ],
    'quiz' => [
        ['Quelle parade empêche les injections SQL ?', ['Le chiffrement HTTPS', 'Les requêtes préparées', 'Un pare-feu', 'Un mot de passe fort'], 1, 'Les paramètres d’une requête préparée ne sont jamais interprétés comme du SQL.'],
        ['Le « I » de CIA signifie…', ['Identité', 'Intégrité', 'Isolation', 'Inventaire'], 1, 'Intégrité : les données ne sont pas modifiées sans autorisation.'],
        ['Quel attribut de cookie limite le CSRF ?', ['HttpOnly', 'Secure', 'SameSite', 'Domain'], 2, 'SameSite empêche l’envoi du cookie depuis un site tiers.'],
        ['Quel algorithme convient pour stocker des mots de passe ?', ['MD5', 'SHA-1', 'bcrypt', 'Base64'], 2, 'bcrypt est volontairement lent et salé ; MD5 et SHA-1 sont bien trop rapides.'],
        ['Que faire en premier face à un poste infecté ?', ['Le formater', 'L’isoler du réseau', 'Prévenir la presse', 'Attendre'], 1, 'On contient d’abord l’incident pour éviter la propagation.'],
        ['Une XSS permet surtout de…', ['Exécuter du JavaScript chez la victime', 'Lire la base de données directement', 'Saturer le serveur', 'Casser le chiffrement TLS'], 0, 'Le script injecté s’exécute dans le navigateur avec les droits de la page.'],
    ],
    'qa' => [
        ['Sel', 'À quoi sert le sel dans un hachage de mot de passe ?', 'Deux utilisateurs ont le même mot de passe.', 'Le sel est une valeur aléatoire propre à chaque compte : deux mots de passe identiques donnent des **empreintes différentes**, ce qui rend inutiles les tables précalculées.', null, null],
        ['HttpOnly', 'Que protège l’attribut HttpOnly d’un cookie ?', 'Qui peut lire le cookie ?', 'Le cookie n’est **pas lisible en JavaScript** : une XSS ne peut pas le voler directement.', 'Set-Cookie: session=…; HttpOnly; Secure; SameSite=Lax', 'http'],
        ['Moindre privilège', 'Qu’est-ce que le principe du moindre privilège ?', 'Pense au rôle sandbox_reader des TP SQL.', 'Chaque compte n’a **que les droits nécessaires** à sa tâche. Les requêtes des TP tournent avec un rôle en lecture seule : même une requête malveillante ne peut rien modifier.', null, null],
        ['CSP', 'Comment une Content-Security-Policy réduit-elle les XSS ?', 'Quelles sources de scripts sont autorisées ?', 'La CSP indique au navigateur **d’où les scripts peuvent venir** ; un script injecté en ligne est bloqué.', "Content-Security-Policy: script-src 'self'", 'http'],
        ['Retour d’expérience', 'Pourquoi faire un retour d’expérience après un incident ?', 'Que se passe-t-il si on ne change rien ?', 'Pour comprendre la **cause racine** et corriger le processus ou la technique, sinon le même incident se reproduira.', null, null],
    ],
];
