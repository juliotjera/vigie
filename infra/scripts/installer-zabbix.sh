#!/usr/bin/env bash
# Installe Zabbix 7.0 LTS (serveur + interface web + agent 2) sur Debian 13.
# Usage : sudo bash installer-zabbix.sh
#   Le mot de passe de la base est généré au hasard et rangé dans /root/zabbix-bdd.txt (lisible par root seul).
#   L'interface web est configurée directement : pas d'assistant d'installation à remplir.
set -euo pipefail
trap 'echo "ÉCHEC ligne $LINENO : $BASH_COMMAND" >&2' ERR

VERSION="7.0"
FICHIER_MDP=/root/zabbix-bdd.txt

if [[ $EUID -ne 0 ]]; then
    echo "Lancer ce script avec sudo." >&2
    exit 1
fi

# Mot de passe de la base : réutilisé si le script est relancé, sinon généré
if [[ -s "$FICHIER_MDP" ]]; then
    MDP_BDD=$(cat "$FICHIER_MDP")
else
    MDP_BDD=$(LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 24 || true)
    install -m 600 /dev/null "$FICHIER_MDP"
    echo "$MDP_BDD" > "$FICHIER_MDP"
fi

echo "==> Sources APT et DNS"
# Reliquat d'une installation Debian interrompue : empêche les paquets de démarrer leurs services
if [[ -f /usr/sbin/policy-rc.d ]] && grep -qx 'exit 101' /usr/sbin/policy-rc.d; then
    rm -f /usr/sbin/policy-rc.d
fi
# Le CD d'installation Debian reste déclaré dans les sources : apt-get update échouerait dessus
[[ -f /etc/apt/sources.list ]] && sed -i 's/^deb cdrom:/# deb cdrom:/' /etc/apt/sources.list
# resolv.conf vidé (par dhcpcd à l'arrêt du modèle) : utiliser la passerelle, c'est-à-dire pfSense
if ! grep -q '^nameserver' /etc/resolv.conf; then
    echo "nameserver $(ip route show default | awk '{print $3; exit}')" > /etc/resolv.conf
fi

echo "==> Dépôt officiel Zabbix ${VERSION}"
# wget et les certificats ne sont pas toujours présents sur une Debian minimale
apt-get update -q
DEBIAN_FRONTEND=noninteractive apt-get install -y -q wget ca-certificates
wget -q "https://repo.zabbix.com/zabbix/${VERSION}/debian/pool/main/z/zabbix-release/zabbix-release_latest_${VERSION}+debian13_all.deb" -O /tmp/zabbix-release.deb
dpkg -i /tmp/zabbix-release.deb
apt-get update -q

echo "==> Paquets : serveur, interface Apache/PHP, scripts SQL, agent 2, MariaDB"
DEBIAN_FRONTEND=noninteractive apt-get install -y -q \
    zabbix-server-mysql zabbix-frontend-php zabbix-apache-conf zabbix-sql-scripts zabbix-agent2 \
    mariadb-server

echo "==> Base de données"
systemctl enable --now mariadb
mysql <<SQL
CREATE DATABASE IF NOT EXISTS zabbix CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
CREATE USER IF NOT EXISTS 'zabbix'@'localhost' IDENTIFIED BY '${MDP_BDD}';
GRANT ALL PRIVILEGES ON zabbix.* TO 'zabbix'@'localhost';
SET GLOBAL log_bin_trust_function_creators = 1;
SQL

if [[ "$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='zabbix'")" -eq 0 ]]; then
    # L'emplacement du schéma dépend de la version du paquet zabbix-sql-scripts
    SCHEMA=""
    for f in /usr/share/zabbix/sql-scripts/mysql/server.sql.gz /usr/share/zabbix-sql-scripts/mysql/server.sql.gz; do
        if [[ -f "$f" ]]; then SCHEMA="$f"; break; fi
    done
    if [[ -z "$SCHEMA" ]]; then
        echo "Schéma SQL de Zabbix introuvable (paquet zabbix-sql-scripts)." >&2
        exit 1
    fi
    echo "    import du schéma depuis ${SCHEMA} (quelques minutes)"
    zcat "${SCHEMA}" | mysql --default-character-set=utf8mb4 -uzabbix -p"${MDP_BDD}" zabbix
fi
mysql -e "SET GLOBAL log_bin_trust_function_creators = 0;"

echo "==> Configuration du serveur Zabbix"
sed -i "s/^# DBPassword=.*/DBPassword=${MDP_BDD}/" /etc/zabbix/zabbix_server.conf
sed -i "s/^DBPassword=.*/DBPassword=${MDP_BDD}/" /etc/zabbix/zabbix_server.conf

echo "==> Configuration de l'interface web (remplace l'assistant d'installation)"
cat > /etc/zabbix/web/zabbix.conf.php <<PHP
<?php
\$DB['TYPE']            = 'MYSQL';
\$DB['SERVER']          = 'localhost';
\$DB['PORT']            = '0';
\$DB['DATABASE']        = 'zabbix';
\$DB['USER']            = 'zabbix';
\$DB['PASSWORD']        = '${MDP_BDD}';
\$DB['SCHEMA']          = '';
\$DB['ENCRYPTION']      = false;
\$DB['KEY_FILE']        = '';
\$DB['CERT_FILE']       = '';
\$DB['CA_FILE']         = '';
\$DB['VERIFY_HOST']     = false;
\$DB['CIPHER_LIST']     = '';
\$DB['VAULT']           = '';
\$DB['VAULT_URL']       = '';
\$DB['VAULT_PREFIX']    = '';
\$DB['VAULT_DB_PATH']   = '';
\$DB['VAULT_TOKEN']     = '';
\$DB['VAULT_CERT_FILE'] = '';
\$DB['VAULT_KEY_FILE']  = '';
\$DB['DOUBLE_IEEE754']  = true;
\$ZBX_SERVER_NAME       = 'Vigie';
\$IMAGE_FORMAT_DEFAULT  = IMAGE_FORMAT_PNG;
PHP
chown www-data:www-data /etc/zabbix/web/zabbix.conf.php
chmod 640 /etc/zabbix/web/zabbix.conf.php

echo "==> Démarrage des services"
systemctl restart zabbix-server zabbix-agent2 apache2
systemctl enable zabbix-server zabbix-agent2 apache2

echo "==> Pare-feu local (ufw)"
if command -v ufw >/dev/null; then
    ufw allow 22/tcp
    ufw allow 80/tcp
    ufw allow 10051/tcp
fi

IP=$(hostname -I | awk '{print $1}')
echo
echo "Zabbix est installé : http://${IP}/zabbix"
echo "Connexion par défaut : Admin / zabbix. Changer ce mot de passe dès la première connexion."
