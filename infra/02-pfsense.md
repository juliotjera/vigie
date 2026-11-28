# 2. pfSense : pare-feu, règles et SNMP

## Installation

1. Télécharger l'ISO **pfSense CE 2.7.x** (amd64) et créer une VM FreeBSD 64 bits : 1 Go de RAM, 8 Go de disque, 3 cartes réseau (voir [01-maquette-reseau.md](01-maquette-reseau.md)).
2. Installer avec **Auto (UFS)** et un schéma **GPT**, puis redémarrer sans l'ISO. (ZFS demande des réglages en dessous de 8 Go de RAM ; avec 1 Go, UFS est plus adapté.)
3. Dans la console, **1) Assign Interfaces** : WAN = `em0`, LAN = `em1`, OPT1 = `em2`.
4. **2) Set interface IP address** : LAN = `192.168.10.1/24` (sans DHCP), OPT1 = `192.168.20.1/24`.
5. Depuis le PC hôte, ouvrir `https://192.168.10.1` (identifiants par défaut `admin` / `pfsense`) et **changer le mot de passe** dans l'assistant.

Dans l'interface web :

- **Interfaces → LAN** : renommer la description en `ADMIN`.
- **Interfaces → OPT1** : cocher *Enable*, description `SERVEURS`, IPv4 statique `192.168.20.1/24`.
- **System → Advanced → Admin Access** : protocole HTTPS uniquement.

## Règles de pare-feu

pfSense applique les règles **sur l'interface d'entrée**, de haut en bas, et la première qui correspond l'emporte.
Ce qui n'est pas explicitement autorisé est bloqué.

Créer d'abord des **alias** (*Firewall → Aliases*) pour rendre les règles lisibles :

| Alias | Type | Valeur |
|---|---|---|
| `ZABBIX` | Host | 192.168.10.20 |
| `POSTE_ADMIN` | Host | 192.168.10.254 |
| `PORTS_WEB` | Port | 80, 443 |

**Firewall → Rules → ADMIN**

| # | Action | Proto | Source | Destination | Port | Description |
|---|---|---|---|---|---|---|
| 1 | Pass | TCP | ZABBIX | SERVEURS net | 10050 | Zabbix → agents (passif) |
| 2 | Pass | TCP | POSTE_ADMIN | SERVEURS net | 22 | SSH d'administration |
| 3 | Pass | TCP/UDP | ADMIN net | This firewall | 53 | DNS |
| 4 | Pass | any | ADMIN net | any | any | Sortie Internet du réseau ADMIN |

(La règle *Anti-Lockout* garde l'accès à l'interface web de pfSense depuis ADMIN.)

**Firewall → Rules → SERVEURS**

| # | Action | Proto | Source | Destination | Port | Description |
|---|---|---|---|---|---|---|
| 1 | Pass | TCP | SERVEURS net | ZABBIX | 10051 | Agents → Zabbix (actif) |
| 2 | Pass | TCP/UDP | SERVEURS net | This firewall | 53 | DNS |
| 3 | Block | any | SERVEURS net | ADMIN net | any | Isolation : la production ne voit pas l'admin |
| 4 | Pass | TCP | SERVEURS net | any | PORTS_WEB | Mises à jour (apt) |

### Variante sans interface web : `easyrule` en console

Tant que le PC hôte n'est pas sur le réseau ADMIN (carte host-only pas encore en 192.168.10.254), on peut
créer les règles SERVEURS depuis la console pfSense, option **8) Shell** :

```sh
easyrule pass opt1 tcp 192.168.20.0/24 192.168.10.20 10051   # agents → Zabbix
easyrule pass opt1 udp 192.168.20.0/24 192.168.20.1 53       # DNS
easyrule pass opt1 tcp 192.168.20.0/24 any 80                # apt
easyrule pass opt1 tcp 192.168.20.0/24 any 443
easyrule pass opt1 icmp 192.168.20.0/24 any                  # ping (diagnostic)
sync                                                         # écrire la config sur le disque
pfctl -sr | grep em2                                         # contrôle : 5 règles « pass »
```

> Sans `sync`, une coupure brutale du PC peut faire perdre les règles (constaté sur la maquette :
> au redémarrage, OPT1 n'avait plus que le blocage par défaut et srv-web ne joignait plus rien).
> Ces règles ont les adresses en dur ; les reprendre ensuite dans l'interface web avec les alias.

### DNS : résolveur en mode forwarding

Par défaut, le *DNS Resolver* (Unbound) de pfSense interroge lui-même les serveurs racines. Sur un réseau
qui filtre le DNS sortant (réseau d'école, box, VirtualBox NAT), il échoue (`drill deb.debian.org @127.0.0.1`
→ erreur réseau) et aucun serveur ne peut faire `apt update`.

*Services → DNS Resolver* :
- cocher **Enable Forwarding Mode** : Unbound transmet les requêtes au DNS reçu par DHCP sur le WAN ;
- décocher **DNSSEC** si ce DNS amont supprime les signatures (symptôme : l'amont répond `NOERROR`,
  Unbound répond `SERVFAIL`).

Vérification en console (option 8) :

```sh
drill deb.debian.org @127.0.0.1 | grep -E 'rcode|IN.A'   # NOERROR + une adresse
```

Vérifier depuis `srv-web` :

```bash
nc -zv 192.168.10.20 10051   # doit réussir
nc -zv 192.168.10.20 22      # doit échouer (bloqué)
```

## SNMPv3 pour la supervision du pare-feu

Le service SNMP intégré à pfSense (bsnmpd) ne gère que SNMP v1/v2c, dont la communauté circule **en clair**.
On installe donc le paquet **NET-SNMP**, qui gère **SNMPv3** (authentification et chiffrement).

1. **System → Package Manager → Available Packages** → installer `net-snmp`.
2. **Services → SNMP (NET-SNMP)** :
   - *General* : activer, interface d'écoute `ADMIN` uniquement.
   - *Users* : ajouter l'utilisateur `zabbix`
     - Auth : **SHA**, mot de passe d'au moins 8 caractères
     - Privacy : **AES**, mot de passe d'au moins 8 caractères
     - Niveau : **authPriv**, accès en lecture seule.
3. **Firewall → Rules → ADMIN** : ajouter en tête `Pass UDP ZABBIX → This firewall port 161`.

Côté Zabbix, [scripts/ajouter-pfsense.ps1](scripts/ajouter-pfsense.ps1) déclare ensuite l'hôte `pfsense`
(SNMPv3 SHA/AES, modèle *PFSense by SNMP*), donne à Vigie le droit de lire le groupe *Réseau* et crée
l'item WAN calculé ; les phrases secrètes sont saisies au clavier :

```powershell
powershell -ExecutionPolicy Bypass -File infra\scripts\ajouter-pfsense.ps1 -DebitWanMbits 20
```

Test manuel possible depuis `srv-supervision` :

```bash
sudo apt install -y snmp
snmpwalk -v3 -l authPriv -u zabbix -a SHA -A '<mdp-auth>' -x AES -X '<mdp-priv>' 192.168.10.1 sysName
```

## Mesurer l'utilisation du lien WAN

Zabbix lit les compteurs d'octets de l'interface WAN (`em0`) via SNMP. Vigie a besoin d'un **taux en %**.
On crée donc dans Zabbix un **item calculé** qui divise le débit mesuré par le débit de l'abonnement
(voir [03-zabbix.md](03-zabbix.md#item-calculé-pour-le-wan)).

## Pour aller plus loin (perspective)

pfSense peut exposer une API REST grâce au paquet communautaire `pfSense-pkg-RESTAPI`.
Vigie n'en a pas besoin : **Zabbix centralise déjà les métriques de pfSense et garde leur historique**,
ce qui est indispensable pour prévoir. Une évolution possible serait d'utiliser cette API pour
**agir** automatiquement, par exemple limiter le débit d'un hôte quand le WAN va saturer.
