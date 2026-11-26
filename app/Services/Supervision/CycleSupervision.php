<?php

namespace App\Services\Supervision;

use App\Models\Ressource;
use App\Services\Zabbix\ZabbixException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Un cycle de supervision = pour chaque ressource surveillée :
 * collecter les nouvelles mesures, puis recalculer la prévision (et alerter si besoin).
 */
class CycleSupervision
{
    public const CLE_DERNIER_CYCLE = 'vigie.dernier_cycle';

    public function __construct(
        private CollecteurMesures $collecteur,
        private ServicePrevision $previsions,
    ) {}

    /** @return array<int, array{ressource: Ressource, mesures: int, prevision: ?\App\Models\Prevision, erreur: ?string}> */
    public function executer(?Carbon $maintenant = null): array
    {
        $maintenant ??= now();
        $rapport = [];

        $ressources = Ressource::surveillees()->with('equipement')->orderBy('equipement_id')->get();

        foreach ($ressources as $ressource) {
            $rapport[] = $this->traiter($ressource, $maintenant);
        }

        Cache::forever(self::CLE_DERNIER_CYCLE, [
            'le' => $maintenant->toIso8601String(),
            'source' => $this->collecteur->source()->nom(),
            'ressources' => count($rapport),
            'mesures' => array_sum(array_column($rapport, 'mesures')),
            'erreurs' => count(array_filter(array_column($rapport, 'erreur'))),
        ]);

        return $rapport;
    }

    public function traiter(Ressource $ressource, Carbon $maintenant): array
    {
        try {
            $nb = $this->collecteur->collecter($ressource, $maintenant);
            $prevision = $this->previsions->calculer($ressource, $maintenant);

            return ['ressource' => $ressource, 'mesures' => $nb, 'prevision' => $prevision, 'erreur' => null];
        } catch (ZabbixException $e) {
            // Une ressource en échec ne bloque pas les autres
            Log::error('Cycle de supervision : '.$e->getMessage(), ['ressource' => $ressource->id]);

            return ['ressource' => $ressource, 'mesures' => 0, 'prevision' => null, 'erreur' => $e->getMessage()];
        }
    }
}
