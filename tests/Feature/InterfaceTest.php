<?php

namespace Tests\Feature;

use App\Jobs\LancerCycleSupervision;
use App\Models\Alerte;
use App\Models\Equipement;
use App\Models\Ressource;
use App\Models\User;
use App\Services\Supervision\CycleSupervision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class InterfaceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $lecteur;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $this->lecteur = User::factory()->create();
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/equipements')->assertRedirect(route('login'));
    }

    public function test_connexion_et_deconnexion(): void
    {
        $this->post('/connexion', ['email' => $this->lecteur->email, 'password' => 'password'])
            ->assertRedirect(route('tableau-de-bord'));
        $this->assertAuthenticatedAs($this->lecteur);

        $this->post('/deconnexion')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_mauvais_mot_de_passe(): void
    {
        $this->post('/connexion', ['email' => $this->lecteur->email, 'password' => 'faux'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_toutes_les_pages_s_affichent_avec_des_donnees(): void
    {
        $this->seed();
        $ressource = Ressource::firstWhere('libelle', 'Disque /');

        $this->actingAs($this->lecteur);
        $this->get('/')->assertOk()->assertSee('srv-web')->assertSee('Critique');
        $this->get('/equipements')->assertOk()->assertSee('pfsense');
        $this->get(route('equipements.show', $ressource->equipement))->assertOk()->assertSee('<svg', false);
        $this->get(route('ressources.show', $ressource))->assertOk()->assertSee('Détail du calcul');
        $this->get('/alertes')->assertOk();
        $this->get('/alertes?filtre=toutes')->assertOk();
    }

    public function test_un_lecteur_ne_peut_pas_administrer(): void
    {
        $equipement = Equipement::factory()->create();
        $ressource = Ressource::factory()->for($equipement)->create();
        $this->actingAs($this->lecteur);

        $this->get(route('equipements.create'))->assertForbidden();
        $this->post(route('equipements.store'), [])->assertForbidden();
        $this->delete(route('equipements.destroy', $equipement))->assertForbidden();
        $this->post(route('ressources.store', $equipement), [])->assertForbidden();
        $this->put(route('ressources.update', $ressource), [])->assertForbidden();
        $this->post(route('cycle.lancer'))->assertForbidden();
        $this->get('/')->assertDontSee('Actualiser les prévisions');
    }

    public function test_un_admin_ajoute_un_equipement_et_une_ressource(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('equipements.store'), [
            'nom' => 'srv-mail', 'type' => 'serveur', 'adresse_ip' => '192.168.20.13', 'actif' => '1',
        ])->assertRedirect();
        $equipement = Equipement::firstWhere('nom', 'srv-mail');
        $this->assertNotNull($equipement);

        $this->post(route('ressources.store', $equipement), ['type' => 'disque', 'libelle' => 'Disque /var', 'seuil' => 85])
            ->assertRedirect(route('equipements.show', $equipement));
        $this->assertDatabaseHas('ressources', ['equipement_id' => $equipement->id, 'libelle' => 'Disque /var', 'seuil' => 85]);
    }

    public function test_validation_des_formulaires(): void
    {
        Equipement::factory()->create(['nom' => 'srv-web']);
        $this->actingAs($this->admin);

        $this->post(route('equipements.store'), ['nom' => 'srv-web', 'type' => 'routeur', 'adresse_ip' => '999.1.1.1'])
            ->assertSessionHasErrors(['nom', 'type', 'adresse_ip']);

        $equipement = Equipement::first();
        $this->post(route('ressources.store', $equipement), ['type' => 'disque', 'libelle' => 'Disque /', 'seuil' => 120])
            ->assertSessionHasErrors('seuil');
    }

    public function test_un_admin_acquitte_une_alerte(): void
    {
        $this->seed();
        $alerte = Alerte::first();

        $this->actingAs($this->admin)->patch(route('alertes.acquitter', $alerte))->assertRedirect();

        $alerte->refresh();
        $this->assertSame($this->admin->id, $alerte->acquittee_par);
        $this->assertNotNull($alerte->acquittee_le);

        $this->actingAs($this->lecteur)->patch(route('alertes.acquitter', Alerte::nonAcquittees()->first()))->assertForbidden();
    }

    public function test_le_bouton_lance_un_cycle_en_arriere_plan(): void
    {
        Queue::fake();

        $this->actingAs($this->admin)->post(route('cycle.lancer'))->assertRedirect();

        Queue::assertPushed(LancerCycleSupervision::class);
    }

    public function test_le_tableau_de_bord_indique_le_dernier_cycle(): void
    {
        Ressource::factory()->create();
        app(CycleSupervision::class)->executer();

        $this->actingAs($this->lecteur)->get('/')->assertSee('Simulation, mises à jour');
    }
}
