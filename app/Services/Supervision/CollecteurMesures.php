<?php

namespace App\Services\Supervision;

use App\Models\Mesure;
use App\Models\Ressource;
use App\Services\Sources\SourceMetriques;
use Illuminate\Support\Carbon;

/** Récupère les nouvelles mesures d'une ressource auprès de la source et les enregistre. */
class CollecteurMesures
{
    public function __construct(private SourceMetriques $source) {}

    public function source(): SourceMetriques
    {
        return $this->source;
    }

    /** @return int nombre de mesures récupérées */
    public function collecter(Ressource $ressource, Carbon $maintenant): int
    {
        // Première collecte : on récupère l'historique déjà présent dans la source
        $depuis = $ressource->derniere_collecte_le
            ?? $maintenant->copy()->subDays(config('vigie.historique_initial_jours'));

        $mesures = $this->source->mesures($ressource, $depuis, $maintenant);

        if ($mesures === []) {
            return 0;
        }

        $lignes = array_map(fn (array $m) => [
            'ressource_id' => $ressource->id,
            'mesuree_le' => $m[0],
            'valeur' => $m[1],
        ], $mesures);

        // insertOrIgnore + index unique (ressource_id, mesuree_le) : une mesure n'est jamais enregistrée deux fois
        foreach (array_chunk($lignes, 500) as $paquet) {
            Mesure::insertOrIgnore($paquet);
        }

        $ressource->update(['derniere_collecte_le' => end($mesures)[0]]);

        return count($mesures);
    }
}
