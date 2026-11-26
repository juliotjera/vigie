<?php

namespace App\Services\Zabbix;

use App\Enums\TypeEquipement;
use App\Enums\TypeRessource;
use App\Models\Equipement;
use App\Models\Ressource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importe dans Vigie les hôtes de Zabbix et leurs items utiles (disque, mémoire, WAN).
 * Peut être relancé sans risque : les enregistrements existants sont mis à jour, pas dupliqués.
 */
class SynchroniseurZabbix
{
    private const LIBELLES = [
        'disque' => 'Disque /',
        'ram' => 'Mémoire',
        'wan' => 'Bande passante WAN',
    ];

    public function __construct(private ClientZabbix $client) {}

    /** @return array{equipements: int, ressources: int} */
    public function synchroniser(): array
    {
        $hotes = $this->client->hotes();
        $cles = config('vigie.zabbix.cles');
        $items = $this->client->items(array_merge(...array_values($cles)));

        return DB::transaction(function () use ($hotes, $items, $cles) {
            $equipements = [];

            foreach ($hotes as $hote) {
                $equipements[$hote['hostid']] = Equipement::updateOrCreate(
                    ['zabbix_hostid' => $hote['hostid']],
                    [
                        'nom' => $hote['host'],
                        'adresse_ip' => $hote['interfaces'][0]['ip'] ?? '0.0.0.0',
                        'type' => $this->deviner($hote['host']),
                        'description' => $hote['name'] !== $hote['host'] ? $hote['name'] : null,
                    ],
                );
            }

            $nbRessources = 0;

            foreach ($items as $item) {
                $equipement = $equipements[$item['hostid']] ?? null;
                $type = $this->typeDeCle($item['key_'], $cles);

                if ($equipement === null || $type === null) {
                    continue;
                }

                $ressource = Ressource::firstOrNew([
                    'equipement_id' => $equipement->id,
                    'libelle' => self::LIBELLES[$type->value],
                ]);
                $ressource->type = $type;
                $ressource->zabbix_itemid = $item['itemid'];
                $ressource->seuil ??= $type->seuilParDefaut();
                $ressource->save();
                $nbRessources++;
            }

            return ['equipements' => count($equipements), 'ressources' => $nbRessources];
        });
    }

    private function deviner(string $nomHote): TypeEquipement
    {
        return Str::contains(Str::lower($nomHote), ['pfsense', 'opnsense', 'fw', 'pare-feu'])
            ? TypeEquipement::PareFeu
            : TypeEquipement::Serveur;
    }

    private function typeDeCle(string $cle, array $cles): ?TypeRessource
    {
        foreach ($cles as $type => $liste) {
            if (in_array($cle, $liste, true)) {
                return TypeRessource::from($type);
            }
        }

        return null;
    }
}
