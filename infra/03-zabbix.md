# 3. Zabbix : supervision et API pour Vigie

## Installation du serveur (srv-supervision, Debian 13)

Le script [scripts/installer-zabbix.sh](scripts/installer-zabbix.sh) installe Zabbix 7.0 LTS avec MariaDB, Apache et PHP :

Les scripts arrivent dans les VM par un petit CD virtuel (`D:\ISO\vigie-scripts-2.iso`, créé avec
[scripts/creer-iso-scripts.ps1](scripts/creer-iso-scripts.ps1)), déjà inséré par `creer-maquette.ps1 -Cloner` :

```bash
sudo mount /dev/sr0 /mnt
sudo bash /mnt/installer-zabbix.sh
```

Le script génère lui-même le mot de passe de la base (rangé dans `/root/zabbix-bdd.txt`, lisible par root seul)
et configure directement l'interface web : il n'y a pas d'assistant à remplir.
Ouvrir ensuite `http://192.168.10.20/zabbix`. Connexion par défaut : `Admin` / `zabbix`.
**Changer ce mot de passe immédiatement.**

## Agents sur les serveurs

Sur chaque serveur Debian (srv-web, srv-bdd, srv-fichiers) :

```bash
sudo bash installer-agent.sh            # agent Zabbix 2, mode passif et actif
sudo bash installer-agent.sh --psk      # option : chiffrement TLS par clé partagée (PSK)
```

Avec `--psk`, le script affiche l'identité et la clé PSK à saisir dans l'onglet *Encryption* de l'hôte dans Zabbix.

## Déclarer les hôtes

*Data collection → Hosts → Create host*

| Hôte | Groupe | Interface | Modèle |
|---|---|---|---|
| `srv-web`, `srv-bdd`, `srv-fichiers` | Serveurs Linux | Agent 192.168.20.x:10050 | **Linux by Zabbix agent** |
| `srv-supervision` | Serveurs Linux | Agent 127.0.0.1:10050 | **Linux by Zabbix agent** |
| `pfsense` | Réseau | SNMP 192.168.10.1:161, **SNMPv3 authPriv** (SHA/AES, utilisateur `zabbix`) | **PFSense by SNMP** |

Le **nom d'hôte** dans Zabbix devient le nom de l'équipement dans Vigie. Un hôte dont le nom contient
`pfsense` est classé « pare-feu ».

Au bout de quelques minutes, *Monitoring → Latest data* doit afficher les valeurs.

## Items lus par Vigie

Vigie ne lit que les items dont la clé figure dans `config/vigie.php` (`zabbix.cles`) :

| Type | Clé Zabbix | Fourni par |
|---|---|---|
| Disque | `vfs.fs.dependent.size[/,pused]` | modèle *Linux by Zabbix agent* (% utilisé de `/`) |
| Mémoire | `vm.memory.util` (ou `vm.memory.utilization`) | modèle *Linux by Zabbix agent* (Zabbix 7.0 : `vm.memory.util`) |
| WAN | `vigie.wan.utilisation` | item calculé, à créer (ci-dessous) |

> Le modèle *PFSense by SNMP* (Zabbix 7.0) ne fournit ni mémoire ni disque : pour Vigie, pfSense apporte le WAN.
> Ses items propres au pare-feu (table d'états, paquets bloqués) viennent de la MIB BEGEMOT-PF du SNMP intégré ;
> avec NET-SNMP (nécessaire pour SNMPv3), certains restent « non supportés ». Choix assumé : chiffrement d'abord.

### Item calculé pour le WAN

[scripts/ajouter-pfsense.ps1](scripts/ajouter-pfsense.ps1) le crée automatiquement : il déclenche la découverte
des interfaces, retrouve les items de `em0` et écrit la formule. Version manuelle :

Sur l'hôte `pfsense` : *Items → Create item*

- **Nom** : Utilisation du lien WAN
- **Type** : Calculated
- **Clé** : `vigie.wan.utilisation`
- **Formule** (abonnement de 20 Mbit/s) :
  ```
  100 * max(last(//net.if.in[1]), last(//net.if.out[1])) / 20000000
  ```
  `net.if.in[1]` et `net.if.out[1]` sont les débits en bit/s de l'interface « em0() » découverte par le modèle
  (1 = son index SNMP, à vérifier dans *Latest data*)
  et `20000000` par le débit réel de l'abonnement en bit/s.
- **Type d'information** : Numeric (float). **Unités** : `%`. **Intervalle** : `1m`.

### Durée d'historique

Vigie récupère 14 jours d'historique à la première synchronisation et calcule ses tendances sur 7 jours.
Vérifier que les items gardent au moins **14 jours** d'historique (*History storage period*, 31 j par défaut).

## Compte et jeton d'API pour Vigie (moindre privilège)

Vigie n'a besoin que de **lire**. On lui crée un compte dédié, limité à trois méthodes d'API.

### Version automatisée

Depuis le PC hôte, [scripts/configurer-zabbix.ps1](scripts/configurer-zabbix.ps1) fait tout par l'API :
il déclare `srv-web` et `srv-supervision` dans le groupe *Serveurs Linux*, crée le rôle, le groupe, le
compte `vigie-api` et un jeton valable un an. Il vérifie ensuite que le jeton lit sans pouvoir modifier,
puis écrit `VIGIE_SOURCE`, `ZABBIX_URL` et `ZABBIX_TOKEN` dans le `.env` de Vigie. Le mot de passe Admin
est saisi au clavier et le jeton n'est jamais affiché.

```powershell
powershell -ExecutionPolicy Bypass -File infra\scripts\configurer-zabbix.ps1
```

### Version manuelle (interface web)

1. *Users → User roles → Create* : rôle `Vigie (lecture API)`
   - Type d'utilisateur : *User*
   - Accès à l'interface : tout décocher
   - **API access** : activé, **API methods : Allow list** → `host.get`, `item.get`, `history.get`
2. *Users → User groups → Create* : groupe `Vigie`, permissions **Read** sur les groupes *Serveurs Linux* et *Réseau*.
3. *Users → Users → Create* : utilisateur `vigie-api`, groupe `Vigie`, rôle `Vigie (lecture API)`.
4. *Users → API tokens → Create API token* : utilisateur `vigie-api`, avec une date d'expiration.
   **Copier le jeton** : il ne sera plus affiché ensuite.

Tester le jeton depuis le PC hôte :

```bash
curl -s -X POST http://192.168.10.20/zabbix/api_jsonrpc.php \
  -H 'Content-Type: application/json-rpc' \
  -H 'Authorization: Bearer <JETON>' \
  -d '{"jsonrpc":"2.0","method":"host.get","params":{"output":["hostid","host"]},"id":1}'
```

## Brancher Vigie sur Zabbix

Dans le fichier `.env` de Vigie :

```dotenv
VIGIE_SOURCE=zabbix
ZABBIX_URL=http://192.168.10.20/zabbix
ZABBIX_TOKEN=<JETON>
```

```bash
php artisan config:clear
php artisan migrate:fresh --seed     # en mode zabbix : crée uniquement les comptes
php artisan vigie:synchroniser       # importe hôtes et items depuis Zabbix
php artisan vigie:cycle              # 1re collecte (14 jours d'historique) + prévisions
php artisan schedule:work            # puis un cycle toutes les 10 minutes
```
