# Vigie — prévision de saturation pour infrastructure réseau

> Projet commun **Génie Logiciel** × **Systèmes et Réseaux**.
> Vigie lit l'historique de **Zabbix**, qui supervise un pare-feu **pfSense** et des serveurs Linux.
> Il calcule la tendance de chaque disque, mémoire et lien WAN, et **prévient l'équipe avant la saturation**,
> au lieu d'alerter une fois le seuil dépassé.

![Tableau de bord](docs/captures/tableau-de-bord.jpg)

## Le principe en une image

```
pfSense ─┐
srv-web ─┼─(SNMPv3 / agents)─► Zabbix ─(API JSON-RPC)─► Vigie ─► tableau de bord
srv-bdd ─┘                     historique                 │        + alertes e-mail / Telegram
                                                          └─ régression linéaire :
                                                             « disque plein le 28/11 vers 14 h »
```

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
| `php artisan test` | Lance les 62 tests automatisés (aussi lancés par GitHub Actions à chaque envoi) |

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

## Brancher la vraie maquette

1. Construire la maquette : [infra/01-maquette-reseau.md](infra/01-maquette-reseau.md)
2. Configurer pfSense (règles, SNMPv3) : [infra/02-pfsense.md](infra/02-pfsense.md)
3. Installer Zabbix, les agents, le jeton d'API : [infra/03-zabbix.md](infra/03-zabbix.md)
4. Dans `.env` : `VIGIE_SOURCE=zabbix`, `ZABBIX_URL`, `ZABBIX_TOKEN`, puis `php artisan vigie:synchroniser`.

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

| Détail d'une ressource, incident simulé | Équipements |
|---|---|
| ![Ressource](docs/captures/ressource-incident.jpg) | ![Équipements](docs/captures/equipements.jpg) |
