<?php

namespace App\Http\Controllers;

use App\Models\Ressource;
use App\Services\Prevision\EvaluateurFiabilite;
use Illuminate\View\View;

class FiabiliteController extends Controller
{
    public function __invoke(EvaluateurFiabilite $evaluateur): View
    {
        $lignes = Ressource::surveillees()
            ->with('equipement')
            ->get()
            ->map(fn (Ressource $r) => ['ressource' => $r, 'resultat' => $evaluateur->evaluer($r)])
            ->sortBy(fn ($l) => $l['resultat']['h24'] ?? PHP_INT_MAX)
            ->values();

        $evaluees = $lignes->pluck('resultat')->filter(fn ($r) => $r && $r['h24'] !== null);

        return view('fiabilite', [
            'lignes' => $lignes,
            'moyenne24' => $evaluees->isNotEmpty() ? round($evaluees->avg('h24'), 1) : null,
            'moyenne72' => $evaluees->isNotEmpty() ? round($evaluees->avg('h72'), 1) : null,
        ]);
    }
}
