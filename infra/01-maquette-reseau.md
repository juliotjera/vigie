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
| srv-supervision | Zabbix server + frontend | enp0s3 | 192.168.10.20/24 | 192.168.10.1 | Debian 13 | 2 Go |
| srv-web | Serveur web (Nginx) | enp0s3 | 192.168.20.10/24 | 192.168.20.1 | Debian 13 | 1 Go |
| srv-bdd | Base de données (MariaDB) | enp0s3 | 192.168.20.11/24 | 192.168.20.1 | Debian 13 | 1 Go |
| srv-fichiers | Partages (Samba) | enp0s3 | 192.168.20.12/24 | 192.168.20.1 | Debian 13 | 1 Go |
| PC hôte | Poste admin + Vigie | vboxnet0 | 192.168.10.254/24 | — | Windows | — |

> Avec peu de RAM, `srv-bdd` et `srv-fichiers` sont facultatifs. Deux serveurs suffisent pour la démo.

DNS : pfSense sert de résolveur (Unbound) pour les deux réseaux. Les serveurs utilisent leur passerelle comme DNS.

## Réseaux VirtualBox

1. La carte **host-only** de VirtualBox (`VirtualBox Host-Only Ethernet Adapter` sous Windows) passe en
   `192.168.10.254/24`, **serveur DHCP désactivé** (c'est pfSense qui gère le réseau). Dans un PowerShell administrateur :
   `& 'C:\Program Files\Oracle\VirtualBox\VBoxManage.exe' hostonlyif ipconfig 'VirtualBox Host-Only Ethernet Adapter' --ip 192.168.10.254 --netmask 255.255.255.0`
2. Les VM du réseau SERVEURS utilisent un **réseau interne** nommé `intnet-serveurs`.
3. VM pfSense, trois cartes : Carte 1 = NAT (WAN), Carte 2 = host-only (ADMIN), Carte 3 = réseau interne `intnet-serveurs`.

Le PC hôte est sur le réseau ADMIN : il ouvre l'interface Zabbix (`http://192.168.10.20/zabbix`) et
Vigie interroge l'API Zabbix directement.

## Créer les VM : un seul Debian installé, puis cloné

Pourquoi Debian 13 « netinst » plutôt qu'Ubuntu Server : l'image fait 795 Mo au lieu de 3,8 Go, et un seul
système est installé puis **cloné** dans VirtualBox. Avec une connexion lente, on télécharge donc environ
trois fois moins, pour les mêmes outils (`apt`, `systemd`, paquets Zabbix officiels pour Debian 13).

**Étape 1** : créer pfSense et le modèle Debian, depuis `infra/scripts` :

```powershell
.\creer-maquette.ps1 -IsoPfsense D:\ISO\pfSense-CE-2.7.2-RELEASE-amd64.iso -IsoDebian D:\ISO\debian-13.8.0-amd64-netinst.iso
```

**Installer debian-modele** (carte NAT, donc accès Internet pendant l'installation) :

| Écran de l'installateur | Choix |
|---|---|
| Langue, pays, clavier | Français, Madagascar, Français |
| Nom de machine | `debian-modele` |
| Mot de passe root | **Laisser vide** : le compte créé ensuite reçoit alors `sudo` |
| Utilisateur | Nom complet « Administrateur », identifiant `vigie` (`admin` est réservé par Debian 13), mot de passe solide |
| Partitionnement | Assisté, disque entier, tout dans une seule partition |
| Miroir | Un miroir proche (France ou Madagascar si proposé) |
| Logiciels | **Uniquement** « serveur SSH » et « utilitaires usuels du système » (décocher l'environnement de bureau) |

Une fois installé : `sudo apt update && sudo apt upgrade -y`, puis `sudo poweroff`.

**Étape 2** : cloner le modèle pour chaque serveur, sans rien retélécharger :

```powershell
.\creer-maquette.ps1 -Cloner
```

**Sur chaque clone**, lancer [scripts/preparer-clone.sh](scripts/preparer-clone.sh) depuis le CD de scripts
(`sudo mount /dev/sr0 /mnt`). Il change le nom, régénère les identifiants uniques (machine-id, clés SSH)
et fixe l'adresse IP :

```bash
sudo bash /mnt/preparer-clone.sh srv-supervision 192.168.10.20/24 192.168.10.1
sudo bash /mnt/preparer-clone.sh srv-web 192.168.20.10/24 192.168.20.1
```

Vérifier ensuite depuis `srv-web` :

```bash
ping -c 2 192.168.20.1      # passerelle pfSense (règle ICMP sur SERVEURS)
ping -c 2 1.1.1.1           # sortie Internet via le NAT de pfSense
getent hosts deb.debian.org # DNS : résolu par pfSense
```

En cas d'échec :

| Symptôme | Cause | Remède |
|---|---|---|
| `ping 192.168.20.1` échoue alors que `ip neigh` montre pfSense `REACHABLE` | aucune règle « pass » sur OPT1 | recréer les règles ([02-pfsense.md](02-pfsense.md), variante `easyrule`) |
| ping 1.1.1.1 réussit, `getent hosts` ne renvoie rien | `/etc/resolv.conf` vidé par dhcpcd (« Generated by dhcpcd ») | les scripts d'installation remettent pfSense comme DNS ; `preparer-clone.sh` corrigé |
| `apt-get update` : « cdrom … n'a pas de fichier Release » | le CD d'installation reste dans les sources APT | idem, les scripts commentent la ligne `deb cdrom:` |
| mot de passe refusé, commandes « introuvables » en majuscules | Caps Lock actif dans la VM | appuyer sur Verr. Maj. dans la fenêtre de la VM |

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
