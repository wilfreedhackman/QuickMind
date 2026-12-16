<?php

return [
    'lessons' => [
        ['Complexité et notation O', 'cours', 16, <<<'MD'
## Mesurer un algorithme

La **complexité** décrit comment le temps (ou la mémoire) grandit avec la taille `n` des données.

| Notation | Exemple |
|---|---|
| O(1) | accès à un élément d'un tableau |
| O(log n) | recherche dichotomique |
| O(n) | parcours d'une liste |
| O(n log n) | tri fusion |
| O(n²) | double boucle imbriquée |

On garde le **terme dominant** et on oublie les constantes : `3n² + 5n` devient `O(n²)`.
MD],
        ['Tris classiques', 'exercice', 20, <<<'MD'
## Tri par insertion

```python
def tri_insertion(t):
    for i in range(1, len(t)):
        cle, j = t[i], i - 1
        while j >= 0 and t[j] > cle:
            t[j + 1] = t[j]
            j -= 1
        t[j + 1] = cle
    return t
```

- Insertion : O(n²) en moyenne, très rapide sur une liste presque triée.
- Fusion : O(n log n) toujours, mais demande de la mémoire.
- Rapide (*quicksort*) : O(n log n) en moyenne, O(n²) dans le pire cas.
MD],
        ['Recherche dichotomique', 'cours', 14, <<<'MD'
## Diviser pour régner

Sur un tableau **trié**, on compare l'élément du milieu et on garde la bonne moitié.

```python
def recherche(t, x):
    g, d = 0, len(t) - 1
    while g <= d:
        m = (g + d) // 2
        if t[m] == x: return m
        if t[m] < x: g = m + 1
        else: d = m - 1
    return -1
```

À chaque tour la zone est divisée par 2 : **O(log n)**.
MD],
        ['Graphes : parcours', 'atelier', 25, <<<'MD'
## Largeur ou profondeur

Un graphe = des **sommets** reliés par des **arêtes**.

- **BFS** (largeur) : file d'attente, trouve le plus court chemin en nombre d'arêtes.
- **DFS** (profondeur) : pile (ou récursion), utile pour détecter des cycles.

```python
from collections import deque
def bfs(graphe, depart):
    vus, file = {depart}, deque([depart])
    while file:
        s = file.popleft()
        for v in graphe[s]:
            if v not in vus:
                vus.add(v); file.append(v)
    return vus
```
MD],
        ['Programmation dynamique', 'cas', 22, <<<'MD'
## Mémoriser les sous-problèmes

Quand un problème se découpe en sous-problèmes **qui se répètent**, on stocke leurs résultats.

```python
def fib(n, memo={}):
    if n < 2: return n
    if n not in memo:
        memo[n] = fib(n - 1) + fib(n - 2)
    return memo[n]
```

Sans mémoïsation : O(2ⁿ). Avec : **O(n)**.
MD],
    ],
    'quiz' => [
        ['Quelle est la complexité d’une recherche dichotomique ?', ['O(n)', 'O(log n)', 'O(n²)', 'O(1)'], 1, 'La zone de recherche est divisée par deux à chaque étape : O(log n).'],
        ['Quel tri garantit O(n log n) dans tous les cas ?', ['Tri rapide', 'Tri par insertion', 'Tri fusion', 'Tri à bulles'], 2, 'Le tri fusion découpe toujours en deux moitiés égales : O(n log n) même dans le pire cas.'],
        ['Quelle structure utilise un parcours en largeur (BFS) ?', ['Une pile', 'Une file', 'Un tas', 'Un arbre binaire'], 1, 'BFS traite les sommets dans l’ordre où ils sont découverts : c’est une file (FIFO).'],
        ['Que devient 3n² + 5n + 2 en notation O ?', ['O(n)', 'O(3n²)', 'O(n²)', 'O(n³)'], 2, 'On garde le terme dominant sans constante : O(n²).'],
        ['À quoi sert la mémoïsation ?', ['À trier plus vite', 'À éviter de recalculer des sous-problèmes', 'À économiser la mémoire', 'À paralléliser'], 1, 'On stocke le résultat de chaque sous-problème pour ne le calculer qu’une fois.'],
        ['Une double boucle sur n éléments est en…', ['O(n)', 'O(n log n)', 'O(n²)', 'O(2ⁿ)'], 2, 'n tours de boucle externe × n tours internes = n².'],
    ],
    'qa' => [
        ['Terme dominant', 'Pourquoi ignore-t-on les constantes dans la notation O ?', 'Que se passe-t-il quand n devient très grand ?', 'La notation O décrit la **croissance** quand n tend vers l’infini. Une constante multiplicative ne change pas la forme de la courbe : 100n reste linéaire.', null, null],
        ['Pire cas du quicksort', 'Dans quel cas le tri rapide est-il en O(n²) ?', 'Pense au choix du pivot.', 'Quand le pivot est toujours le plus petit ou le plus grand élément (par exemple sur un tableau déjà trié avec le premier élément comme pivot), chaque découpage ne retire qu’un élément.', 'pivot = t[0]  # mauvais choix sur un tableau trié', 'python'],
        ['BFS et plus court chemin', 'Pourquoi BFS donne-t-il le plus court chemin dans un graphe non pondéré ?', 'Dans quel ordre les sommets sont-ils visités ?', 'BFS visite les sommets **par distance croissante** au départ : tous ceux à 1 arête, puis à 2, etc. Le premier chemin trouvé est donc le plus court.', null, null],
        ['Condition de la dichotomie', 'Quelle condition le tableau doit-il remplir pour une recherche dichotomique ?', 'Comment sait-on quelle moitié garder ?', 'Le tableau doit être **trié**. C’est ce qui permet de savoir si l’élément cherché est à gauche ou à droite du milieu.', null, null],
        ['Récursion', 'Quel est le risque d’une récursion sans cas de base ?', 'Où sont stockés les appels ?', 'Sans cas de base, la fonction s’appelle indéfiniment et la **pile d’appels déborde** (stack overflow).', "def f(n):\n    return f(n - 1)  # pas de cas de base", 'python'],
    ],
];
