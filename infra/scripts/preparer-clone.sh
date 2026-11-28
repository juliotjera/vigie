#!/usr/bin/env bash
# Personnalise un clone de debian-modele : nom d'hôte, adresse IP fixe, identifiants uniques.
# Usage : sudo bash preparer-clone.sh <nom> <adresse/masque> <passerelle>
# Exemple : sudo bash preparer-clone.sh srv-web 192.168.20.10/24 192.168.20.1
set -euo pipefail

NOM="${1:?nom manquant, ex. srv-web}"
ADRESSE="${2:?adresse IP manquante, ex. 192.168.20.10/24}"
PASSERELLE="${3:?passerelle manquante, ex. 192.168.20.1}"

if [[ $EUID -ne 0 ]]; then
    echo "Lancer ce script avec sudo." >&2
    exit 1
fi

# Première carte réseau hors boucle locale (enp0s3 sous VirtualBox)
CARTE=$(ip -o link show | awk -F': ' '$2 != "lo" {print $2; exit}')

echo "==> Nom d'hôte : $NOM"
hostnamectl set-hostname "$NOM"
sed -i "s/^127\.0\.1\.1.*/127.0.1.1\t$NOM/" /etc/hosts

echo "==> Identifiants uniques (sinon tous les clones partagent les mêmes)"
rm -f /etc/machine-id /var/lib/dbus/machine-id
systemd-machine-id-setup
rm -f /etc/ssh/ssh_host_*
dpkg-reconfigure -f noninteractive openssh-server

echo "==> Adresse fixe $ADRESSE sur $CARTE, passerelle et DNS $PASSERELLE (pfSense)"
# Libérer tout de suite le bail DHCP hérité du modèle : sinon dhcpcd le libère à l'arrêt
# et vide resolv.conf après qu'on l'a écrit
ifdown "$CARTE" 2>/dev/null || true
cat > /etc/network/interfaces <<EOF
# Configuré par preparer-clone.sh
source /etc/network/interfaces.d/*

auto lo
iface lo inet loopback

auto $CARTE
iface $CARTE inet static
    address $ADRESSE
    gateway $PASSERELLE
EOF
echo "nameserver $PASSERELLE" > /etc/resolv.conf

echo "Terminé. Redémarrage dans 5 secondes..."
sleep 5
reboot
