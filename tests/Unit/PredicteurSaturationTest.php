<?php

namespace Tests\Unit;

use App\Enums\Niveau;
use App\Services\Prevision\PredicteurSaturation;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class PredicteurSaturationTest extends TestCase
{
    private Carbon $maintenant;

    private PredicteurSaturation $predicteur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->maintenant = Carbon::parse('2026-11-26 12:00:00');
        $this->predicteur = new PredicteurSaturation(mesuresMinimum: 6, fenetreRecenteHeures: 6, joursCritique: 7, joursAttention: 30);
    }

    /** Une mesure par heure sur $jours jours : valeur = $depart + $parJour × jours écoulés. */
    private function serie(float $depart, float $parJour, int $jours = 7): array
    {
        $mesures = [];
        for ($h = $jours * 24; $h >= 0; $h--) {
            $mesures[] = [$this->maintenant->copy()->subHours($h), $depart + $parJour * ($jours * 24 - $h) / 24];
        }

        return $mesures;
    }

    public function test_inconnu_s_il_y_a_trop_peu_de_mesures(): void
    {
        $resultat = $this->predicteur->prevoir(array_slice($this->serie(50, 1), 0, 3), 90, $this->maintenant);

        $this->assertSame(Niveau::Inconnu, $resultat->niveau);
        $this->assertNull($resultat->saturationPrevueLe);
    }

    public function test_normal_si_la_ressource_diminue(): void
    {
        $resultat = $this->predicteur->prevoir($this->serie(70, -1), 90, $this->maintenant);

        $this->assertSame(Niveau::Ok, $resultat->niveau);
        $this->assertNull($resultat->saturationPrevueLe);
    }

    public function test_attention_si_saturation_dans_20_jours(): void
    {
        // 50 % il y a 7 jours, +1 %/jour → 57 % aujourd'hui → seuil de 77 % atteint dans 20 jours
        $resultat = $this->predicteur->prevoir($this->serie(50, 1), 77, $this->maintenant);

        $this->assertSame(Niveau::Attention, $resultat->niveau);
        $this->assertEqualsWithDelta(20, $this->maintenant->diffInDays($resultat->saturationPrevueLe), 0.01);
        $this->assertEqualsWithDelta(1.0, $resultat->penteParJour, 1e-6);
        $this->assertSame('fond', $resultat->tendance);
    }

    public function test_critique_si_saturation_dans_3_jours(): void
    {
        // 60 % il y a 7 jours, +3 %/jour → 81 % aujourd'hui → 90 % dans 3 jours
        $resultat = $this->predicteur->prevoir($this->serie(60, 3), 90, $this->maintenant);

        $this->assertSame(Niveau::Critique, $resultat->niveau);
        $this->assertEqualsWithDelta(3, $this->maintenant->diffInDays($resultat->saturationPrevueLe), 0.01);
    }

    public function test_normal_si_saturation_au_dela_de_30_jours(): void
    {
        $resultat = $this->predicteur->prevoir($this->serie(20, 0.5), 90, $this->maintenant);

        $this->assertSame(Niveau::Ok, $resultat->niveau);
        $this->assertNotNull($resultat->saturationPrevueLe); // la date reste connue, juste lointaine
    }

    public function test_inconnu_si_l_historique_couvre_moins_de_24_heures(): void
    {
        // Cas réel : 25 minutes de mémoire d'un Zabbix qui démarre, en forte montée
        $mesures = [];
        for ($m = 25; $m >= 0; $m--) {
            $mesures[] = [$this->maintenant->copy()->subMinutes($m), 30 + (25 - $m) * 0.4];
        }

        $resultat = $this->predicteur->prevoir($mesures, 90, $this->maintenant, cumulative: false);

        $this->assertSame(Niveau::Inconnu, $resultat->niveau);
        $this->assertNull($resultat->saturationPrevueLe);
    }

    public function test_un_disque_est_prevu_apres_quelques_heures_seulement(): void
    {
        // Disque (cumulatif) observé 7 h, de 40 % à 47 % : la prévision est possible sans attendre 24 h
        $mesures = [];
        for ($h = 7; $h >= 0; $h--) {
            $mesures[] = [$this->maintenant->copy()->subHours($h), 47.0 - $h];
        }

        $resultat = $this->predicteur->prevoir($mesures, 90, $this->maintenant);

        $this->assertNotSame(Niveau::Inconnu, $resultat->niveau);
        $this->assertNotNull($resultat->saturationPrevueLe);
    }

    public function test_un_seuil_deja_depasse_reste_critique_meme_avec_peu_d_historique(): void
    {
        $mesures = [];
        for ($m = 10; $m >= 0; $m--) {
            $mesures[] = [$this->maintenant->copy()->subMinutes($m), 95.0];
        }

        $this->assertSame(Niveau::Critique, $this->predicteur->prevoir($mesures, 90, $this->maintenant)->niveau);
    }

    public function test_pas_de_date_si_la_saturation_est_au_dela_d_un_an(): void
    {
        // Ressource quasi stable (cas réel : mémoire d'un serveur au repos) : la droite atteindrait
        // le seuil dans des milliers d'années, ce qui ne doit ni planter ni afficher de date
        $resultat = $this->predicteur->prevoir($this->serie(10, 0.0001), 90, $this->maintenant);

        $this->assertSame(Niveau::Ok, $resultat->niveau);
        $this->assertNull($resultat->saturationPrevueLe);
    }

    public function test_critique_immediat_si_le_seuil_est_deja_atteint(): void
    {
        $mesures = $this->serie(80, 0);
        $mesures[] = [$this->maintenant->copy()->addMinute(), 93.0];

        $resultat = $this->predicteur->prevoir($mesures, 90, $this->maintenant);

        $this->assertSame(Niveau::Critique, $resultat->niveau);
        $this->assertSame(93.0, $resultat->valeurActuelle);
    }

    public function test_la_tendance_recente_detecte_une_acceleration_sur_un_disque(): void
    {
        // Disque stable à 70 % pendant 7 jours, puis +2 points par heure depuis 4 heures
        $mesures = $this->serie(70, 0);
        foreach (range(1, 4) as $i) {
            $mesures[count($mesures) - 5 + $i][1] = 70 + 2 * $i;
        }

        $resultat = $this->predicteur->prevoir($mesures, 90, $this->maintenant, cumulative: true);

        $this->assertSame('recente', $resultat->tendance);
        $this->assertSame(Niveau::Critique, $resultat->niveau);
        $this->assertTrue($resultat->saturationPrevueLe->lt($this->maintenant->copy()->addDay()));
    }

    public function test_la_tendance_recente_est_ignoree_pour_une_ressource_cyclique(): void
    {
        $mesures = $this->serie(70, 0);
        foreach (range(1, 4) as $i) {
            $mesures[count($mesures) - 5 + $i][1] = 70 + 2 * $i;
        }

        $resultat = $this->predicteur->prevoir($mesures, 90, $this->maintenant, cumulative: false);

        $this->assertSame('fond', $resultat->tendance);
    }
}
