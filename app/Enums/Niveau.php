<?php

namespace App\Enums;

enum Niveau: string
{
    case Ok = 'ok';
    case Attention = 'attention';
    case Critique = 'critique';
    case Inconnu = 'inconnu';

    public function libelle(): string
    {
        return match ($this) {
            self::Ok => 'Normal',
            self::Attention => 'Attention',
            self::Critique => 'Critique',
            self::Inconnu => 'Données insuffisantes',
        };
    }

    /** Sert à savoir si un changement de niveau est une aggravation. */
    public function gravite(): int
    {
        return match ($this) {
            self::Inconnu, self::Ok => 0,
            self::Attention => 1,
            self::Critique => 2,
        };
    }
}
