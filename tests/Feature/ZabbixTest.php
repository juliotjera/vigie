<?php

namespace Tests\Feature;

use App\Enums\TypeEquipement;
use App\Enums\TypeRessource;
use App\Models\Equipement;
use App\Models\Ressource;
use App\Services\Sources\SourceMetriques;
use App\Services\Sources\SourceZabbix;
use App\Services\Zabbix\ClientZabbix;
use App\Services\Zabbix\SynchroniseurZabbix;
use App\Services\Zabbix\ZabbixException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** L'API Zabbix est simulée avec Http::fake() : les tests ne dépendent pas de la maquette. */
class ZabbixTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://zabbix.test/zabbix/api_jsonrpc.php';

    protected function setUp(): void
    {
        parent::setUp();
        config(['vigie.zabbix.url' => 'http://zabbix.test/zabbix', 'vigie.zabbix.token' => 'jeton-test']);
    }

    public function test_envoie_une_requete_json_rpc_avec_le_jeton(): void
    {
        Http::fake([self::URL => Http::response(['jsonrpc' => '2.0', 'result' => [['hostid' => '10084']], 'id' => 1])]);

        $resultat = app(ClientZabbix::class)->hotes();

        $this->assertSame('10084', $resultat[0]['hostid']);
        Http::assertSent(fn (Request $r) => $r->url() === self::URL
            && $r->hasHeader('Authorization', 'Bearer jeton-test')
            && $r['jsonrpc'] === '2.0'
            && $r['method'] === 'host.get');
    }

    public function test_une_erreur_zabbix_leve_une_exception(): void
    {
        Http::fake([self::URL => Http::response([
            'jsonrpc' => '2.0',
            'error' => ['code' => -32602, 'message' => 'Invalid params.', 'data' => 'Not authorized.'],
            'id' => 1,
        ])]);

        $this->expectException(ZabbixException::class);
        $this->expectExceptionMessage('Not authorized.');

        app(ClientZabbix::class)->hotes();
    }

    public function test_jeton_manquant(): void
    {
        config(['vigie.zabbix.token' => null]);

        $this->expectException(ZabbixException::class);

        app(ClientZabbix::class)->hotes();
    }

    public function test_la_source_zabbix_convertit_l_historique(): void
    {
        Http::fake([self::URL => Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => [
            ['itemid' => '42', 'clock' => '1795670000', 'value' => '71.2345', 'ns' => '0'],
            ['itemid' => '42', 'clock' => '1795670060', 'value' => '71.5', 'ns' => '0'],
        ]])]);

        $ressource = Ressource::factory()->create(['zabbix_itemid' => '42']);
        $mesures = app(SourceZabbix::class)->mesures($ressource, Carbon::createFromTimestamp(1795669000), Carbon::createFromTimestamp(1795671000));

        $this->assertCount(2, $mesures);
        $this->assertSame(1795670000, $mesures[0][0]->getTimestamp());
        $this->assertSame(71.23, $mesures[0][1]);
        Http::assertSent(function (Request $r) {
            $corps = json_decode($r->body(), true);

            return $corps['method'] === 'history.get'
                && $corps['params']['itemids'] === ['42']
                && $corps['params']['time_from'] === 1795669001;
        });
    }

    public function test_le_conteneur_choisit_la_source_selon_la_configuration(): void
    {
        config(['vigie.source' => 'zabbix']);
        $this->assertSame('Zabbix', app(SourceMetriques::class)->nom());

        config(['vigie.source' => 'simulation']);
        $this->assertSame('Simulation', app(SourceMetriques::class)->nom());
    }

    public function test_la_synchronisation_importe_hotes_et_items_sans_doublon(): void
    {
        Http::fake(function (Request $requete) {
            return Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => match ($requete['method']) {
                'host.get' => [
                    ['hostid' => '10501', 'host' => 'pfsense', 'name' => 'Pare-feu', 'interfaces' => [['ip' => '192.168.10.1']]],
                    ['hostid' => '10502', 'host' => 'srv-web', 'name' => 'srv-web', 'interfaces' => [['ip' => '192.168.20.10']]],
                ],
                'item.get' => [
                    ['itemid' => '9001', 'hostid' => '10501', 'key_' => 'vigie.wan.utilisation', 'name' => 'WAN'],
                    ['itemid' => '9002', 'hostid' => '10502', 'key_' => 'vfs.fs.dependent.size[/,pused]', 'name' => 'Disque'],
                    ['itemid' => '9003', 'hostid' => '10502', 'key_' => 'vm.memory.utilization', 'name' => 'RAM'],
                ],
            }]);
        });

        $synchroniseur = app(SynchroniseurZabbix::class);
        $this->assertSame(['equipements' => 2, 'ressources' => 3], $synchroniseur->synchroniser());
        $synchroniseur->synchroniser(); // relancer ne crée pas de doublons

        $this->assertSame(2, Equipement::count());
        $this->assertSame(3, Ressource::count());
        $this->assertSame(TypeEquipement::PareFeu, Equipement::firstWhere('nom', 'pfsense')->type);
        $this->assertDatabaseHas('ressources', ['libelle' => 'Bande passante WAN', 'type' => TypeRessource::Wan->value, 'zabbix_itemid' => '9001', 'seuil' => 85]);
        $this->assertDatabaseHas('ressources', ['libelle' => 'Disque /', 'zabbix_itemid' => '9002', 'seuil' => 90]);
    }
}
