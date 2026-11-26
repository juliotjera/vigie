<?php

namespace App\Services\Sources;

use App\Models\Ressource;
use App\Services\Zabbix\ClientZabbix;
use Illuminate\Support\Carbon;

/** Lit l'historique des mesures dans Zabbix (méthode history.get). */
class SourceZabbix implements SourceMetriques
{
    public function __construct(private ClientZabbix $client) {}

    public function nom(): string
    {
        return 'Zabbix';
    }

    public function mesures(Ressource $ressource, Carbon $depuis, Carbon $jusqua): array
    {
        if (blank($ressource->zabbix_itemid)) {
            return [];
        }

        $historique = $this->client->historique(
            $ressource->zabbix_itemid,
            $depuis->getTimestamp() + 1,
            $jusqua->getTimestamp(),
        );

        return array_map(fn (array $ligne) => [
            Carbon::createFromTimestamp((int) $ligne['clock'], config('app.timezone')),
            round((float) $ligne['value'], 2),
        ], $historique);
    }
}
