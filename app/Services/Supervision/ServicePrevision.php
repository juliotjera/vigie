<?php

namespace App\Services\Supervision;

use App\Models\Prevision;
use App\Models\Ressource;
use App\Services\Prevision\PredicteurSaturation;
use Illuminate\Support\Carbon;

/** Calcule et enregistre la prévision d'une ressource, puis vérifie s'il faut alerter. */
class ServicePrevision
{
    public function __construct(
        private PredicteurSaturation $predicteur,
        private GestionnaireAlertes $alertes,
    ) {}

    public function calculer(Ressource $ressource, Carbon $maintenant): Prevision
    {
        $debutFenetre = $maintenant->copy()->subDays(config('vigie.prevision.fenetre_fond_jours'));

        $mesures = $ressource->mesures()
            ->where('mesuree_le', '>', $debutFenetre)
            ->where('mesuree_le', '<=', $maintenant)
            ->orderBy('mesuree_le')
            ->get(['mesuree_le', 'valeur'])
            ->map(fn ($m) => [$m->mesuree_le, $m->valeur])
            ->all();

        $precedente = $ressource->dernierePrevision()->first();

        $resultat = $this->predicteur->prevoir(
            $mesures,
            $ressource->seuil,
            $maintenant,
            $ressource->type->estCumulative(),
        );

        $prevision = $ressource->previsions()->create([
            'niveau' => $resultat->niveau,
            'tendance' => $resultat->tendance,
            'nettoyage_detecte_le' => $resultat->nettoyageDetecteLe,
            'valeur_actuelle' => $resultat->valeurActuelle,
            'pente_par_jour' => $resultat->penteParJour,
            'ordonnee' => $resultat->ordonnee,
            'fiabilite' => $resultat->fiabilite,
            'nb_mesures' => $resultat->nbMesures,
            'saturation_prevue_le' => $resultat->saturationPrevueLe,
            'calculee_le' => $maintenant,
        ]);

        $ressource->setRelation('dernierePrevision', $prevision);
        $this->alertes->verifier($ressource, $prevision, $precedente);

        return $prevision;
    }
}
