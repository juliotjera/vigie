<?php

namespace App\Console\Commands;

use App\Services\Supervision\CycleSupervision;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('vigie:cycle')]
#[Description('Collecte les mesures et recalcule les prévisions de toutes les ressources')]
class CycleCommand extends Command
{
    public function handle(CycleSupervision $cycle): int
    {
        $rapport = $cycle->executer();

        $this->table(
            ['Équipement', 'Ressource', 'Mesures', 'Actuel', 'Niveau', 'Saturation prévue'],
            array_map(fn (array $ligne) => [
                $ligne['ressource']->equipement->nom,
                $ligne['ressource']->libelle,
                $ligne['mesures'],
                $ligne['prevision']?->valeur_actuelle !== null ? $ligne['prevision']->valeur_actuelle.' %' : '—',
                $ligne['erreur'] ? 'ERREUR' : $ligne['prevision']->niveau->libelle(),
                $ligne['erreur'] ?? ($ligne['prevision']->delaiLisible() ?? 'aucune'),
            ], $rapport),
        );

        return self::SUCCESS;
    }
}
