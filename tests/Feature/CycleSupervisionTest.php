<?php

namespace Tests\Feature;

use App\Enums\Niveau;
use App\Models\Alerte;
use App\Models\Equipement;
use App\Models\Ressource;
use App\Models\User;
use App\Notifications\SaturationPrevue;
use App\Services\Supervision\CycleSupervision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CycleSupervisionTest extends TestCase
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

    /** Crée une ressource dont le profil de simulation est connu. */
    private function ressource(string $equipement, string $libelle, array $profil): Ressource
    {
        config(["vigie.simulation.profils.{$equipement}|{$libelle}" => $profil + ['cycle' => 0, 'bruit' => 0]]);

        return Ressource::factory()
            ->for(Equipement::factory()->state(['nom' => $equipement]))
            ->create(['libelle' => $libelle]);
    }

    public function test_la_premiere_collecte_recupere_14_jours_puis_reste_idempotente(): void
    {
        $ressource = $this->ressource('srv-a', 'Disque /', ['depart' => 40, 'croissance' => 0.5]);
        $cycle = app(CycleSupervision::class);

        $cycle->executer();
        $this->assertSame(14 * 144, $ressource->mesures()->count()); // une mesure toutes les 10 minutes

        $cycle->executer(); // aucune nouvelle mesure : pas de doublon
        $this->assertSame(14 * 144, $ressource->mesures()->count());

        $this->travel(30)->minutes();
        $cycle->executer();
        $this->assertSame(14 * 144 + 3, $ressource->mesures()->count());
    }

    public function test_une_ressource_qui_se_remplit_vite_declenche_une_alerte_critique(): void
    {
        $ressource = $this->ressource('srv-web', 'Disque /', ['depart' => 50, 'croissance' => 2.8]);

        app(CycleSupervision::class)->executer();

        $prevision = $ressource->dernierePrevision()->first();
        $this->assertSame(Niveau::Critique, $prevision->niveau);
        $this->assertSame(1, Alerte::count());
        Notification::assertSentTo($this->admin, SaturationPrevue::class);
    }

    public function test_pas_de_nouvelle_alerte_si_le_niveau_ne_change_pas(): void
    {
        $this->ressource('srv-web', 'Disque /', ['depart' => 50, 'croissance' => 2.8]);
        $cycle = app(CycleSupervision::class);

        $cycle->executer();
        $this->travel(10)->minutes();
        $cycle->executer();

        $this->assertSame(1, Alerte::count());
        Notification::assertSentToTimes($this->admin, SaturationPrevue::class, 1);
    }

    public function test_une_ressource_stable_ne_declenche_rien(): void
    {
        $ressource = $this->ressource('srv-stable', 'Disque /', ['depart' => 40, 'croissance' => 0]);

        app(CycleSupervision::class)->executer();

        $this->assertSame(Niveau::Ok, $ressource->dernierePrevision()->first()->niveau);
        $this->assertSame(0, Alerte::count());
        Notification::assertNothingSent();
    }

    public function test_une_aggravation_attention_vers_critique_cree_une_seconde_alerte(): void
    {
        $ressource = $this->ressource('srv-bdd', 'Disque /', ['depart' => 40, 'croissance' => 1.5]);
        $cycle = app(CycleSupervision::class);

        $cycle->executer();
        $this->assertSame(Niveau::Attention, $ressource->dernierePrevision()->first()->niveau);

        $ressource->update(['seuil' => 65]); // seuil abaissé : la saturation devient proche
        $this->travel(10)->minutes();
        $cycle->executer();

        $this->assertSame(Niveau::Critique, $ressource->dernierePrevision()->first()->niveau);
        $this->assertSame([Niveau::Attention, Niveau::Critique], Alerte::orderBy('id')->get()->pluck('niveau')->all());
    }

    public function test_telegram_est_notifie_quand_il_est_configure(): void
    {
        config(['vigie.telegram.token' => '123:abc', 'vigie.telegram.chat_id' => '-100200']);
        $this->ressource('srv-web', 'Disque /', ['depart' => 50, 'croissance' => 2.8]);

        app(CycleSupervision::class)->executer();

        Notification::assertSentOnDemand(SaturationPrevue::class, fn ($n, array $canaux, AnonymousNotifiable $dest) => $dest->routes['telegram'] === '-100200');
    }

    public function test_un_equipement_desactive_n_est_pas_collecte(): void
    {
        $ressource = $this->ressource('srv-off', 'Disque /', ['depart' => 40, 'croissance' => 0]);
        $ressource->equipement->update(['actif' => false]);

        app(CycleSupervision::class)->executer();

        $this->assertSame(0, $ressource->mesures()->count());
    }

    public function test_la_commande_incident_rend_la_ressource_critique(): void
    {
        $ressource = $this->ressource('srv-fichiers', 'Disque /', ['depart' => 70, 'croissance' => 0]);
        app(CycleSupervision::class)->executer();
        $this->assertSame(Niveau::Ok, $ressource->dernierePrevision()->first()->niveau);

        $this->artisan('vigie:incident', ['equipement' => 'srv-fichiers', '--depuis' => 4, '--pente' => 3])
            ->expectsOutputToContain('Critique')
            ->assertSuccessful();

        $prevision = $ressource->dernierePrevision()->first();
        $this->assertSame('recente', $prevision->tendance);
        $this->assertEqualsWithDelta(82, $prevision->valeur_actuelle, 0.5);

        $this->artisan('vigie:incident', ['equipement' => 'srv-fichiers', '--annuler' => true])->assertSuccessful();
        $this->assertEqualsWithDelta(70, $ressource->dernierePrevision()->first()->valeur_actuelle, 0.5);
    }
}
