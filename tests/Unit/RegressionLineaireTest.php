<?php

namespace Tests\Unit;

use App\Services\Prevision\RegressionLineaire;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RegressionLineaireTest extends TestCase
{
    public function test_retrouve_une_droite_parfaite(): void
    {
        // y = 2x + 10
        $r = RegressionLineaire::calculer([[0, 10], [1, 12], [2, 14], [3, 16]]);

        $this->assertEqualsWithDelta(2.0, $r->pente, 1e-9);
        $this->assertEqualsWithDelta(10.0, $r->ordonnee, 1e-9);
        $this->assertEqualsWithDelta(1.0, $r->r2, 1e-9);
        $this->assertSame(4, $r->nbPoints);
    }

    public function test_calcule_la_meilleure_droite_sur_des_points_bruites(): void
    {
        // Calcul à la main : x̄ = 1.5, ȳ = 3.5, Σ(x-x̄)(y-ȳ) = 6, Σ(x-x̄)² = 5 → a = 1.2, b = 3.5 - 1.2 × 1.5 = 1.7
        $r = RegressionLineaire::calculer([[0, 2], [1, 2], [2, 5], [3, 5]]);

        $this->assertEqualsWithDelta(1.2, $r->pente, 1e-9);
        $this->assertEqualsWithDelta(1.7, $r->ordonnee, 1e-9);
        $this->assertGreaterThan(0.7, $r->r2);
        $this->assertLessThan(1.0, $r->r2);
    }

    /** Exemple détaillé dans docs/04-prevision.md. */
    public function test_exemple_de_la_documentation(): void
    {
        $r = RegressionLineaire::calculer([[-3, 74], [-2, 76], [-1, 77], [0, 80]]);

        $this->assertEqualsWithDelta(1.9, $r->pente, 1e-9);
        $this->assertEqualsWithDelta(79.6, $r->ordonnee, 1e-9);
        $this->assertEqualsWithDelta(5.47, $r->abscissePour(90), 0.01);
    }

    public function test_abscisse_pour_une_valeur_cible(): void
    {
        $r = RegressionLineaire::calculer([[0, 50], [1, 60]]);

        $this->assertEqualsWithDelta(4.0, $r->abscissePour(90), 1e-9); // 50 + 10x = 90 → x = 4
    }

    public function test_pas_d_abscisse_si_la_droite_ne_monte_pas(): void
    {
        $this->assertNull(RegressionLineaire::calculer([[0, 50], [1, 50]])->abscissePour(90));
        $this->assertNull(RegressionLineaire::calculer([[0, 60], [1, 50]])->abscissePour(90));
    }

    public function test_serie_constante_r2_egal_a_un(): void
    {
        $this->assertSame(1.0, RegressionLineaire::calculer([[0, 40], [1, 40], [2, 40]])->r2);
    }

    public function test_refuse_moins_de_deux_points(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RegressionLineaire::calculer([[0, 10]]);
    }

    public function test_refuse_des_points_de_meme_abscisse(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RegressionLineaire::calculer([[1, 10], [1, 20]]);
    }
}
