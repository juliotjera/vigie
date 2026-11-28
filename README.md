# Vigie — prévision de saturation pour infrastructure réseau

> Projet commun **Génie Logiciel** × **Systèmes et Réseaux**.
> Vigie lit l'historique de **Zabbix**, qui supervise un pare-feu **pfSense** et des serveurs Linux.
> Il calcule la tendance de chaque disque, mémoire et lien WAN, et **prévient l'équipe avant la saturation**,
> au lieu d'alerter une fois le seuil dépassé.

![Tableau de bord sur la vraie maquette : le disque de srv-web saturera dans 10 minutes](docs/captures/reel-tableau-de-bord.jpg)

*Capture réelle (maquette VirtualBox, données Zabbix) : le disque de srv-web, rempli par le script de démo,
est annoncé saturé dans 10 minutes alors qu'il n'est qu'à 62 %.*

## Le principe en une image

```
            partie SR (VirtualBox)                                  partie GL (Laravel)
┌───────────────────────────────────────────────────────┐
│ pfSense ──── SNMPv3 chiffré ───┐                       │
│ srv-web ──── agent Zabbix ─────┼─► Zabbix              │── API JSON-RPC ──► Vigie ─► tableau de bord
│  (réseau SERVEURS, filtré)     │   (srv-supervision,   │   jeton en          │        + alertes
│ srv-supervision ── agent ──────┘    historique)        │   lecture seule     └─ régression linéaire :
└───────────────────────────────────────────────────────┘                        « disque plein dans 2 h »
```

Le point de jonction entre les deux matières est **l'API de Zabbix** : la partie SR produit un historique
fiable et sécurisé, la partie GL le transforme en décision.

## Démarrage rapide (sans infrastructure, mode simulation)

Prérequis : PHP 8.3+ avec `pdo_sqlite` (ou MySQL), Composer.

```bash
composer setup     # installe, crée .env et la base, charge la maquette simulée (14 jours d'historique)
composer start     # lance le serveur sur http://localhost:8030
```

Ouvrir http://localhost:8030.

| Commande Composer | Équivalent | Rôle |
|---|---|---|
| `composer setup` | `composer install`, `key:generate`, `migrate:fresh --seed` | Première installation |
| `composer start` | `php artisan serve --port=8030` | Lance l'application |
| `composer planificateur` | `php artisan schedule:work` | Collecte et prévisions toutes les 10 minutes (second terminal) |
| `composer demo` | `php artisan migrate:fresh --seed` | Remet les données de démonstration à zéro |
| `composer test` | `php artisan test` | Lance les tests |

| Compte | Mot de passe | Droits |
|---|---|---|
| `admin@vigie.test` | `password` | Tout, dont la gestion des équipements, l'acquittement des alertes et le lancement d'un cycle |
| `lecteur@vigie.test` | `password` | Consultation |

Pour garder les données à jour, lancer `composer planificateur` dans un second terminal :
un cycle s'exécute toutes les 10 minutes.

### MySQL plutôt que SQLite

Dans `.env` : `DB_CONNECTION=mysql`, `DB_DATABASE=vigie`, `DB_USERNAME=root`, `DB_PASSWORD=`
(XAMPP), créer la base `vigie`, puis `php artisan migrate:fresh --seed`.

## Commandes

| Commande | Rôle |
|---|---|
| `php artisan vigie:cycle` | Collecte les mesures et recalcule toutes les prévisions (planifiée toutes les 10 min) |
| `php artisan vigie:synchroniser` | Importe hôtes et items depuis Zabbix (mode `zabbix`) |
| `php artisan vigie:incident srv-fichiers` | Démo : simule un disque qui se remplit vite (`--annuler` pour revenir) |
| `php artisan vigie:jeton admin@vigie.test grafana` | Crée un jeton pour l'API REST (affiché une seule fois) |
| `php artisan model:prune` | Purge les mesures et prévisions de plus de 30 jours (planifiée chaque nuit) |
| `php artisan test` | Lance les 66 tests automatisés (aussi lancés par GitHub Actions à chaque envoi) |

## Fonctionnalités

| Page | Ce qu'on y trouve |
|---|---|
| Vue d'ensemble | Échéancier des saturations sur 30 jours, ressources triées par urgence, alertes à traiter |
| Ressource | Phrase de prévision, actions conseillées, courbe et tendance, détail du calcul, fiabilité mesurée, maintenance planifiée |
| Alertes | Alertes à traiter et historique, prise en charge |
| Fiabilité | Écart réel des prévisions à 24 h et 72 h, mesuré sur l'historique |
| Rapport | Bilan de la semaine, imprimable ou enregistrable en PDF |
| Comptes, Journal | Gestion de l'équipe et traçabilité de toutes les actions (administrateurs) |

API REST en lecture seule (jeton Sanctum) :

```bash
curl -H "Authorization: Bearer <jeton>" http://localhost:8000/api/ressources?niveau=critique
curl -H "Authorization: Bearer <jeton>" "http://localhost:8000/api/ressources/5?heures=24"
curl -H "Authorization: Bearer <jeton>" http://localhost:8000/api/alertes
```

## Reproduire la vraie maquette (environ une demi-journée)

Matériel : un PC avec 8 Go de RAM libres, VirtualBox 7, les ISO pfSense CE 2.7.2 et Debian 13 netinst
([infra/scripts/telecharger-iso.cmd](infra/scripts/telecharger-iso.cmd)). Chaque étape renvoie à sa documentation.

| # | Étape | Outil | Doc |
|---|---|---|---|
| 1 | Créer les VM `pfsense` et `debian-modele` | `infra\scripts\creer-maquette.ps1` | [infra/01](infra/01-maquette-reseau.md) |
| 2 | Installer pfSense (WAN, LAN 192.168.10.1, OPT1 192.168.20.1), règles, DNS | console + `easyrule` | [infra/02](infra/02-pfsense.md) |
| 3 | Installer Debian dans le modèle, puis cloner `srv-supervision` et `srv-web` | `creer-maquette.ps1 -Cloner` | [infra/01](infra/01-maquette-reseau.md) |
| 4 | Personnaliser chaque clone (nom, IP fixe) | `preparer-clone.sh` | [infra/01](infra/01-maquette-reseau.md) |
| 5 | Installer Zabbix sur srv-supervision, l'agent sur srv-web | `installer-zabbix.sh`, `installer-agent.sh` | [infra/03](infra/03-zabbix.md) |
| 6 | Passer la carte host-only du PC en 192.168.10.254 | VirtualBox | [infra/01](infra/01-maquette-reseau.md) |
| 7 | Déclarer les hôtes, le compte `vigie-api` et son jeton, écrire le `.env` | `configurer-zabbix.ps1` | [infra/03](infra/03-zabbix.md) |
| 8 | SNMPv3 sur pfSense (paquet NET-SNMP), hôte pfSense et item WAN | `ajouter-pfsense.ps1` | [infra/02](infra/02-pfsense.md) |
| 9 | Brancher Vigie | `php artisan vigie:synchroniser` puis `vigie:cycle` | ci-dessous |

Les scripts `.sh` arrivent dans les VM par un CD virtuel (`creer-iso-scripts.ps1`) : pas de copier-coller.
Les scripts ne contiennent aucun secret : mots de passe et phrases SNMP sont demandés au clavier, et le jeton
d'API est écrit directement dans `.env`, qui n'est pas versionné.

Pour la démonstration devant un jury, suivre [docs/05-scenario-demo.md](docs/05-scenario-demo.md).

### Ce que la vraie maquette a appris au projet

Six problèmes que les données simulées ne pouvaient pas montrer, tous corrigés et documentés :
règles du pare-feu perdues après une coupure brutale (`sync`), DNS filtré par le réseau amont (Unbound en
*forwarding*, sans DNSSEC), restes de l'installation Debian dans les clones, nom de la clé mémoire dans Zabbix 7.0,
nom des clés de débit du modèle pfSense, et une **fausse alerte** au démarrage de Zabbix, qui a conduit à exiger
un cycle de 24 h d'observation avant de prévoir la mémoire et le WAN.

Alertes Telegram : renseigner `TELEGRAM_BOT_TOKEN` (créé avec @BotFather) et `TELEGRAM_CHAT_ID`.

## Documentation

| Document | Contenu |
|---|---|
| [docs/01-cahier-des-charges.md](docs/01-cahier-des-charges.md) | Contexte, objectifs, acteurs, besoins fonctionnels et non fonctionnels |
| [docs/02-conception.md](docs/02-conception.md) | Architecture, choix de conception, modèle de données, séquence, sécurité |
| [docs/uml/](docs/uml) | Cas d'utilisation, classes, séquence, déploiement (PlantUML) |
| [docs/03-backlog-scrum.md](docs/03-backlog-scrum.md) | Vision, epics, user stories, sprints, définition de « Terminé », traçabilité |
| [docs/04-prevision.md](docs/04-prevision.md) | La régression linéaire expliquée, avec un exemple calculé à la main |
| [docs/05-scenario-demo.md](docs/05-scenario-demo.md) | Déroulé de la soutenance et questions probables du jury |
| [docs/06-charte-graphique.md](docs/06-charte-graphique.md) | Palette triadique, typographie, règles d'IHM et d'accessibilité |
| [infra/](infra) | Maquette réseau, pfSense, Zabbix, scripts d'installation et de démo |

Les fichiers `.puml` s'ouvrent avec l'extension PlantUML de VS Code ou sur plantuml.com.

## Structure du code

```
app/
├── Console/Commands/        vigie:cycle, vigie:synchroniser, vigie:incident
├── Enums/                   Niveau, TypeRessource, TypeEquipement
├── Http/Controllers/        Auth, TableauDeBord, Equipement, Ressource, Alerte, Cycle
├── Http/Requests/           Validation des formulaires (EquipementRequest, RessourceRequest)
├── Jobs/                    LancerCycleSupervision (bouton « Lancer un cycle »)
├── Models/                  Equipement, Ressource, Mesure, Prevision, Alerte, User
├── Notifications/           SaturationPrevue + canal Telegram
├── Services/
│   ├── Prevision/           RegressionLineaire, PredicteurSaturation (calcul pur)
│   ├── Sources/             SourceMetriques (interface), SourceZabbix, SourceSimulation
│   ├── Supervision/         CycleSupervision, CollecteurMesures, ServicePrevision, GestionnaireAlertes
│   └── Zabbix/              ClientZabbix (JSON-RPC), SynchroniseurZabbix
└── View/Components/         Graphique (SVG généré côté serveur)
config/vigie.php             Tous les réglages : fenêtres, seuils, clés Zabbix, profils de simulation
```

## Captures

Sur la vraie maquette, pendant la démo :

| Verdict et actions conseillées | Courbe réelle et tendance prolongée |
|---|---|
| ![Verdict](docs/captures/reel-verdict.jpg) | ![Courbe](docs/captures/reel-courbe.jpg) |

En mode simulation :

| Détail d'une ressource, incident simulé | Équipements |
|---|---|
| ![Ressource](docs/captures/ressource-incident.jpg) | ![Équipements](docs/captures/equipements.jpg) |
