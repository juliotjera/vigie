<?php

namespace Tests\Feature;

use App\Enums\Niveau;
use App\Models\Alerte;
use App\Models\Equipement;
use App\Models\Ressource;
use App\Models\User;
use App\Notifications\SaturationPrevue;
use App\Services\Prevision\EvaluateurFiabilite;
use App\Services\Supervision\CycleSupervision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MaintenanceEtFiabiliteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vigie.source' => 'simulation']);
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $this->travelTo(now()->startOfHour());
    }

    private function ressource(string $equipement, array $profil): Ressource
    {
        config(["vigie.simulation.profils.{$equipement}|Disque /" => $profil + ['cycle' => 0, 'bruit' => 0]]);

        return Ressource::factory()->for(Equipement::factory()->state(['nom' => $equipement]))->create();
    }

    public function test_aucune_alerte_pendant_une_maintenance(): void
    {
        $ressource = $this->ressource('srv-web', ['depart' => 50, 'croissance' => 2.8]);

        $this->actingAs($this->admin)
            ->post(route('maintenance.store', $ressource), ['duree' => '4h', 'motif' => 'Sauvegarde complète'])
            ->assertRedirect();

        app(CycleSupervision::class)->executer();

        $this->assertSame(Niveau::Critique, $ressource->dernierePrevision()->first()->niveau); // la prévision continue
        $this->assertSame(0, Alerte::count());
        Notification::assertNothingSent();
        $this->assertDatabaseHas('journal', ['action' => 'maintenance.debut']);
    }

    public function test_le_probleme_est_signale_a_la_fin_de_la_maintenance(): void
    {
        $ressource = $this->ressource('srv-web', ['depart' => 50, 'croissance' => 2.8]);
        $ressource->update(['maintenance_jusqua' => now()->addHour(), 'maintenance_motif' => 'Test']);
        $cycle = app(CycleSupervision::class);

        $cycle->executer();
        $this->assertSame(0, Alerte::count());

        $this->travel(70)->minutes(); // la maintenance est terminée
        $cycle->executer();

        $this->assertSame(1, Alerte::count());
        Notification::assertSentTo($this->admin, SaturationPrevue::class);
    }

    public function test_reprendre_les_alertes_avant_la_fin(): void
    {
        $ressource = $this->ressource('srv-web', ['depart' => 50, 'croissance' => 0]);
        $ressource->update(['maintenance_jusqua' => now()->addDay(), 'maintenance_motif' => 'Test']);

        $this->actingAs($this->admin)->delete(route('maintenance.destroy', $ressource))->assertRedirect();

        $this->assertFalse($ressource->fresh()->enMaintenance());
    }

    public function test_un_lecteur_ne_peut_pas_planifier_de_maintenance(): void
    {
        $ressource = $this->ressource('srv-web', ['depart' => 50, 'croissance' => 0]);

        $this->actingAs(User::factory()->create())
            ->post(route('maintenance.store', $ressource), ['duree' => '1h', 'motif' => 'x'])
            ->assertForbidden();
    }

    public function test_le_nettoyage_d_un_disque_est_detecte(): void
    {
        // Disque qui grossit de 2,2 %/jour, nettoyé il y a 3 jours (chute de 30 points)
        $ressource = $this->ressource('srv-supervision', ['depart' => 60, 'croissance' => 2.2, 'nettoyage' => ['jour' => 11, 'baisse' => 30]]);

        app(CycleSupervision::class)->executer();
        $prevision = $ressource->dernierePrevision()->first();

        $this->assertNotNull($prevision->nettoyage_detecte_le);
        $this->assertEqualsWithDelta(2.2, $prevision->pente_par_jour, 0.05); // la vraie croissance, pas une baisse
        $this->assertSame(Niveau::Attention, $prevision->niveau);
    }

    public function test_la_fiabilite_est_mesuree_sur_l_historique(): void
    {
        $reguliere = $this->ressource('srv-regulier', ['depart' => 40, 'croissance' => 1]);
        app(CycleSupervision::class)->executer();

        $resultat = app(EvaluateurFiabilite::class)->evaluer($reguliere);

        $this->assertGreaterThan(5, $resultat['nb_tests']);
        $this->assertLessThan(0.1, $resultat['h24']); // croissance parfaitement linéaire : prévision quasi exacte
        $this->assertSame('Très fiable', EvaluateurFiabilite::appreciation($resultat['h24']));
    }

    public function test_la_page_ressource_affiche_les_conseils(): void
    {
        $ressource = $this->ressource('srv-web', ['depart' => 50, 'croissance' => 2.8]);
        app(CycleSupervision::class)->executer();

        $this->actingAs($this->admin)->get(route('ressources.show', $ressource))
            ->assertOk()
            ->assertSee('Que faire ?')
            ->assertSee('du -xh')
            ->assertSee('Planifier une maintenance');
    }
}
