<?php

namespace App\Enums;

enum TypeEquipement: string
{
    case PareFeu = 'pare-feu';
    case Serveur = 'serveur';
    case Switch = 'switch';

    public function libelle(): string
    {
        return match ($this) {
            self::PareFeu => 'Pare-feu',
            self::Serveur => 'Serveur',
            self::Switch => 'Commutateur',
        };
    }
}
