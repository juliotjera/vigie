# 4. La prévision expliquée

## Idée

Si un disque gagne en moyenne **2 points de pourcentage par jour** et qu'il est à **80 %**, il atteindra
le seuil de **90 %** dans `(90 − 80) ÷ 2 = 5 jours`.

Vigie fait exactement ce calcul, mais trouve la « vitesse moyenne » de façon rigoureuse :
avec une **régression linéaire par la méthode des moindres carrés**.

## La régression linéaire

On cherche la droite `y = a·x + b` la plus proche des mesures, où :

- `x` = temps, en **jours par rapport à maintenant** (négatif dans le passé, 0 = maintenant) ;
- `y` = taux d'utilisation en %.

« La plus proche » signifie : celle qui rend minimale la somme des carrés des écarts entre les mesures
et la droite. Les formules (voir `app/Services/Prevision/RegressionLineaire.php`) :

```
a = Σ (x − x̄)(y − ȳ) / Σ (x − x̄)²        pente : points de % gagnés par jour
b = ȳ − a·x̄                              valeur de la droite maintenant (x = 0)
```

### Exemple calculé à la main

Quatre mesures, à J−3, J−2, J−1 et maintenant : 74 %, 76 %, 77 %, 80 %.

| x | y | x − x̄ | y − ȳ | (x − x̄)(y − ȳ) | (x − x̄)² |
|---|---|---|---|---|---|
| −3 | 74 | −1,5 | −2,75 | 4,125 | 2,25 |
| −2 | 76 | −0,5 | −0,75 | 0,375 | 0,25 |
| −1 | 77 | 0,5 | 0,25 | 0,125 | 0,25 |
| 0 | 80 | 1,5 | 3,25 | 4,875 | 2,25 |
| x̄ = −1,5 | ȳ = 76,75 | | | **Σ = 9,5** | **Σ = 5** |

- pente `a = 9,5 ÷ 5 = 1,9` point par jour
- ordonnée `b = 76,75 − 1,9 × (−1,5) = 79,6` %
- saturation à 90 % : `x = (90 − 79,6) ÷ 1,9 ≈ 5,5 jours`, donc **critique** (moins de 7 jours).

## Fiabilité : le coefficient R²

```
R² = 1 − Σ (y − ŷ)² / Σ (y − ȳ)²
```

C'est la part de la variation des mesures **expliquée par la droite** :

- **R² proche de 1** : les mesures suivent bien la droite, la prévision est crédible (cas typique d'un disque) ;
- **R² faible** : les mesures varient beaucoup autour de la droite (une bande passante avec des pics, par
  exemple). La date est indicative.

Vigie affiche le R² à côté de chaque prévision : l'administrateur sait à quel point s'y fier.

## Deux tendances : fond et récente

| Tendance | Fenêtre | Rôle |
|---|---|---|
| De fond | 7 derniers jours | Évolution normale (croissance des données, des logs, des utilisateurs) |
| Récente | 6 dernières heures | Détecter un **emballement** : log qui explose, sauvegarde qui déborde |

La tendance récente n'est retenue que si :

1. la ressource est **cumulative** (un disque). La mémoire et la bande passante montent tous les matins
   et redescendent le soir : une hausse sur 6 h n'y annonce pas une panne ;
2. sa pente est **au moins 2 fois** celle de la tendance de fond. En dessous, c'est simplement le bruit
   des mesures sur une courte période.

On retient ensuite la date de saturation **la plus proche** des deux tendances.

## Niveaux

| Situation | Niveau |
|---|---|
| Valeur actuelle ≥ seuil | Critique (seuil atteint), même avec peu d'historique |
| Moins de 6 mesures, ou recul insuffisant : 6 h pour un disque, 24 h pour la mémoire et le WAN | Données insuffisantes |
| Saturation dans moins de 7 jours | Critique |
| Saturation dans moins de 30 jours | Attention |
| Saturation au-delà de 30 jours, ou pente nulle ou négative | Normal |
| Saturation au-delà d'un an | Normal, sans date (extrapoler si loin n'a pas de sens) |

Tous ces paramètres sont dans `config/vigie.php`.

Le recul minimum (6 h pour un disque, réglable par `VIGIE_HISTORIQUE_MINIMUM_HEURES` ; 24 h, un cycle jour/nuit, pour
la mémoire et le WAN) vient de la maquette réelle : un serveur Zabbix
qui démarre remplit ses caches, sa mémoire monte pendant quelques dizaines de minutes, et la droite
prolongée annonçait « saturation dans 3 heures ». Sans recul, Vigie préfère dire qu'il ne sait pas.

## Limites assumées et évolutions possibles

| Limite | Évolution |
|---|---|
| Une droite ne représente pas les cycles jour/nuit ou semaine | Modèle saisonnier (Holt-Winters) pour la mémoire et le WAN |
| Une purge ponctuelle (logrotate) casse la tendance | Découper la série à chaque chute brutale et ne garder que le dernier segment |
| Un seul indicateur par ressource | Score de risque combinant plusieurs indicateurs |
| Pas de détection de comportement anormal sans tendance | Détection d'anomalies (z-score, Isolation Forest) |

Ce choix est volontaire : une régression linéaire **s'explique formule par formule** et suffit pour les
ressources cumulatives, qui causent le plus de pannes évitables.
