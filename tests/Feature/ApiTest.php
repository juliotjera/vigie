<?php

namespace Tests\Feature;

use App\Models\Ressource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_api_refuse_un_appel_sans_jeton(): void
    {
        $this->getJson('/api/ressources')->assertUnauthorized();
    }

    public function test_liste_des_ressources_avec_leur_prevision(): void
    {
        $this->seed();
        Sanctum::actingAs(User::firstWhere('email', 'lecteur@vigie.test'));

        $this->getJson('/api/ressources')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonStructure(['data' => [['id', 'equipement' => ['nom', 'adresse_ip'], 'libelle', 'seuil', 'prevision' => ['niveau', 'saturation_prevue_le', 'r2']]]]);

        $this->getJson('/api/ressources?niveau=critique')
            ->assertOk()
            ->assertJsonPath('data.0.prevision.niveau', 'critique');
    }

    public function test_detail_d_une_ressource_avec_ses_mesures(): void
    {
        $this->seed();
        Sanctum::actingAs(User::first());
        $ressource = Ressource::first();

        $this->getJson("/api/ressources/{$ressource->id}?heures=2")
            ->assertOk()
            ->assertJsonPath('data.id', $ressource->id)
            ->assertJsonCount(12, 'data.mesures'); // une mesure toutes les 10 minutes
    }

    public function test_alertes_a_traiter(): void
    {
        $this->seed();
        Sanctum::actingAs(User::first());

        $this->getJson('/api/alertes')->assertOk()->assertJsonStructure(['data' => [['niveau', 'message', 'emise_le']]]);
    }

    public function test_la_commande_cree_un_jeton_utilisable(): void
    {
        $this->seed();

        $this->artisan('vigie:jeton', ['email' => 'admin@vigie.test', 'nom' => 'grafana'])
            ->expectsOutputToContain('Jeton créé')
            ->assertSuccessful();

        $this->assertSame(1, User::firstWhere('email', 'admin@vigie.test')->tokens()->count());
        $this->assertDatabaseHas('journal', ['action' => 'utilisateur.jeton']);
    }
}
