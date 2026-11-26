<?php

namespace App\Http\Controllers;

use App\Enums\Niveau;
use App\Models\Alerte;
use App\Models\Ressource;
use App\Services\Supervision\CycleSupervision;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TableauDeBordController extends Controller
{
    public function __invoke(): View
    {
        // Les ressources les plus urgentes d'abord : par gravité, puis par date de saturation
        $ressources = Ressource::surveillees()
            ->with(['equipement', 'dernierePrevision'])
            ->get()
            ->sortBy(fn (Ressource $r) => [
                -($r->dernierePrevision?->niveau->gravite() ?? 0),
                $r->dernierePrevision?->saturation_prevue_le?->getTimestamp() ?? PHP_INT_MAX,
            ])
            ->values();

        $compteurs = collect(Niveau::cases())->mapWithKeys(fn (Niveau $n) => [
            $n->value => $ressources->filter(fn (Ressource $r) => ($r->dernierePrevision?->niveau ?? Niveau::Inconnu) === $n)->count(),
        ]);

        return view('tableau-de-bord', [
            'ressources' => $ressources,
            'compteurs' => $compteurs,
            'alertes' => Alerte::nonAcquittees()->with('ressource.equipement')->latest()->take(5)->get(),
            'nbAlertes' => Alerte::nonAcquittees()->count(),
            'dernierCycle' => Cache::get(CycleSupervision::CLE_DERNIER_CYCLE),
        ]);
    }
}
