<?php

namespace App\View\Components;

use App\Models\Ressource;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Échéancier des saturations : place chaque ressource sur un axe de 30 jours, à sa date prévue.
 *
 * L'échelle est en deux segments pour que l'urgent reste lisible :
 * les 7 premiers jours occupent la moitié de la largeur, les jours 7 à 30 l'autre moitié.
 */
class Echeancier extends Component
{
    public const HORIZON_JOURS = 30;

    private const JOURS_ZONE_PROCHE = 7;

    /** Écart minimal (en % de largeur) entre deux étiquettes d'une même ligne. */
    private const ECART_ETIQUETTES = 24;

    /** @var array<int, array{ressource: Ressource, position: float, ligne: int, jours: float, aDroite: bool}> */
    public array $points = [];

    public int $nbLignes = 1;

    public int $auDela = 0;

    public array $graduations = [];

    /** Position (en %) de la limite des 7 jours. */
    public float $limiteCritique = 50;

    /**
     * @param  Collection<int, Ressource>  $ressources  avec la relation dernierePrevision chargée
     */
    public function __construct(public Collection $ressources)
    {
        $candidats = [];

        foreach ($ressources as $ressource) {
            $p = $ressource->dernierePrevision;

            if ($p?->saturation_prevue_le === null) {
                continue;
            }

            $jours = max(0, $p->calculee_le->diffInSeconds($p->saturation_prevue_le, false) / 86400);

            if ($jours > self::HORIZON_JOURS) {
                $this->auDela++;

                continue;
            }

            $candidats[] = ['ressource' => $ressource, 'jours' => $jours, 'position' => self::position($jours)];
        }

        usort($candidats, fn ($a, $b) => $a['position'] <=> $b['position']);

        // Répartition en lignes : une étiquette ne chevauche jamais la précédente de sa ligne
        $finDeLigne = [];
        foreach ($candidats as $c) {
            $ligne = 0;
            while (isset($finDeLigne[$ligne]) && $c['position'] - $finDeLigne[$ligne] < self::ECART_ETIQUETTES) {
                $ligne++;
            }
            $finDeLigne[$ligne] = $c['position'];
            $this->points[] = $c + ['ligne' => $ligne, 'aDroite' => $c['position'] > 76];
        }

        $this->nbLignes = max(1, count($finDeLigne));

        foreach ([0 => 'Maintenant', 2 => '2 j', 4 => '4 j', 7 => '7 j', 14 => '14 j', 21 => '21 j', 30 => '30 j'] as $j => $texte) {
            $this->graduations[] = ['position' => self::position($j), 'texte' => $texte];
        }
    }

    public static function position(float $jours): float
    {
        $moitie = 50;

        if ($jours <= self::JOURS_ZONE_PROCHE) {
            return round($jours / self::JOURS_ZONE_PROCHE * $moitie, 2);
        }

        $reste = min($jours, self::HORIZON_JOURS) - self::JOURS_ZONE_PROCHE;

        return round($moitie + $reste / (self::HORIZON_JOURS - self::JOURS_ZONE_PROCHE) * $moitie, 2);
    }

    public function render(): View
    {
        return view('components.echeancier');
    }
}
