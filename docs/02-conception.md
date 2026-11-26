# 2. Conception

## 2.1 Architecture générale

```
┌───────────────────────────── Vigie (Laravel) ─────────────────────────────┐
│                                                                           │
│  Présentation      Contrôleurs + vues Blade (tableau de bord, détail,     │
│                    alertes, administration) — composant Graphique SVG     │
│        │                                                                  │
│  Application       CycleSupervision ── CollecteurMesures ──┐              │
│                          │                                 │              │
│                    ServicePrevision ── GestionnaireAlertes ─┼─► Notifications
│                          │                                 │   (mail, Telegram)
│  Domaine           PredicteurSaturation, RegressionLineaire │              │
│                    (calcul pur, sans base ni framework)     │              │
│                                                             ▼              │
│  Accès externe     «interface» SourceMetriques                             │
│                      ├── SourceZabbix ── ClientZabbix ──────────► API JSON-RPC Zabbix
│                      └── SourceSimulation (démo, tests)                    │
│                                                                           │
│  Données           Eloquent : Equipement, Ressource, Mesure, Prevision,   │
│                    Alerte, User  ───────────────────────────► MySQL / SQLite
└───────────────────────────────────────────────────────────────────────────┘
   Déclencheurs : planificateur (vigie:cycle toutes les 10 min), bouton admin (job en file d'attente)
```

Diagramme de déploiement : [uml/deploiement.puml](uml/deploiement.puml).

## 2.2 Choix de conception

| Choix | Justification |
|---|---|
| **Patron Stratégie** pour la source de métriques (`SourceMetriques`) | Le reste de l'application ignore d'où viennent les mesures. On passe de la simulation à Zabbix en changeant une ligne du `.env` (`VIGIE_SOURCE`), et les tests n'ont besoin d'aucune infrastructure. Le choix est fait dans `AppServiceProvider` (injection de dépendances). |
| **Couche de services** | Les contrôleurs restent minces. La même logique sert à la commande CLI, au job et à la démo. |
| **Calcul pur** dans `PredicteurSaturation` et `RegressionLineaire` | Ces classes ne touchent ni la base ni le framework : elles sont testables unitairement avec des données construites à la main. |
| **Objets-valeurs immuables** (`ResultatRegression`, `ResultatPrevision`, `readonly`) | Un résultat de calcul ne peut pas être modifié par erreur après coup. |
| **Enums PHP** (`Niveau`, `TypeRessource`, `TypeEquipement`) | Plus de chaînes magiques ; les libellés et règles (gravité, seuil par défaut, ressource cumulative) sont regroupés au même endroit. |
| **Vigie lit Zabbix, pas pfSense directement** | Zabbix supervise déjà pfSense (SNMP) **et conserve l'historique** indispensable à une prévision. Une seule API à intégrer, un seul jeton à protéger. |
| **Graphique SVG calculé côté serveur** | Pas de bibliothèque JavaScript ni de CDN, ce qui fonctionne dans une maquette isolée d'Internet. |
| **Historisation des prévisions** | Chaque cycle crée une prévision : on garde la trace de l'évolution, et les alertes pointent vers le calcul qui les a déclenchées. |

## 2.3 Modèle de données

```mermaid
erDiagram
    EQUIPEMENT ||--o{ RESSOURCE : "possède"
    RESSOURCE ||--o{ MESURE : "est mesurée par"
    RESSOURCE ||--o{ PREVISION : "fait l'objet de"
    RESSOURCE ||--o{ ALERTE : "déclenche"
    PREVISION ||--o{ ALERTE : "est à l'origine de"
    USER |o--o{ ALERTE : "acquitte"

    EQUIPEMENT { bigint id PK
        string nom UK
        string type "pare-feu | serveur | switch"
        string adresse_ip
        string zabbix_hostid UK
        bool actif }
    RESSOURCE { bigint id PK
        bigint equipement_id FK
        string type "disque | ram | wan"
        string libelle
        string zabbix_itemid
        tinyint seuil "en %"
        timestamp derniere_collecte_le }
    MESURE { bigint id PK
        bigint ressource_id FK
        timestamp mesuree_le "unique avec ressource_id"
        decimal valeur "en %" }
    PREVISION { bigint id PK
        bigint ressource_id FK
        string niveau "ok | attention | critique | inconnu"
        string tendance "fond | recente"
        decimal valeur_actuelle
        double pente_par_jour
        double ordonnee
        decimal fiabilite "R²"
        timestamp saturation_prevue_le
        timestamp calculee_le }
    ALERTE { bigint id PK
        bigint ressource_id FK
        bigint prevision_id FK
        string niveau
        string message
        bigint acquittee_par FK
        timestamp acquittee_le }
    USER { bigint id PK
        string email UK
        string role "admin | lecteur" }
```

Diagramme de classes complet : [uml/classes.puml](uml/classes.puml).

## 2.4 Cycle de supervision (séquence)

```mermaid
sequenceDiagram
    autonumber
    participant P as Planificateur
    participant C as CycleSupervision
    participant Col as CollecteurMesures
    participant S as SourceMetriques (Zabbix)
    participant SP as ServicePrevision
    participant Pr as PredicteurSaturation
    participant GA as GestionnaireAlertes
    participant N as Notifications

    P->>C: vigie:cycle (toutes les 10 min)
    loop chaque ressource surveillée
        C->>Col: collecter(ressource)
        Col->>S: mesures(depuis dernière collecte, maintenant)
        S-->>Col: [date, valeur %]...
        Col->>Col: insertOrIgnore (pas de doublon)
        C->>SP: calculer(ressource)
        SP->>Pr: prevoir(mesures 7 j, seuil)
        Pr-->>SP: niveau, pente, date de saturation, R²
        SP->>SP: enregistrer la Prevision
        SP->>GA: verifier(nouvelle, précédente)
        alt le niveau s'aggrave et aucune alerte active
            GA->>GA: créer l'Alerte
            GA->>N: e-mail aux admins + Telegram
        end
    end
    C->>C: mémoriser le résumé du cycle (cache)
```

Version PlantUML : [uml/sequence-cycle.puml](uml/sequence-cycle.puml).

## 2.5 Règles métier

**Prévision** (détail dans [04-prevision.md](04-prevision.md)) :

1. Moins de 6 mesures : niveau *inconnu*.
2. Valeur actuelle ≥ seuil : *critique* immédiat.
3. Tendance de fond = régression sur 7 jours. Tendance récente = régression sur 6 h, retenue
   seulement pour un disque et si elle est au moins **2 fois plus raide** (accélération).
4. La date de saturation retenue est la plus proche. Moins de 7 jours : *critique*. Moins de 30 jours : *attention*. Sinon *normal*.

**Alertes** :

1. On alerte seulement quand le niveau **s'aggrave** (normal → attention, attention → critique).
2. Pas de nouvelle alerte tant qu'une alerte de gravité égale ou supérieure n'est pas acquittée,
   ce qui évite le « clignotement » d'une valeur proche d'une limite.

## 2.6 Sécurité applicative

| Menace | Contre-mesure |
|---|---|
| Accès non autorisé | Middleware `auth` sur toutes les pages ; `can:administrer` sur toute écriture ; `FormRequest::authorize()` |
| Force brute | `throttle:5,1` sur la connexion |
| Fixation de session | `session()->regenerate()` après connexion, `invalidate()` à la déconnexion |
| CSRF | Jeton `@csrf` sur tous les formulaires |
| Injection SQL | Requêtes Eloquent/Query Builder paramétrées |
| XSS | Échappement Blade `{{ }}` partout |
| Fuite du jeton Zabbix | Variable d'environnement, compte API dédié limité à 3 méthodes en lecture |
