#!/usr/bin/env bash
# Supprime le fichier créé par remplir-disque.sh.
set -euo pipefail

rm -f /var/tmp/vigie-demo.bin
echo "Espace libéré. Disque / à $(df --output=pcent / | tail -n 1 | tr -d ' ')."
