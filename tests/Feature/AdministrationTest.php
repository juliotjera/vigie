<?php

namespace Tests\Feature;

use App\Models\Equipement;
use App\Models\Journal;
use App\Models\Ressource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Comptes, journal d'audit et rapport. */
class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $lecteur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->lecteur = User::factory()->create();
    }

    public function test_un_admin_cree_un_compte(): void
    {
        $this->actingAs($this->admin)->post(route('utilisateurs.store'), [
            'name' => 'Rova', 'email' => 'rova@vigie.test', 'role' => 'lecteur', 'actif' => '1',
            'password' => 'motdepasse42', 'password_confirmation' => 'motdepasse42',
        ])->assertRedirect(route('utilisateurs.index'));

        $this->assertDatabaseHas('users', ['email' => 'rova@vigie.test', 'role' => 'lecteur', 'actif' => true]);
        $this->assertDatabaseHas('journal', ['action' => 'utilisateur.creation', 'user_id' => $this->admin->id]);
    }

    public function test_mot_de_passe_trop_faible_refuse(): void
    {
        $this->actingAs($this->admin)->post(route('utilisateurs.store'), [
            'name' => 'Rova', 'email' => 'rova@vigie.test', 'role' => 'lecteur',
            'password' => 'court', 'password_confirmation' => 'court',
        ])->assertSessionHasErrors('password');
    }

    public function test_un_compte_desactive_ne_peut_plus_se_connecter(): void
    {
        $this->actingAs($this->admin)->put(route('utilisateurs.update', $this->lecteur), [
            'name' => $this->lecteur->name, 'email' => $this->lecteur->email, 'role' => 'lecteur', 'actif' => '0',
        ])->assertRedirect();
        auth()->logout();

        $this->post('/connexion', ['email' => $this->lecteur->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('journal', ['action' => 'connexion.echec']);
    }

    public function test_un_compte_desactive_pendant_sa_session_est_deconnecte(): void
    {
        $this->actingAs($this->lecteur);
        $this->lecteur->update(['actif' => false]);

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_un_admin_ne_peut_pas_se_retirer_ses_droits(): void
    {
        $this->actingAs($this->admin)->put(route('utilisateurs.update', $this->admin), [
            'name' => $this->admin->name, 'email' => $this->admin->email, 'role' => 'lecteur', 'actif' => '0',
        ])->assertSessionHasErrors(['role', 'actif']);

        $this->assertTrue($this->admin->fresh()->estAdmin());
    }

    public function test_mot_de_passe_inchange_si_laisse_vide(): void
    {
        $ancien = $this->lecteur->password;

        $this->actingAs($this->admin)->put(route('utilisateurs.update', $this->lecteur), [
            'name' => 'Nouveau nom', 'email' => $this->lecteur->email, 'role' => 'admin', 'actif' => '1', 'password' => '',
        ])->assertRedirect();

        $this->assertSame($ancien, $this->lecteur->fresh()->password);
        $this->assertTrue($this->lecteur->fresh()->estAdmin());
    }

    public function test_comptes_et_journal_reserves_aux_admins(): void
    {
        $this->actingAs($this->lecteur);
        $this->get(route('utilisateurs.index'))->assertForbidden();
        $this->get(route('journal'))->assertForbidden();

        $this->actingAs($this->admin);
        $this->get(route('utilisateurs.index'))->assertOk()->assertSee($this->lecteur->email);
        $this->get(route('journal'))->assertOk();
    }

    public function test_le_changement_de_seuil_est_journalise(): void
    {
        $ressource = Ressource::factory()->create(['seuil' => 90]);

        $this->actingAs($this->admin)->put(route('ressources.update', $ressource), [
            'type' => 'disque', 'libelle' => 'Disque /', 'seuil' => 80,
        ])->assertRedirect();

        $entree = Journal::firstWhere('action', 'ressource.seuil');
        $this->assertStringContainsString('de 90 % à 80 %', $entree->description);
        $this->assertSame($this->admin->id, $entree->user_id);

        $this->get(route('journal', ['action' => 'ressource']))->assertSee('de 90 % à 80 %');
    }

    public function test_la_suppression_d_un_equipement_est_journalisee(): void
    {
        $equipement = Equipement::factory()->create(['nom' => 'srv-ancien']);

        $this->actingAs($this->admin)->delete(route('equipements.destroy', $equipement));

        $this->assertDatabaseHas('journal', ['action' => 'equipement.suppression']);
    }

    public function test_le_rapport_et_la_fiabilite_s_affichent(): void
    {
        $this->seed();

        $this->actingAs($this->lecteur);
        $this->get(route('rapport'))->assertOk()->assertSee('Ressources à traiter')->assertSee('srv-web');
        $this->get(route('fiabilite'))->assertOk()->assertSee('Écart moyen à 24 h');
    }
}
