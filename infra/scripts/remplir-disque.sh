#!/usr/bin/env bash
# Démo : remplit progressivement le disque / pour simuler une saturation
# (fichier de log qui grossit, sauvegarde qui déborde...).
# Usage : sudo bash remplir-disque.sh [pourcentage_cible=93] [Mo_par_palier=300] [secondes_entre_paliers=30]
# Arrêt : Ctrl+C, puis libérer l'espace avec liberer-disque.sh
set -euo pipefail

CIBLE="${1:-93}"
PALIER_MO="${2:-300}"
PAUSE="${3:-30}"
FICHIER=/var/tmp/vigie-demo.bin
SECURITE=97   # ne jamais dépasser ce taux : le système doit rester utilisable

utilisation() {
    df --output=pcent / | tail -n 1 | tr -dc '0-9'
}

if (( CIBLE >= SECURITE )); then
    echo "Cible trop haute (maximum $((SECURITE - 1)) %)." >&2
    exit 1
fi

echo "Disque / à $(utilisation) %. Remplissage jusqu'à ${CIBLE} % par paliers de ${PALIER_MO} Mo toutes les ${PAUSE} s."
touch "$FICHIER"

while (( $(utilisation) < CIBLE )); do
    TAILLE=$(( $(stat -c %s "$FICHIER") + PALIER_MO * 1024 * 1024 ))
    fallocate -l "$TAILLE" "$FICHIER"
    echo "$(date +%H:%M:%S)  fichier $(( TAILLE / 1024 / 1024 )) Mo — disque / à $(utilisation) %"
    sleep "$PAUSE"
done

echo "Cible atteinte : $(utilisation) %. Lancez un cycle dans Vigie pour voir la prévision."
