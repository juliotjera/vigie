<?php

namespace App\Services\Prevision;

use App\Enums\Niveau;
use Illuminate\Support\Carbon;

/**
 * Prévoit la date à laquelle une ressource atteindra son seuil.
 *
 * Deux droites de tendance sont calculées :
 *  - la tendance de fond, sur toute la fenêtre reçue (7 jours) ;
 *  - la tendance récente, sur les 6 dernières heures, pour repérer une accélération
 *    soudaine (fichier de log qui explose, sauvegarde qui remplit le disque...).
 *    Elle n'est retenue que si elle est au moins deux fois plus raide que la tendance de fond,
 *    et seulement pour les ressources cumulatives (disque) : la mémoire
 *    et la bande passante varient selon l'heure de la journée, une hausse de 6 h
 *    le matin n'y annonce pas une panne.
 * La date de saturation retenue est la plus proche des deux.
 */
class PredicteurSaturation
{
    private const SECONDES_PAR_JOUR = 86400;

    private const FACTEUR_ACCELERATION = 2;

    public function __construct(
        private int $mesuresMinimum = 6,
        private int $fenetreRecenteHeures = 6,
        private int $joursCritique = 7,
        private int $joursAttention = 30,
    ) {}

    public static function depuisConfiguration(): self
    {
        $config = config('vigie.prevision');

        return new self(
            $config['mesures_minimum'],
            $config['fenetre_recente_heures'],
            $config['jours_critique'],
            $config['jours_attention'],
        );
    }

    /**
     * @param  array<int, array{0: Carbon, 1: float}>  $mesures  couples [date, valeur %], triés par date
     */
    public function prevoir(array $mesures, float $seuil, Carbon $maintenant, bool $cumulative = true): ResultatPrevision
    {
        $nb = count($mesures);
        $valeurActuelle = $nb > 0 ? $mesures[$nb - 1][1] : null;

        if ($nb < $this->mesuresMinimum) {
            return new ResultatPrevision(Niveau::Inconnu, $nb, $valeurActuelle);
        }

        // Abscisse x = nombre de jours par rapport à maintenant (négatif dans le passé)
        $points = array_map(
            fn (array $m) => [$maintenant->diffInSeconds($m[0], false) / self::SECONDES_PAR_JOUR, $m[1]],
            $mesures,
        );

        $tendances = ['fond' => RegressionLineaire::calculer($points)];

        $limiteRecente = -$this->fenetreRecenteHeures / 24;
        $pointsRecents = array_values(array_filter($points, fn (array $p) => $p[0] >= $limiteRecente));

        if ($cumulative && count($pointsRecents) >= $this->mesuresMinimum) {
            $recente = RegressionLineaire::calculer($pointsRecents);

            // Accélération réelle seulement si la pente récente est au moins le double de la pente de fond
            // (sinon ce n'est que le bruit des mesures sur une courte période)
            if ($recente->pente > max(self::FACTEUR_ACCELERATION * $tendances['fond']->pente, 0.5)) {
                $tendances['recente'] = $recente;
            }
        }

        // Seuil déjà atteint : critique immédiat, quelle que soit la tendance
        if ($valeurActuelle >= $seuil) {
            return $this->resultat(Niveau::Critique, $nb, $valeurActuelle, 'fond', $tendances['fond'], $maintenant->copy());
        }

        // Retient la tendance qui atteint le seuil le plus tôt
        $retenue = 'fond';
        $joursRestants = null;

        foreach ($tendances as $nom => $regression) {
            $x = $regression->abscissePour($seuil);

            if ($x !== null && ($joursRestants === null || $x < $joursRestants)) {
                $retenue = $nom;
                $joursRestants = max(0.0, $x);
            }
        }

        if ($joursRestants === null) {
            return $this->resultat(Niveau::Ok, $nb, $valeurActuelle, 'fond', $tendances['fond'], null);
        }

        $niveau = match (true) {
            $joursRestants < $this->joursCritique => Niveau::Critique,
            $joursRestants < $this->joursAttention => Niveau::Attention,
            default => Niveau::Ok,
        };

        $saturation = $maintenant->copy()->addSeconds((int) round($joursRestants * self::SECONDES_PAR_JOUR));

        return $this->resultat($niveau, $nb, $valeurActuelle, $retenue, $tendances[$retenue], $saturation);
    }

    private function resultat(Niveau $niveau, int $nb, float $valeur, string $tendance, ResultatRegression $r, ?Carbon $saturation): ResultatPrevision
    {
        return new ResultatPrevision(
            niveau: $niveau,
            nbMesures: $nb,
            valeurActuelle: $valeur,
            tendance: $tendance,
            penteParJour: $r->pente,
            ordonnee: $r->ordonnee,
            fiabilite: round($r->r2, 3),
            saturationPrevueLe: $saturation,
        );
    }
}
