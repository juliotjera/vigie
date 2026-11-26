<?php

namespace App\Services\Sources;

use App\Models\Ressource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Génère des mesures réalistes sans infrastructure, pour développer et faire une démo.
 *
 * valeur(t) = départ + croissance × jours + cycle × sin(jour/nuit) + bruit [+ incident]
 *
 * Le calcul est déterministe : la même ressource à la même date donne toujours la même valeur.
 */
class SourceSimulation implements SourceMetriques
{
    public function nom(): string
    {
        return 'Simulation';
    }

    public function mesures(Ressource $ressource, Carbon $depuis, Carbon $jusqua): array
    {
        $pas = config('vigie.simulation.pas_minutes') * 60;
        $profil = config('vigie.simulation.profils.'.$ressource->cleSimulation())
            ?? config('vigie.simulation.profil_defaut');
        $incident = Cache::get(self::cleIncident($ressource));

        // Le profil décrit l'évolution depuis le début de l'historique initial
        $origine = $ressource->created_at->copy()->subDays(config('vigie.historique_initial_jours'))->getTimestamp();

        $mesures = [];
        $t = (intdiv($depuis->getTimestamp(), $pas) + 1) * $pas; // première date alignée après $depuis

        for (; $t <= $jusqua->getTimestamp(); $t += $pas) {
            $valeur = $this->valeur($ressource->id, $t, $origine, $profil, $incident);
            $mesures[] = [Carbon::createFromTimestamp($t, config('app.timezone')), $valeur];
        }

        return $mesures;
    }

    /**
     * @param  array{depart: float, croissance: float, cycle: float, bruit: float, nettoyage?: array{jour: float, baisse: float}}  $profil
     * @param  array{debut: int, pente_par_heure: float}|null  $incident
     */
    private function valeur(int $id, int $t, int $origine, array $profil, ?array $incident): float
    {
        $jours = ($t - $origine) / 86400;
        $heure = (int) Carbon::createFromTimestamp($t, config('app.timezone'))->format('G');

        $valeur = $profil['depart']
            + $profil['croissance'] * $jours
            + $profil['cycle'] * sin(2 * M_PI * ($heure - 9) / 24) // pic d'activité vers 15 h
            + $profil['bruit'] * $this->aleaDeterministe($id, $t);

        // Nettoyage ponctuel (purge de logs, d'historique...) : chute brutale à une date donnée
        if (isset($profil['nettoyage']) && $jours >= $profil['nettoyage']['jour']) {
            $valeur -= $profil['nettoyage']['baisse'];
        }

        if ($incident !== null && $t >= $incident['debut']) {
            $valeur += ($t - $incident['debut']) / 3600 * $incident['pente_par_heure'];
        }

        return round(min(100, max(0, $valeur)), 2);
    }

    /** Nombre entre -1 et 1 qui dépend uniquement de la ressource et de la date. */
    private function aleaDeterministe(int $id, int $t): float
    {
        return (crc32($id.'-'.$t) % 2001) / 1000 - 1;
    }

    public static function cleIncident(Ressource $ressource): string
    {
        return 'vigie.incident.'.$ressource->id;
    }
}
