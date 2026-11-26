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

    public function seuilParDefaut(): int
    {
        return match ($this) {
            self::Disque, self::Ram => 90,
            self::Wan => 85,
        };
    }
}
