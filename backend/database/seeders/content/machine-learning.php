<?php

return [
    'lessons' => [
        ['Apprentissage supervisé', 'cours', 15, <<<'MD'
## Apprendre à partir d'exemples

On donne au modèle des **exemples étiquetés** (entrée → réponse attendue).

- **Régression** : prédire une valeur continue (un prix).
- **Classification** : prédire une catégorie (spam / pas spam).

On sépare toujours les données en jeu d'**entraînement** et jeu de **test**.
MD],
        ['Régression linéaire', 'exercice', 20, <<<'MD'
## Une droite qui résume les données

Le modèle cherche `y = a·x + b` qui minimise l'**erreur quadratique moyenne**.

```python
from sklearn.linear_model import LinearRegression
modele = LinearRegression().fit(X_train, y_train)
print(modele.score(X_test, y_test))  # R²
```
MD],
        ['Arbres de décision', 'cours', 18, <<<'MD'
## Une suite de questions

Un arbre découpe les données par questions successives (`âge > 30 ?`).
Facile à interpréter, mais tend au **surapprentissage** s'il est trop profond.
Les **forêts aléatoires** combinent beaucoup d'arbres pour plus de robustesse.
MD],
        ['Évaluer un modèle', 'atelier', 22, <<<'MD'
## Les bonnes métriques

| Métrique | Question |
|---|---|
| Précision | parmi les positifs prédits, combien sont vrais ? |
| Rappel | parmi les vrais positifs, combien ai-je trouvés ? |
| F1 | compromis entre les deux |

La **validation croisée** répète l'évaluation sur plusieurs découpages.
MD],
        ['Réseaux de neurones', 'cas', 25, <<<'MD'
## Des couches de neurones

Chaque neurone calcule une somme pondérée puis applique une **fonction d'activation** (ReLU, sigmoïde).
L'entraînement ajuste les poids par **descente de gradient** et **rétropropagation**.
MD],
    ],
    'quiz' => [
        ['Prédire le prix d’un appartement est un problème de…', ['Classification', 'Régression', 'Clustering', 'Réduction de dimension'], 1, 'Le prix est une valeur continue : c’est une régression.'],
        ['Pourquoi garder un jeu de test séparé ?', ['Pour entraîner plus vite', 'Pour mesurer la performance sur des données jamais vues', 'Pour réduire la mémoire', 'Ce n’est pas utile'], 1, 'Évaluer sur les données d’entraînement surestime la performance.'],
        ['Un arbre trop profond risque…', ['Le sous-apprentissage', 'Le surapprentissage', 'Une erreur de syntaxe', 'Rien'], 1, 'Il apprend le bruit des données d’entraînement et généralise mal.'],
        ['Le rappel mesure…', ['Les vrais positifs retrouvés parmi tous les positifs réels', 'La part de prédictions correctes', 'La vitesse du modèle', 'L’erreur moyenne'], 0, 'Rappel = VP / (VP + FN).'],
        ['Quelle fonction d’activation est la plus utilisée dans les couches cachées ?', ['ReLU', 'Identité', 'Escalier', 'Logarithme'], 0, 'ReLU est simple et limite la disparition du gradient.'],
        ['Que fait la rétropropagation ?', ['Elle calcule les gradients de l’erreur par rapport aux poids', 'Elle mélange les données', 'Elle choisit les hyperparamètres', 'Elle normalise les entrées'], 0, 'Elle propage l’erreur de la sortie vers l’entrée pour ajuster chaque poids.'],
    ],
    'qa' => [
        ['Surapprentissage', 'Comment repérer un surapprentissage ?', 'Compare deux scores.', 'Le score est **excellent sur l’entraînement** mais nettement plus faible sur le test : le modèle a mémorisé au lieu de généraliser.', null, null],
        ['Précision vs rappel', 'Pour un détecteur de fraude, privilégier la précision ou le rappel ?', 'Que coûte une fraude manquée ?', 'Plutôt le **rappel** : manquer une fraude coûte cher, on accepte quelques fausses alertes vérifiées ensuite par un humain.', null, null],
        ['Normaliser', 'Pourquoi normaliser les variables avant une descente de gradient ?', 'Pense à des échelles très différentes.', 'Des variables d’échelles différentes déforment la surface d’erreur : la descente **zigzague** et converge lentement. La normalisation met les variables à la même échelle.', "from sklearn.preprocessing import StandardScaler\nX = StandardScaler().fit_transform(X)", 'python'],
        ['Validation croisée', 'Quel est l’intérêt de la validation croisée ?', 'Un seul découpage peut être chanceux.', 'Elle évalue le modèle sur **plusieurs découpages** et moyenne les scores : l’estimation est plus fiable qu’avec un seul jeu de test.', 'cross_val_score(modele, X, y, cv=5)', 'python'],
        ['Forêt aléatoire', 'Pourquoi une forêt aléatoire est-elle plus robuste qu’un arbre ?', 'Sagesse des foules.', 'Chaque arbre voit un échantillon différent des données et des variables ; leurs erreurs se **compensent** quand on agrège les votes.', null, null],
    ],
];
