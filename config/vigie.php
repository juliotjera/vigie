<?php

return [

    /*
    | Source des métriques
    | - simulation : données générées (démo sans infrastructure)
    | - zabbix     : API JSON-RPC du serveur Zabbix de la maquette
    */
    'source' => env('VIGIE_SOURCE', 'simulation'),

    // Historique récupéré lors de la toute première collecte d'une ressource
    'historique_initial_jours' => 14,

    // Durée de conservation des mesures et des prévisions (purge quotidienne)
    'retention_jours' => 30,

    'prevision' => [
        // Tendance de fond : régression sur les 7 derniers jours
        'fenetre_fond_jours' => 7,
        // Tendance récente : régression sur les 6 dernières heures (détecte une accélération)
        'fenetre_recente_heures' => (float) env('VIGIE_FENETRE_RECENTE_HEURES', 6),
        // En dessous de ce nombre de mesures, la prévision est « inconnue »
        'mesures_minimum' => 6,
        // Et en dessous de cette durée d'observation (un hôte qui vient d'être ajouté à Zabbix) :
        // quelques heures pour un disque, qui ne fait que se remplir…
        'historique_minimum_heures' => (int) env('VIGIE_HISTORIQUE_MINIMUM_HEURES', 6),
        // …un cycle jour/nuit complet pour la mémoire et le WAN, qui montent et descendent selon l'heure
        'historique_minimum_cyclique_heures' => 24,
        // Niveaux selon le nombre de jours avant saturation
        'jours_critique' => 7,
        'jours_attention' => 30,
    ],

    'zabbix' => [
        'url' => env('ZABBIX_URL', 'http://192.168.10.20/zabbix'),
        'token' => env('ZABBIX_TOKEN'),
        'timeout' => 10,
        // Clés d'items Zabbix reconnues pour chaque type de ressource
        'cles' => [
            'disque' => ['vfs.fs.dependent.size[/,pused]', 'vfs.fs.size[/,pused]'],
            'ram' => ['vm.memory.util', 'vm.memory.utilization'],
            'wan' => ['vigie.wan.utilisation'],
        ],
    ],

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    /*
    | Mode simulation : une mesure toutes les 10 minutes.
    | Chaque profil décrit l'évolution d'une ressource « équipement|libellé » :
    | depart (%) au début de l'historique, croissance (points de % par jour),
    | cycle (amplitude de la variation jour/nuit) et bruit (aléa).
    */
    'simulation' => [
        'pas_minutes' => 10,
        'profils' => [
            'pfsense|Bande passante WAN' => ['depart' => 38, 'croissance' => 1.6, 'cycle' => 12, 'bruit' => 3],
            'pfsense|Mémoire' => ['depart' => 34, 'croissance' => 0.0, 'cycle' => 2, 'bruit' => 1],
            'srv-web|Disque /' => ['depart' => 55, 'croissance' => 2.4, 'cycle' => 0, 'bruit' => 0.4],
            'srv-web|Mémoire' => ['depart' => 47, 'croissance' => 0.1, 'cycle' => 8, 'bruit' => 2],
            'srv-bdd|Disque /' => ['depart' => 40, 'croissance' => 0.5, 'cycle' => 0, 'bruit' => 0.3],
            'srv-bdd|Mémoire' => ['depart' => 60, 'croissance' => 0.9, 'cycle' => 3, 'bruit' => 1],
            'srv-fichiers|Disque /' => ['depart' => 72, 'croissance' => -0.1, 'cycle' => 0, 'bruit' => 0.3],
            'srv-fichiers|Mémoire' => ['depart' => 30, 'croissance' => 0.0, 'cycle' => 5, 'bruit' => 2],
            // La base Zabbix grossit ; l'admin a purgé l'historique il y a 3 jours (chute de 30 points)
            'srv-supervision|Disque /' => ['depart' => 60, 'croissance' => 2.2, 'cycle' => 0, 'bruit' => 0.3, 'nettoyage' => ['jour' => 11, 'baisse' => 30]],
            'srv-supervision|Mémoire' => ['depart' => 55, 'croissance' => 0.05, 'cycle' => 4, 'bruit' => 1.5],
        ],
        'profil_defaut' => ['depart' => 40, 'croissance' => 0.2, 'cycle' => 4, 'bruit' => 2],
    ],
];
