# 5. Scénario de démonstration (15 minutes, sur la vraie maquette)

La démo montre la chaîne complète **pfSense → Zabbix → Vigie** sur des machines réelles : on remplit le
disque de `srv-web` et Vigie annonce la saturation **avant** que le seuil ne soit atteint.

## La veille

1. Démarrer les VM dans l'ordre : `pfsense`, puis `srv-supervision`, puis `srv-web`
   (dans VirtualBox : *Démarrer*, et pour les arrêter *Extinction ACPI*, jamais « Sauvegarder l'état »).
2. Les laisser tourner **au moins 24 h** : la mémoire et le WAN n'ont de prévision qu'après un cycle jour/nuit
   complet. Le disque, lui, en a une dès quelques heures.

## Le jour J (5 minutes avant)

Dans `.env` de Vigie, réglages de démonstration (la démo dure quelques minutes, pas quelques jours) :

```dotenv
VIGIE_SOURCE=zabbix
VIGIE_FENETRE_RECENTE_HEURES=0.25  # la tendance récente regarde les 15 dernières minutes
VIGIE_HISTORIQUE_MINIMUM_HEURES=1  # un disque est prévu dès 1 h d'observation
```

```bash
php artisan config:clear
php artisan vigie:cycle     # premier cycle : tout est à jour
composer start              # http://localhost:8030, compte admin@vigie.test / password
```

Ouvrir trois fenêtres : Vigie, Zabbix (`http://192.168.10.20/zabbix`, *Monitoring → Latest data*,
filtre `srv-web`) et la console de la VM `srv-web` connectée en `vigie`.

## Déroulé

| Temps | Action | Ce qu'on montre et ce qu'on dit |
|---|---|---|
| 0:00 | Schéma de [infra/01](../infra/01-maquette-reseau.md) | Deux réseaux séparés par pfSense. Zabbix collecte (agents, SNMPv3). Vigie ne parle qu'à l'API de Zabbix, en lecture seule |
| 2:00 | Vigie → **Équipements** | Les 3 machines réelles, importées de Zabbix : pfSense (pare-feu), srv-supervision, srv-web |
| 3:00 | Vigie → disque de **srv-supervision** | Une vraie prévision : la base de Zabbix grossit, saturation dans quelques semaines. « Normal » : rien à faire aujourd'hui |
| 4:00 | Console `srv-web` : `sudo bash /mnt/remplir-disque.sh 80 500 20` | Simule un fichier de log qui s'emballe : +500 Mo toutes les 20 s, jusqu'à 80 % seulement |
| 5:00 | Zabbix → *Latest data* de srv-web | Le % utilisé du disque monte, mesure par mesure. Zabbix **constate** |
| 7:00 | Vigie → **Actualiser les prévisions**, puis le disque de **srv-web** | Passage en **Critique** : « atteindra 90 % dans 10 minutes » alors que le disque n'est qu'à ~60 % (mesuré lors de la répétition). Vigie **prévoit** |
| 9:00 | Même page, bas de page | La courbe réelle, la droite de tendance prolongée jusqu'au seuil, le calcul détaillé (pente, R²) |
| 10:00 | Vigie → **Alertes** | L'alerte créée automatiquement ; la **prendre en charge** |
| 11:00 | Console `srv-web` : `sudo bash /mnt/liberer-disque.sh`, attendre 1 à 2 min, puis un cycle | Le disque redescend à 8 % : Vigie détecte le **nettoyage**, coupe l'historique à cet instant et repasse en « Données insuffisantes » au lieu de garder une tendance périmée |
| 12:00 | Se reconnecter en `lecteur@vigie.test` | Consultation seulement : pas de bouton d'administration, une URL d'administration renvoie 403 |
| 13:00 | `composer test` et page **Fiabilité** | Les tests automatiques ; la mesure de l'erreur des prévisions passées |
| 14:00 | Conclusion | De réactif (Zabbix : « le seuil est dépassé ») à prédictif (Vigie : « il le sera dans X ») |

Après la démo, remettre `VIGIE_FENETRE_RECENTE_HEURES=6` et `VIGIE_HISTORIQUE_MINIMUM_HEURES=6`.

> Pourquoi 15 minutes ? Avec une fenêtre d'une heure, la droite mélangeait 50 minutes de disque stable et
> 5 minutes de montée : Vigie annonçait « dans 20 heures » pour une saturation réelle à 7 minutes. En exploitation,
> les vraies dérives durent des heures et la fenêtre de 6 h convient ; pour une démo de 10 minutes, on la raccourcit.

## Plan B : sans les VM (mode simulation)

Si la maquette ne démarre pas, la même démonstration fonctionne sur des données simulées
(14 jours d'historique, 5 équipements) :

```bash
# dans .env : VIGIE_SOURCE=simulation
composer demo        # recrée la base avec les données simulées
composer start
php artisan vigie:incident srv-fichiers            # disque qui s'emballe ; --annuler pour revenir
```

## Questions probables du jury

**Pourquoi ne pas utiliser l'API REST de pfSense ?**
Zabbix supervise déjà pfSense et conserve l'historique, indispensable pour prévoir. Une seule API, un
seul jeton. L'API de pfSense serait utile pour *agir*, ce qui est une perspective.

**Pourquoi une régression linéaire et pas de l'IA ?**
Elle est explicable, testable à la main, et adaptée aux ressources cumulatives comme un disque. Ses limites
(cycles jour/nuit, purges) sont identifiées et en partie traitées (détection des nettoyages, recul de 24 h pour
les ressources cycliques).

**Pourquoi la mémoire reste-t-elle « Données insuffisantes » ?**
Au premier essai sur la maquette, la montée de mémoire au démarrage de Zabbix, prolongée par la droite, annonçait
« saturation dans 3 heures » : une fausse alerte. Une ressource qui monte et descend selon l'heure a besoin d'un
cycle complet de 24 h avant qu'on l'extrapole.

**Et si Zabbix tombe ?**
L'erreur est journalisée, la ressource est ignorée pour ce cycle et les autres continuent. La collecte suivante
rattrape le retard, car Zabbix garde l'historique.

**Comment êtes-vous sûrs du calcul ?**
Les tests unitaires vérifient la régression sur des valeurs calculées à la main (voir [04-prevision.md](04-prevision.md)),
et la page Fiabilité mesure l'écart réel des prévisions passées.

**Quelles mesures de sécurité ?**
Réseau segmenté et filtré par pfSense ; SNMPv3 avec authentification et chiffrement ; compte d'API Zabbix limité à
trois méthodes en lecture (vérifié : une écriture est refusée) ; secrets jamais écrits dans les scripts ni dans git ;
dans l'application : rôles vérifiés côté serveur, CSRF, limitation des tentatives de connexion, mots de passe hachés.
