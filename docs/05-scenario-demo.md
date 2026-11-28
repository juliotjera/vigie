# 5. Scénario de démonstration (10 minutes)

## Préparation (avant la soutenance)

```bash
php artisan migrate:fresh --seed     # 5 équipements, 10 ressources, 14 jours d'historique
php artisan serve
```

Ouvrir `http://localhost:8000` et se connecter avec `admin@vigie.test` / `password`.

## Déroulé

| Temps | Action | Ce qu'on montre |
|---|---|---|
| 0:00 | Présenter le schéma réseau ([infra/01](../infra/01-maquette-reseau.md)) | Segmentation ADMIN / SERVEURS, rôle de pfSense et de Zabbix |
| 1:30 | **Tableau de bord** | 1 critique (disque de srv-web dans quelques heures), 2 « attention » (WAN de pfSense, mémoire de srv-bdd) |
| 3:00 | Cliquer sur **srv-web — Disque /** | Courbe sur 7 jours, droite prolongée, point de saturation, formule calculée avec les vraies valeurs, R² |
| 4:30 | Ouvrir **srv-fichiers — Disque /** | Stable autour de 70 % : Normal, aucune saturation prévue |
| 5:00 | Dans un terminal : `php artisan vigie:incident srv-fichiers` | Simule un fichier de log qui grossit de 3 %/h depuis 4 h |
| 5:30 | Recharger la page de srv-fichiers | Passage en **Critique** avec « tendance récente — accélération » : saturation prévue dans environ 3 h, alors que le seuil n'est **pas encore atteint** |
| 6:30 | Page **Alertes** | La nouvelle alerte ; message envoyé (e-mail visible dans `storage/logs/laravel.log`, ou Telegram si configuré) ; **acquitter** |
| 7:30 | Se reconnecter en `lecteur@vigie.test` | Pas de bouton d'administration ; une URL d'administration tapée à la main renvoie 403 |
| 8:30 | `php artisan test` | 62 tests au vert, et la page Fiabilité pour montrer que les prévisions sont justes |
| 9:00 | Conclusion | Réactif → prédictif ; perspectives |

Remise à zéro après la démo : `php artisan vigie:incident srv-fichiers --annuler`.

## Variante sur la maquette réelle (mode Zabbix)

Prérequis : `VIGIE_SOURCE=zabbix`, synchronisation faite ([infra/03](../infra/03-zabbix.md)),
et `VIGIE_FENETRE_RECENTE_HEURES=1` pour que la tendance récente réagisse en quelques minutes.
Les serveurs doivent être supervisés depuis au moins 24 h ; sinon, pour une répétition, baisser
`VIGIE_HISTORIQUE_MINIMUM_HEURES` (par exemple à 1).

1. Sur `srv-fichiers` : `sudo bash remplir-disque.sh 93 300 30` (300 Mo toutes les 30 s).
2. Montrer *Monitoring → Latest data* dans Zabbix : le % utilisé monte.
3. Après 5 à 10 minutes, cliquer sur **Lancer un cycle** dans Vigie : la ressource passe en critique,
   avec une saturation prévue **avant** que Zabbix ne déclenche son propre trigger à 90 %.
4. Nettoyer : `sudo bash liberer-disque.sh`.

## Questions probables du jury

**Pourquoi ne pas utiliser l'API REST de pfSense ?**
Zabbix supervise déjà pfSense et conserve l'historique, indispensable pour prévoir. Une seule API, un
seul jeton. L'API de pfSense serait utile pour *agir*, ce qui est une perspective.

**Pourquoi une régression linéaire et pas de l'IA ?**
Elle est explicable, testable à la main, et adaptée aux ressources cumulatives. Les limites (cycles,
purges) sont identifiées, avec les modèles qui les traiteraient.

**Et si Zabbix tombe ?**
L'erreur est journalisée, la ressource est ignorée pour ce cycle et les autres continuent. Les mesures
déjà stockées restent disponibles, et la collecte suivante rattrape le retard depuis la dernière mesure reçue.

**Comment êtes-vous sûrs du calcul ?**
Les tests unitaires vérifient la régression sur des valeurs calculées à la main (voir [04-prevision.md](04-prevision.md)).

**Quelles mesures de sécurité ?**
Réseau segmenté et filtré ; SNMPv3 authPriv ; PSK entre agents et serveur ; compte API Zabbix limité à
trois méthodes en lecture ; dans l'application : rôles vérifiés côté serveur, CSRF, limitation des
tentatives de connexion, mots de passe hachés.
