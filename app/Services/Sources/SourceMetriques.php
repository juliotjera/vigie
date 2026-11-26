<?php

namespace App\Services\Sources;

use App\Models\Ressource;
use Illuminate\Support\Carbon;

/**
 * Contrat commun aux sources de métriques (patron Stratégie) :
 * le reste de l'application ne sait pas si les mesures viennent de Zabbix ou de la simulation.
 */
interface SourceMetriques
{
    public function nom(): string;

    /**
     * Mesures de la ressource entre $depuis (exclu) et $jusqua (inclus), triées par date.
     *
     * @return array<int, array{0: Carbon, 1: float}> couples [date, valeur en %]
     */
    public function mesures(Ressource $ressource, Carbon $depuis, Carbon $jusqua): array;
}
