# 1. Cahier des charges — Vigie

## 1.1 Contexte

Une PME exploite un petit réseau : un pare-feu **pfSense** et quelques serveurs Linux (web, base de données,
fichiers). Le service informatique les supervise avec **Zabbix**, qui déclenche une alerte quand un seuil
est **déjà** dépassé (« disque plein à 95 % »).

À ce moment-là, il est souvent trop tard : le service est déjà ralenti ou arrêté, et l'équipe intervient
dans l'urgence.

## 1.2 Problématique

> Comment prévenir l'équipe **avant** qu'une ressource soit saturée, en exploitant l'historique que
> Zabbix collecte déjà ?

## 1.3 Objectifs

| # | Objectif | Indicateur de réussite |
|---|---|---|
| O1 | Prévoir la date de saturation des disques, de la mémoire et du lien WAN | Une date estimée par ressource, recalculée toutes les 10 min |
| O2 | Classer les ressources par urgence | Niveaux Normal / Attention (< 30 j) / Critique (< 7 j) |
| O3 | Alerter l'équipe sans l'inonder de messages | Une seule alerte par aggravation, jusqu'à acquittement |
| O4 | Rester indépendant de l'infrastructure pour développer et faire une démo | Mode simulation activable dans le `.env` |

## 1.4 Périmètre

**Inclus** : lecture des métriques via l'API Zabbix ; prévision par régression linéaire ; tableau de bord ;
alertes par e-mail et Telegram ; gestion des équipements et ressources ; deux rôles (admin, lecteur).

**Exclus (perspectives)** : actions automatiques sur pfSense ; modèles saisonniers ou d'apprentissage
automatique ; détection d'anomalies ; application mobile.

## 1.5 Acteurs

| Acteur | Type | Description |
|---|---|---|
| Administrateur réseau | Humain | Configure les équipements, lance des cycles, acquitte les alertes |
| Technicien (lecteur) | Humain | Consulte le tableau de bord et les alertes |
| Zabbix | Système externe | Fournit les hôtes, les items et l'historique des mesures (API JSON-RPC) |
| Planificateur | Système (cron) | Déclenche un cycle de supervision toutes les 10 minutes |
| Telegram / serveur SMTP | Systèmes externes | Acheminent les notifications |

Diagramme de cas d'utilisation : [uml/cas-utilisation.puml](uml/cas-utilisation.puml).

## 1.6 Besoins fonctionnels

| Réf. | Besoin | Acteur | Priorité |
|---|---|---|---|
| BF01 | S'authentifier par e-mail et mot de passe | Tous | Indispensable |
| BF02 | Importer automatiquement les hôtes et items depuis Zabbix | Admin | Indispensable |
| BF03 | Collecter périodiquement les nouvelles mesures | Planificateur | Indispensable |
| BF04 | Calculer pour chaque ressource la tendance, la date de saturation et le niveau d'urgence | Planificateur | Indispensable |
| BF05 | Afficher un tableau de bord trié par urgence | Tous | Indispensable |
| BF06 | Afficher le détail d'une ressource : courbe, tendance prolongée, explication du calcul | Tous | Indispensable |
| BF07 | Créer une alerte quand le niveau s'aggrave, et notifier par e-mail et Telegram | Planificateur | Indispensable |
| BF08 | Acquitter une alerte | Admin | Important |
| BF09 | Ajouter, modifier ou supprimer un équipement ou une ressource, et régler son seuil | Admin | Important |
| BF10 | Lancer un cycle manuellement depuis l'interface | Admin | Utile |
| BF11 | Simuler un incident pour la démonstration | Admin (CLI) | Utile |
| BF12 | Gérer les comptes de l'équipe (création, rôle, désactivation) | Admin | Indispensable |
| BF13 | Suspendre les alertes d'une ressource pendant une maintenance planifiée | Admin | Important |
| BF14 | Indiquer, pour chaque alerte, les premières vérifications à faire | Système | Important |
| BF15 | Ignorer l'historique antérieur à un nettoyage du disque | Système | Important |
| BF16 | Mesurer la fiabilité réelle des prévisions sur l'historique | Tous | Important |
| BF17 | Tracer toutes les actions dans un journal non modifiable | Admin | Important |
| BF18 | Produire un rapport hebdomadaire imprimable | Tous | Utile |
| BF19 | Exposer les prévisions par une API REST authentifiée par jeton | Système externe | Utile |

## 1.7 Besoins non fonctionnels

| Catégorie | Exigence |
|---|---|
| Sécurité | Mots de passe hachés (bcrypt), sessions régénérées à la connexion, protection CSRF, limitation à 5 tentatives de connexion par minute |
| Sécurité | Contrôle d'accès par rôle côté serveur (Gate `administrer`) et pas seulement en masquant les boutons |
| Sécurité | Jeton d'API Zabbix dédié, **limité aux méthodes `host.get`, `item.get`, `history.get`**, stocké dans le `.env` (jamais dans le code) |
| Sécurité réseau | Flux filtrés par pfSense, SNMPv3 chiffré, PSK possible entre agents et serveur |
| Fiabilité | Collecte idempotente (index unique : une mesure n'est jamais enregistrée deux fois) ; une ressource en erreur ne bloque pas les autres |
| Fiabilité | Une panne de Telegram n'interrompt pas le cycle |
| Performance | Collecte incrémentale (seules les nouvelles mesures sont demandées) ; graphique limité à 180 points quel que soit l'historique |
| Maintenabilité | Couches séparées (contrôleurs / services / sources), patron Stratégie pour la source, tests automatisés |
| Exploitabilité | Purge automatique des données de plus de 30 jours |
| Ergonomie | Interface en français, code couleur constant (vert / orange / rouge), utilisable sur mobile |
| Transparence | Chaque prévision affiche sa formule et son coefficient R², pas de « boîte noire » |

## 1.8 Contraintes

- Application : PHP 8.3+, Laravel 13, MySQL/MariaDB (SQLite accepté pour le développement).
- Infrastructure : VirtualBox, pfSense CE 2.7, Ubuntu Server 24.04, Zabbix 7.0 LTS.
- Aucune dépendance JavaScript ou CDN : l'interface doit fonctionner hors ligne dans la maquette.

## 1.9 Livrables

1. Code source versionné (Git) avec tests automatisés.
2. Documentation : ce cahier des charges, la conception (UML), le backlog SCRUM, la note sur la prévision.
3. Dossier d'infrastructure : plan d'adressage, configuration pfSense et Zabbix, scripts.
4. Démonstration ([05-scenario-demo.md](05-scenario-demo.md)).
