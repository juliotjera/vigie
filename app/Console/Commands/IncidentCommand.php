<?php

namespace App\Console\Commands;

use App\Models\Ressource;
use App\Services\Sources\SourceSimulation;
use App\Services\Supervision\CycleSupervision;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Démo sans infrastructure : simule un incident qui a commencé il y a quelques heures
 * (un fichier de log qui grossit vite, par exemple) et rejoue les mesures depuis ce moment.
 */
#[Signature('vigie:incident
    {equipement : Nom de l\'équipement, ex. srv-fichiers}
    {ressource=Disque / : Libellé de la ressource}
    {--depuis=4 : Début de l\'incident, en heures avant maintenant}
    {--pente=3 : Hausse en points de % par heure}
    {--annuler : Supprime l\'incident et rejoue les mesures normales}')]
#[Description('Simule un incident de saturation (mode simulation uniquement)')]
class IncidentCommand extends Command
{
    public function handle(CycleSupervision $cycle): int
    {
        if (config('vigie.source') !== 'simulation') {
            $this->error('Cette commande ne fonctionne qu\'avec VIGIE_SOURCE=simulation. Sur la maquette, utilisez infra/scripts/remplir-disque.sh.');

            return self::FAILURE;
        }

        $ressource = Ressource::where('libelle', $this->argument('ressource'))
            ->whereHas('equipement', fn ($q) => $q->where('nom', $this->argument('equipement')))
            ->first();

        if ($ressource === null) {
            $this->error('Ressource introuvable.');

            return self::FAILURE;
        }

        $cle = SourceSimulation::cleIncident($ressource);

        if ($this->option('annuler')) {
            $debut = Cache::get($cle)['debut'] ?? now()->subHours((int) $this->option('depuis'))->getTimestamp();
            Cache::forget($cle);
        } else {
            $debut = now()->subHours((int) $this->option('depuis'))->getTimestamp();
            Cache::forever($cle, ['debut' => $debut, 'pente_par_heure' => (float) $this->option('pente')]);
        }

        // On efface les mesures depuis le début de l'incident pour les régénérer
        $ressource->mesures()->where('mesuree_le', '>=', date('Y-m-d H:i:s', $debut))->delete();
        $ressource->update(['derniere_collecte_le' => now()->setTimestamp($debut - 1)]);

        $resultat = $cycle->traiter($ressource->load('equipement'), now());
        $prevision = $resultat['prevision'];

        $this->info($this->option('annuler') ? 'Incident annulé.' : 'Incident simulé.');
        $this->line(sprintf(
            '%s / %s : %s %% — %s — saturation %s',
            $ressource->equipement->nom,
            $ressource->libelle,
            $prevision->valeur_actuelle,
            $prevision->niveau->libelle(),
            $prevision->delaiLisible() ?? 'non prévue',
        ));

        return self::SUCCESS;
    }
}
