<?php

return [
    'lessons' => [
        ['Le modèle OSI', 'cours', 15, <<<'MD'
## Sept couches

| Couche | Exemple |
|---|---|
| 7 Application | HTTP, DNS |
| 4 Transport | TCP, UDP |
| 3 Réseau | IP |
| 2 Liaison | Ethernet, Wi-Fi |
| 1 Physique | câble, ondes |

Chaque couche **encapsule** les données de la couche du dessus.
MD],
        ['Adressage IP et sous-réseaux', 'exercice', 20, <<<'MD'
## Lire une adresse CIDR

`192.168.1.0/24` : les 24 premiers bits désignent le réseau, il reste 8 bits pour les machines,
soit **254 adresses utilisables** (on retire l'adresse réseau et la diffusion).

- /24 → 254 hôtes
- /26 → 62 hôtes
- /30 → 2 hôtes (liaisons point à point)
MD],
        ['TCP ou UDP', 'cours', 12, <<<'MD'
## Fiabilité ou rapidité

- **TCP** : connexion (poignée de main en 3 temps), accusés de réception, ordre garanti.
- **UDP** : sans connexion, pas de garantie, mais très léger.

HTTP/1.1 et HTTP/2 utilisent TCP ; la vidéo en direct, le DNS et HTTP/3 (QUIC) s'appuient sur UDP.
MD],
        ['DNS et HTTP', 'atelier', 18, <<<'MD'
## De l'URL à la page

1. Le navigateur demande au **DNS** l'adresse IP du domaine.
2. Il ouvre une connexion (TCP + TLS).
3. Il envoie une requête **HTTP** `GET /`.
4. Le serveur répond avec un code (`200`, `404`, `500`…) et le contenu.

```bash
dig exemple.fr +short
curl -I https://exemple.fr
```
MD],
        ['Architectures cloud', 'cas', 20, <<<'MD'
## IaaS, PaaS, SaaS

- **IaaS** : on loue des machines virtuelles (on gère l'OS).
- **PaaS** : on déploie son code, la plateforme gère le reste.
- **SaaS** : on utilise un logiciel prêt à l'emploi.

Un équilibreur de charge répartit le trafic entre plusieurs instances pour tenir la charge et
survivre à la panne d'une machine.
MD],
    ],
    'quiz' => [
        ['À quelle couche OSI appartient IP ?', ['Liaison', 'Réseau', 'Transport', 'Application'], 1, 'IP achemine les paquets entre réseaux : couche 3, Réseau.'],
        ['Combien d’hôtes utilisables dans un /24 ?', ['256', '255', '254', '128'], 2, '2⁸ = 256 adresses, moins l’adresse réseau et la diffusion : 254.'],
        ['Quel protocole garantit l’ordre des données ?', ['UDP', 'TCP', 'ICMP', 'ARP'], 1, 'TCP numérote les segments et les remet dans l’ordre.'],
        ['Que fait le DNS ?', ['Chiffrer la connexion', 'Traduire un nom de domaine en adresse IP', 'Attribuer des adresses IP', 'Équilibrer la charge'], 1, 'Le DNS résout un nom comme exemple.fr en adresse IP.'],
        ['Quel modèle cloud laisse gérer le système d’exploitation ?', ['SaaS', 'PaaS', 'IaaS', 'FaaS'], 2, 'En IaaS on loue l’infrastructure : l’OS et ce qui tourne dessus sont à notre charge.'],
        ['Que signifie un code HTTP 404 ?', ['Erreur serveur', 'Ressource introuvable', 'Accès interdit', 'Redirection'], 1, '404 Not Found : la ressource demandée n’existe pas.'],
    ],
    'qa' => [
        ['Encapsulation', 'Que signifie « encapsuler » dans le modèle OSI ?', 'Chaque couche ajoute quelque chose.', 'Chaque couche ajoute son **en-tête** autour des données de la couche supérieure (segment TCP dans un paquet IP dans une trame Ethernet).', null, null],
        ['Poignée de main TCP', 'Quelles sont les trois étapes d’ouverture d’une connexion TCP ?', 'Trois messages, deux drapeaux.', 'Le client envoie **SYN**, le serveur répond **SYN-ACK**, le client confirme avec **ACK**.', "client → SYN\nserveur → SYN-ACK\nclient → ACK", 'text'],
        ['Masque /26', 'Combien d’hôtes peut-on adresser dans un /26 ?', '32 − 26 bits restent pour les hôtes.', 'Il reste 6 bits : 2⁶ = 64 adresses, moins 2 : **62 hôtes**.', null, null],
        ['UDP utile', 'Pourquoi le DNS utilise-t-il UDP ?', 'Une question, une réponse, très courtes.', 'Les requêtes DNS sont **petites et ponctuelles** : établir une connexion TCP coûterait plus cher que la requête elle-même. En cas de perte, le client renvoie simplement la question.', null, null],
        ['Équilibreur de charge', 'À quoi sert un équilibreur de charge ?', 'Pense à la charge et aux pannes.', 'Il **répartit les requêtes** entre plusieurs serveurs et retire du circuit ceux qui ne répondent plus, ce qui améliore la capacité et la disponibilité.', null, null],
    ],
];
