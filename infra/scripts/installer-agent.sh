#!/usr/bin/env bash
# Installe et configure l'agent Zabbix 2 sur un serveur Debian 13.
# Usage : sudo bash installer-agent.sh [--psk]
#   --psk : chiffre les échanges avec le serveur Zabbix (TLS par clé partagée)
set -euo pipefail
trap 'echo "ÉCHEC ligne $LINENO : $BASH_COMMAND" >&2' ERR

SERVEUR_ZABBIX="192.168.10.20"
VERSION="7.0"
CONF=/etc/zabbix/zabbix_agent2.conf

if [[ $EUID -ne 0 ]]; then
    echo "Lancer ce script avec sudo." >&2
    exit 1
fi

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

# wget et les certificats ne sont pas toujours présents sur une Debian minimale
apt-get update -q
DEBIAN_FRONTEND=noninteractive apt-get install -y -q wget ca-certificates
wget -q "https://repo.zabbix.com/zabbix/${VERSION}/debian/pool/main/z/zabbix-release/zabbix-release_latest_${VERSION}+debian13_all.deb" -O /tmp/zabbix-release.deb
dpkg -i /tmp/zabbix-release.deb
apt-get update -q
DEBIAN_FRONTEND=noninteractive apt-get install -y -q zabbix-agent2

# Serveur autorisé à interroger l'agent (passif) et destinataire des données (actif)
sed -i "s/^Server=.*/Server=${SERVEUR_ZABBIX}/" "$CONF"
sed -i "s/^ServerActive=.*/ServerActive=${SERVEUR_ZABBIX}/" "$CONF"
sed -i "s/^Hostname=.*/Hostname=$(hostname)/" "$CONF"

if [[ "${1:-}" == "--psk" ]]; then
    mkdir -p /etc/zabbix/psk
    openssl rand -hex 32 > /etc/zabbix/psk/agent.psk
    chown zabbix:zabbix /etc/zabbix/psk/agent.psk
    chmod 600 /etc/zabbix/psk/agent.psk
    {
        echo "TLSConnect=psk"
        echo "TLSAccept=psk"
        echo "TLSPSKIdentity=PSK-$(hostname)"
        echo "TLSPSKFile=/etc/zabbix/psk/agent.psk"
    } >> "$CONF"
fi

if command -v ufw >/dev/null; then
    ufw allow from "${SERVEUR_ZABBIX}" to any port 10050 proto tcp
fi

systemctl restart zabbix-agent2
systemctl enable zabbix-agent2

echo "Agent installé sur $(hostname) ($(hostname -I | awk '{print $1}'))."
if [[ "${1:-}" == "--psk" ]]; then
    echo "À saisir dans Zabbix (hôte → Encryption → PSK) :"
    echo "  Identité PSK : PSK-$(hostname)"
    echo "  Clé PSK      : $(cat /etc/zabbix/psk/agent.psk)"
fi
