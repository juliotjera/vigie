<?php

namespace App\Services\Prevision;

final readonly class ResultatRegression
{
    public function __construct(
        public float $pente,
        public float $ordonnee,
        public float $r2,
        public int $nbPoints,
    ) {}

    public function valeurEn(float $x): float
    {
        return $this->pente * $x + $this->ordonnee;
    }

    /** Abscisse où la droite atteint $y, ou null si elle n'y arrive jamais en montant. */
    public function abscissePour(float $y): ?float
    {
        if ($this->pente <= 0) {
            return null;
        }

        return ($y - $this->ordonnee) / $this->pente;
    }
}
