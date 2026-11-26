# 1. Maquette réseau

Partie **Systèmes et Réseaux** : la petite infrastructure d'entreprise que Vigie surveille.
Tout tient sur un seul PC avec VirtualBox (environ 6 Go de RAM pour les VM).

## Schéma

```
                         Internet
                            │
                     (NAT VirtualBox)
                            │ em0 — WAN (DHCP)
                    ┌───────┴────────┐
                    │    pfSense     │  pare-feu / routeur
                    │   CE 2.7.x     │  agent SNMPv3
                    └──┬──────────┬──┘
          em1 — ADMIN  │          │  em2 — SERVEURS
        192.168.10.1   │          │  192.168.20.1
  ┌────────────────────┴──┐    ┌──┴─────────────────────────────────┐
  │ Réseau ADMIN          │    │ Réseau SERVEURS                     │
  │ 192.168.10.0/24       │    │ 192.168.20.0/24                     │
  │ (VirtualBox host-only)│    │ (VirtualBox réseau interne)         │
  │                       │    │                                     │
  │ srv-supervision .20   │    │ srv-web .10   srv-bdd .11           │
  │  Zabbix 7.0 LTS       │    │ srv-fichiers .12                    │
  │                       │    │ (agent Zabbix 2 sur chacun)         │
  │ PC hôte .254          │    └─────────────────────────────────────┘
  │  navigateur + Vigie   │
  └───────────────────────┘
```

Pourquoi deux réseaux ? Le réseau **ADMIN** contient les outils d'administration. Le réseau **SERVEURS**
contient la production. pfSense filtre ce qui passe entre les deux : c'est le principe de
**segmentation**, attendu dans tout réseau d'entreprise.

## Plan d'adressage

| Machine | Rôle | Interface | Adresse IP | Passerelle | OS | RAM |
|---|---|---|---|---|---|---|
| pfsense | Pare-feu / routeur | em0 WAN | DHCP (NAT VirtualBox) | — | pfSense CE 2.7 | 1 Go |
| | | em1 ADMIN | 192.168.10.1/24 | — | | |
| | | em2 SERVEURS | 192.168.20.1/24 | — | | |
| srv-supervision | Zabbix server + frontend | enp0s3 | 192.168.10.20/24 | 192.168.10.1 | Ubuntu Server 24.04 | 2 Go |
| srv-web | Serveur web (Nginx) | enp0s3 | 192.168.20.10/24 | 192.168.20.1 | Ubuntu Server 24.04 | 1 Go |
| srv-bdd | Base de données (MariaDB) | enp0s3 | 192.168.20.11/24 | 192.168.20.1 | Ubuntu Server 24.04 | 1 Go |
| srv-fichiers | Partages (Samba) | enp0s3 | 192.168.20.12/24 | 192.168.20.1 | Ubuntu Server 24.04 | 1 Go |
| PC hôte | Poste admin + Vigie | vboxnet0 | 192.168.10.254/24 | — | Windows | — |

> Avec peu de RAM, `srv-bdd` et `srv-fichiers` sont facultatifs. Deux serveurs suffisent pour la démo.

DNS : pfSense sert de résolveur (Unbound) pour les deux réseaux. Les serveurs utilisent leur passerelle comme DNS.

## Réseaux VirtualBox

1. **Fichier → Outils → Gestionnaire de réseau** → créer un réseau *host-only* `vboxnet0` :
   adresse de l'hôte `192.168.10.254/24`, **serveur DHCP désactivé** (c'est pfSense qui gère le réseau).
2. Les VM du réseau SERVEURS utilisent un **réseau interne** nommé `intnet-serveurs`.
3. VM pfSense, trois cartes : Carte 1 = NAT (WAN), Carte 2 = host-only `vboxnet0` (ADMIN), Carte 3 = réseau interne `intnet-serveurs`.

Le PC hôte est sur le réseau ADMIN : il ouvre l'interface Zabbix (`http://192.168.10.20/zabbix`) et
Vigie interroge l'API Zabbix directement.

## Configuration IP d'un serveur Ubuntu (netplan)

`/etc/netplan/50-cloud-init.yaml` sur `srv-web` :

```yaml
network:
  version: 2
  ethernets:
    enp0s3:
      dhcp4: false
      addresses: [192.168.20.10/24]
      routes:
        - to: default
          via: 192.168.20.1
      nameservers:
        addresses: [192.168.20.1]
```

```bash
sudo netplan apply
ping -c 2 192.168.20.1      # passerelle pfSense
ping -c 2 192.168.10.20     # serveur Zabbix (autorisé par la règle pfSense 10051)
```

## Matrice des flux

Tout est interdit par défaut. Seuls ces flux sont ouverts (règles détaillées dans [02-pfsense.md](02-pfsense.md)) :

| Source | Destination | Port | Pourquoi |
|---|---|---|---|
| srv-supervision 192.168.10.20 | réseau SERVEURS | TCP 10050 | Zabbix interroge les agents (mode passif) |
| réseau SERVEURS | srv-supervision | TCP 10051 | Les agents envoient leurs données (mode actif) |
| srv-supervision | pfSense 192.168.10.1 | UDP 161 | Lecture SNMPv3 du pare-feu |
| PC hôte 192.168.10.254 | srv-supervision | TCP 80/443 | Interface et API Zabbix |
| PC hôte | réseau SERVEURS | TCP 22 | Administration SSH |
| réseau SERVEURS | Internet | TCP 80/443, UDP 53 | Mises à jour des paquets |
