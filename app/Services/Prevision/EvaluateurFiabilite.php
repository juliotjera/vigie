<?php

namespace App\Services\Prevision;

use App\Models\Ressource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Mesure la fiabilité réelle de la méthode par validation glissante (« backtesting ») :
 * on se replace à une date passée, on calcule la prévision avec les seules mesures connues à ce moment,
 * puis on compare la valeur prévue 24 h et 72 h plus tard avec la valeur réellement mesurée.
 *
 * Aucune donnée n'est inventée : le test utilise l'historique déjà enregistré.
 */
class EvaluateurFiabilite
{
    /** Horizons testés, en jours. */
    public const HORIZONS = ['h24' => 1, 'h72' => 3];

    private const PAS_HEURES = 12;

    private const TOLERANCE_SECONDES = 1800;

    public function __construct(private PredicteurSaturation $predicteur) {}

    /**
     * @return array{h24: ?float, h72: ?float, nb_tests: int}|null null si l'historique est trop court
     */
    public function evaluer(Ressource $ressource, ?Carbon $maintenant = null): ?array
    {
        $maintenant ??= now();

        return Cache::remember(
            "vigie.fiabilite.{$ressource->id}.".intdiv($maintenant->getTimestamp(), 600),
            600,
            fn () => $this->calculer($ressource, $maintenant),
        );
    }

    private function calculer(Ressource $ressource, Carbon $maintenant): ?array
    {
        $fenetre = config('vigie.prevision.fenetre_fond_jours');

        $mesures = $ressource->mesures()
            ->where('mesuree_le', '>', $maintenant->copy()->subDays($fenetre + 7))
            ->where('mesuree_le', '<=', $maintenant)
            ->orderBy('mesuree_le')
            ->get(['mesuree_le', 'valeur'])
            ->map(fn ($m) => [$m->mesuree_le, $m->valeur])
            ->all();

        if (count($mesures) < 2) {
            return null;
        }

        $dates = array_map(fn ($m) => $m[0]->getTimestamp(), $mesures);
        $erreurs = array_fill_keys(array_keys(self::HORIZONS), []);
        $nbTests = 0;

        // Dates de départ : toutes les 12 h, sur la semaine écoulée
        for ($t0 = $maintenant->copy()->subDays(7); $t0->lt($maintenant->copy()->subDay()); $t0->addHours(self::PAS_HEURES)) {
            $debut = $t0->getTimestamp() - $fenetre * 86400;
            $connues = array_values(array_filter($mesures, fn ($m) => $m[0]->getTimestamp() > $debut && $m[0]->lte($t0)));

            $prevision = $this->predicteur->prevoir($connues, $ressource->seuil, $t0, $ressource->type->estCumulative());

            if ($prevision->penteParJour === null) {
                continue;
            }

            $nbTests++;

            foreach (self::HORIZONS as $cle => $jours) {
                $cible = $t0->getTimestamp() + $jours * 86400;
                $reelle = $this->valeurA($mesures, $dates, $cible);

                if ($reelle !== null) {
                    $prevue = min(100, max(0, $prevision->ordonnee + $prevision->penteParJour * $jours));
                    $erreurs[$cle][] = abs($prevue - $reelle);
                }
            }
        }

        if ($nbTests === 0) {
            return null;
        }

        return [
            'h24' => $erreurs['h24'] ? round(array_sum($erreurs['h24']) / count($erreurs['h24']), 2) : null,
            'h72' => $erreurs['h72'] ? round(array_sum($erreurs['h72']) / count($erreurs['h72']), 2) : null,
            'nb_tests' => $nbTests,
        ];
    }

    /** Valeur mesurée la plus proche de $cible (recherche dichotomique), à 30 minutes près. */
    private function valeurA(array $mesures, array $dates, int $cible): ?float
    {
        $bas = 0;
        $haut = count($dates) - 1;

        while ($bas < $haut) {
            $milieu = intdiv($bas + $haut, 2);
            $dates[$milieu] < $cible ? $bas = $milieu + 1 : $haut = $milieu;
        }

        $meilleur = $bas;
        if ($bas > 0 && abs($dates[$bas - 1] - $cible) < abs($dates[$bas] - $cible)) {
            $meilleur = $bas - 1;
        }

        return abs($dates[$meilleur] - $cible) <= self::TOLERANCE_SECONDES ? $mesures[$meilleur][1] : null;
    }

    /** Appréciation lisible d'une erreur moyenne (en points de pourcentage). */
    public static function appreciation(?float $erreur): string
    {
        return match (true) {
            $erreur === null => 'Pas encore évaluée',
            $erreur < 2 => 'Très fiable',
            $erreur < 5 => 'Fiable',
            default => 'Peu fiable : variations fortes ou irrégulières',
        };
    }
}
