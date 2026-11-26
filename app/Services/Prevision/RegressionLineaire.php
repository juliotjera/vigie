<?php

namespace App\Services\Prevision;

use InvalidArgumentException;

/**
 * Régression linéaire par la méthode des moindres carrés : y = a·x + b.
 *
 *   a = Σ(x - x̄)(y - ȳ) / Σ(x - x̄)²      (pente)
 *   b = ȳ - a·x̄                          (ordonnée à l'origine)
 *   R² = 1 - Σ(y - ŷ)² / Σ(y - ȳ)²       (part de la variation expliquée par la droite)
 */
class RegressionLineaire
{
    /**
     * @param  array<int, array{0: float, 1: float}>  $points  liste de couples [x, y]
     */
    public static function calculer(array $points): ResultatRegression
    {
        $n = count($points);

        if ($n < 2) {
            throw new InvalidArgumentException('Il faut au moins deux points.');
        }

        $moyenneX = array_sum(array_column($points, 0)) / $n;
        $moyenneY = array_sum(array_column($points, 1)) / $n;

        $covariance = 0.0;
        $varianceX = 0.0;

        foreach ($points as [$x, $y]) {
            $covariance += ($x - $moyenneX) * ($y - $moyenneY);
            $varianceX += ($x - $moyenneX) ** 2;
        }

        if ($varianceX == 0.0) {
            throw new InvalidArgumentException('Tous les points ont la même abscisse.');
        }

        $pente = $covariance / $varianceX;
        $ordonnee = $moyenneY - $pente * $moyenneX;

        $sommeResidus = 0.0;
        $sommeTotale = 0.0;

        foreach ($points as [$x, $y]) {
            $sommeResidus += ($y - ($pente * $x + $ordonnee)) ** 2;
            $sommeTotale += ($y - $moyenneY) ** 2;
        }

        // Série parfaitement constante : la droite horizontale l'explique entièrement
        $r2 = $sommeTotale == 0.0 ? 1.0 : max(0.0, 1 - $sommeResidus / $sommeTotale);

        return new ResultatRegression($pente, $ordonnee, $r2, $n);
    }
}
