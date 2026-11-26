<?php

namespace App\Enums;

enum TypeRessource: string
{
    case Disque = 'disque';
    case Ram = 'ram';
    case Wan = 'wan';

    public function libelle(): string
    {
        return match ($this) {
            self::Disque => 'Espace disque',
            self::Ram => 'Mémoire vive',
            self::Wan => 'Bande passante WAN',
        };
    }

    /**
     * Une ressource cumulative ne fait que se remplir (un disque).
     * La mémoire et la bande passante suivent un cycle jour/nuit.
     */
    public function estCumulative(): bool
    {
        return $this === self::Disque;
    }

    public function seuilParDefaut(): int
    {
        return match ($this) {
            self::Disque, self::Ram => 90,
            self::Wan => 85,
        };
    }

    /**
     * Premières vérifications à faire, dans l'ordre, quand la ressource approche de la saturation.
     *
     * @return array<int, array{action: string, commande: ?string}>
     */
    public function conseils(): array
    {
        return match ($this) {
            self::Disque => [
                ['action' => 'Repérer les dossiers les plus lourds', 'commande' => 'sudo du -xh / --max-depth=3 | sort -h | tail -15'],
                ['action' => 'Vérifier les journaux et leur rotation', 'commande' => 'sudo du -sh /var/log/* | sort -h | tail; sudo journalctl --vacuum-size=200M'],
                ['action' => 'Supprimer les anciennes sauvegardes et le cache des paquets', 'commande' => 'sudo apt-get clean'],
                ['action' => 'Si la croissance est normale, agrandir le disque avant la date prévue', 'commande' => null],
            ],
            self::Ram => [
                ['action' => 'Identifier les processus les plus gourmands', 'commande' => 'ps aux --sort=-%mem | head -10'],
                ['action' => 'Si un service grossit sans arrêt (fuite mémoire), le redémarrer en heure creuse', 'commande' => 'sudo systemctl restart <service>'],
                ['action' => 'Vérifier l\'utilisation du swap', 'commande' => 'free -h'],
                ['action' => 'Si la charge a réellement augmenté, ajouter de la mémoire à la VM', 'commande' => null],
            ],
            self::Wan => [
                ['action' => 'Identifier les hôtes qui consomment le plus', 'commande' => 'pfSense : Status > Traffic Graph, puis Diagnostics > States'],
                ['action' => 'Reporter les transferts lourds (sauvegardes, mises à jour) en heures creuses', 'commande' => null],
                ['action' => 'Limiter les hôtes concernés avec un limiteur de débit', 'commande' => 'pfSense : Firewall > Traffic Shaper > Limiters'],
                ['action' => 'Si la hausse est durable, augmenter le débit de l\'abonnement', 'commande' => null],
            ],
        };
    }
}
