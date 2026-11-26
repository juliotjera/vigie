#!/usr/bin/env bash
# Installe Zabbix 7.0 LTS (serveur + interface web + agent 2) sur Debian 13.
# Usage : sudo bash installer-zabbix.sh 'MotDePasseBaseZabbix'
set -euo pipefail

MDP_BDD="${1:?Indiquez le mot de passe de la base Zabbix en argument}"
VERSION="7.0"

if [[ $EUID -ne 0 ]]; then
    echo "Lancer ce script avec sudo." >&2
    exit 1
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
    SCHEMA=$(ls /usr/share/zabbix/sql-scripts/mysql/server.sql.gz /usr/share/zabbix-sql-scripts/mysql/server.sql.gz 2>/dev/null | head -n 1)
    echo "    import du schéma depuis ${SCHEMA} (quelques minutes)"
    zcat "${SCHEMA}" | mysql --default-character-set=utf8mb4 -uzabbix -p"${MDP_BDD}" zabbix
fi
mysql -e "SET GLOBAL log_bin_trust_function_creators = 0;"

echo "==> Configuration du serveur Zabbix"
sed -i "s/^# DBPassword=.*/DBPassword=${MDP_BDD}/" /etc/zabbix/zabbix_server.conf
sed -i "s/^DBPassword=.*/DBPassword=${MDP_BDD}/" /etc/zabbix/zabbix_server.conf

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
echo "Zabbix est installé. Terminer la configuration sur http://${IP}/zabbix (Admin / zabbix)."
