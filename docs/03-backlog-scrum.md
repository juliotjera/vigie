# 3. Backlog produit et organisation SCRUM

## Vision produit

> **Pour** les équipes d'exploitation de petites structures **qui** subissent les saturations de disque,
> de mémoire ou de bande passante, **Vigie est** un outil de maintenance prédictive **qui** annonce la date
> de saturation de chaque ressource à partir de l'historique Zabbix. **Contrairement aux** alertes à seuil
> classiques, **Vigie** prévient l'équipe plusieurs jours avant l'incident.

## Rôles

| Rôle SCRUM | Responsabilité dans le projet |
|---|---|
| Product Owner | Priorise le backlog, valide les critères d'acceptation |
| Scrum Master | Anime les cérémonies, lève les obstacles (accès aux VM, réseau) |
| Équipe de développement | Infrastructure (SR) et application (GL) |

## Epics

| Epic | Description |
|---|---|
| E1 — Infrastructure | Maquette réseau, pfSense, Zabbix, agents |
| E2 — Collecte | Accès à l'API Zabbix, synchronisation, stockage des mesures |
| E3 — Prévision | Régression, niveaux, historisation |
| E4 — Restitution | Tableau de bord, détail, graphiques |
| E5 — Alertes | Création, notifications, acquittement |
| E6 — Administration et sécurité | Authentification, rôles, gestion des équipements |

## User stories

Estimation en points (suite de Fibonacci).

| ID | Epic | User story | Critères d'acceptation | Pts | Sprint |
|---|---|---|---|---|---|
| US01 | E1 | En tant qu'admin réseau, je veux une maquette segmentée (ADMIN / SERVEURS) derrière pfSense pour reproduire un réseau d'entreprise | Plan d'adressage appliqué ; flux non autorisés bloqués (test `nc`) | 8 | 1 |
| US02 | E1 | En tant qu'admin réseau, je veux superviser serveurs et pare-feu dans Zabbix | Agents et SNMPv3 opérationnels ; *Latest data* alimenté | 8 | 1 |
| US03 | E6 | En tant qu'utilisateur, je veux me connecter pour accéder à Vigie | Connexion et déconnexion ; erreur claire si identifiants faux ; 5 essais par minute | 3 | 1 |
| US04 | E2 | En tant que développeur, je veux une source de mesures simulée pour travailler sans la maquette | `VIGIE_SOURCE=simulation` ; 14 jours générés ; données déterministes | 5 | 1 |
| US05 | E2 | En tant qu'admin, je veux importer les hôtes et items de Zabbix en une commande | `vigie:synchroniser` ; relançable sans doublon ; jeton invalide = message d'erreur | 5 | 2 |
| US06 | E2 | En tant que système, je veux collecter les nouvelles mesures toutes les 10 minutes | Collecte incrémentale et idempotente ; une erreur Zabbix n'arrête pas le cycle | 5 | 2 |
| US07 | E3 | En tant qu'admin, je veux connaître la date de saturation prévue de chaque ressource | Régression sur 7 jours ; niveaux à 7 et 30 jours ; prévision historisée | 8 | 2 |
| US08 | E3 | En tant qu'admin, je veux qu'une accélération brutale soit détectée | Tendance 6 h, retenue si au moins 2 fois plus raide, disques uniquement | 3 | 2 |
| US09 | E4 | En tant que technicien, je veux un tableau de bord trié par urgence | Compteurs par niveau ; tri gravité puis date ; jauge avec repère de seuil | 5 | 2 |
| US10 | E4 | En tant que technicien, je veux voir la courbe et la tendance prolongée d'une ressource | Graphique 7 jours, seuil, projection, point de saturation, formule expliquée | 5 | 3 |
| US11 | E5 | En tant qu'admin, je veux être alerté par e-mail et Telegram quand une ressource s'aggrave | Alerte seulement si aggravation ; pas de doublon tant que non acquittée | 5 | 3 |
| US12 | E5 | En tant qu'admin, je veux acquitter une alerte | Nom et date d'acquittement enregistrés ; réservé aux admins | 2 | 3 |
| US13 | E6 | En tant qu'admin, je veux gérer équipements, ressources et seuils | CRUD avec validation ; lecteur bloqué (403) | 5 | 3 |
| US14 | E3 | En tant que présentateur, je veux simuler un incident pendant la démo | `vigie:incident` et script `remplir-disque.sh` | 3 | 3 |

### Sprint 4 : exploitation et qualité (ajouté après la première démo)

| ID | Epic | User story | Critères d'acceptation | Pts |
|---|---|---|---|---|
| US15 | E6 | En tant qu'admin, je veux gérer les comptes de l'équipe | Création, rôle, désactivation ; mot de passe fort ; un admin ne peut pas se retirer ses droits ; compte désactivé déconnecté | 5 |
| US16 | E5 | En tant qu'admin, je veux suspendre les alertes pendant une maintenance | Durée et motif ; prévisions maintenues ; problème signalé à la fin si toujours présent | 3 |
| US17 | E5 | En tant que technicien, je veux savoir quoi faire quand une alerte arrive | Vérifications et commandes par type de ressource, sur la page, dans l'e-mail et dans Telegram | 2 |
| US18 | E3 | En tant qu'admin, je veux que le nettoyage d'un disque ne fausse pas la prévision | Chute d'au moins 10 points détectée ; tendance recalculée sur les mesures suivantes | 3 |
| US19 | E3 | En tant que jury ou responsable, je veux savoir si les prévisions sont justes | Validation glissante sur l'historique ; écart moyen à 24 h et 72 h par ressource | 5 |
| US20 | E6 | En tant que responsable, je veux savoir qui a changé quoi | Journal non modifiable : connexions, seuils, équipements, maintenances, alertes, comptes | 3 |
| US21 | E4 | En tant que responsable, je veux un rapport de la semaine | Page imprimable en PDF : ressources à traiter, alertes, délai de prise en charge, changements | 3 |
| US22 | E2 | En tant qu'intégrateur, je veux lire les prévisions depuis un autre outil | API REST en lecture, jeton Sanctum, 60 requêtes par minute | 3 |
| US23 | E4 | En tant que technicien d'astreinte, je veux un thème sombre | Suit le système, bascule manuelle mémorisée, contrastes AA | 1 |

**Total : 70 points sur 3 sprints, puis 28 points au sprint 4.** Les tests automatisés passent de 40 à 62,
et l'intégration continue (GitHub Actions) les lance à chaque envoi.

## Planification

| Sprint | Objectif | User stories | Points |
|---|---|---|---|
| Sprint 1 (1 semaine) | « L'infrastructure tourne et l'application démarre » | US01, US02, US03, US04 | 24 |
| Sprint 2 (1 semaine) | « Vigie calcule des prévisions sur de vraies données » | US05 à US09 | 26 |
| Sprint 3 (1 semaine) | « Vigie prévient l'équipe, prêt pour la démo » | US10 à US14 | 20 |

## Définition de « Terminé »

Une user story est terminée quand :

- le code est versionné dans Git avec un message de commit explicite ;
- les critères d'acceptation sont vérifiés par au moins un **test automatisé** (`php artisan test` au vert) ;
- l'interface est en français et la fonctionnalité est utilisable par le rôle concerné uniquement ;
- la documentation (ce dossier ou `infra/`) est mise à jour ;
- la fonctionnalité a été montrée au Product Owner.

## Cérémonies

| Cérémonie | Quand | Durée |
|---|---|---|
| Sprint planning | Début de sprint | 1 h |
| Daily scrum | Chaque jour de travail | 10 min |
| Sprint review | Fin de sprint (démo) | 30 min |
| Rétrospective | Après la review | 30 min |

> Les comptes rendus de daily, de review et de rétrospective doivent venir de l'équipe : ils ne sont pas
> pré-remplis ici.

## Traçabilité user stories / code / tests

| US | Code principal | Tests |
|---|---|---|
| US03 | `AuthController`, `routes/web.php` | `InterfaceTest::test_connexion_et_deconnexion`, `test_mauvais_mot_de_passe` |
| US04 | `SourceSimulation`, `config/vigie.php` | `CycleSupervisionTest::test_la_premiere_collecte_…` |
| US05 | `SynchroniseurZabbix`, `ClientZabbix` | `ZabbixTest::test_la_synchronisation_…` |
| US06 | `CollecteurMesures`, `CycleSupervision` | `CycleSupervisionTest::test_la_premiere_collecte_…` |
| US07 | `PredicteurSaturation`, `RegressionLineaire`, `ServicePrevision` | `PredicteurSaturationTest`, `RegressionLineaireTest` |
| US08 | `PredicteurSaturation` | `test_la_tendance_recente_detecte_une_acceleration_sur_un_disque` |
| US09–10 | `TableauDeBordController`, `Graphique` | `InterfaceTest::test_toutes_les_pages_…` |
| US11 | `GestionnaireAlertes`, `SaturationPrevue`, `CanalTelegram` | `CycleSupervisionTest` (alertes, Telegram) |
| US12 | `AlerteController::acquitter` | `InterfaceTest::test_un_admin_acquitte_une_alerte` |
| US13 | `EquipementController`, `RessourceController`, Form Requests | `InterfaceTest::test_un_lecteur_ne_peut_pas_administrer`, `test_validation_…` |
| US14 | `IncidentCommand` | `CycleSupervisionTest::test_la_commande_incident_…` |
