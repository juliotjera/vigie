<?php

namespace App\Http\Controllers;

use App\Enums\Niveau;
use App\Models\Alerte;
use App\Models\Journal;
use App\Models\Ressource;
use App\Services\Prevision\EvaluateurFiabilite;
use Illuminate\View\View;

/** Rapport hebdomadaire imprimable (le navigateur l'enregistre en PDF : aucune bibliothèque nécessaire). */
class RapportController extends Controller
{
    public function __invoke(EvaluateurFiabilite $evaluateur): View
    {
        $fin = now();
        $debut = $fin->copy()->subDays(7);

        $ressources = Ressource::surveillees()->with(['equipement', 'dernierePrevision'])->get();

        $aTraiter = $ressources
            ->filter(fn (Ressource $r) => in_array($r->dernierePrevision?->niveau, [Niveau::Critique, Niveau::Attention], true))
            ->sortBy(fn (Ressource $r) => $r->dernierePrevision->saturation_prevue_le?->getTimestamp() ?? 0)
            ->values();

        $alertes = Alerte::with(['ressource.equipement', 'acquereur'])
            ->whereBetween('created_at', [$debut, $fin])
            ->orderBy('created_at')
            ->get();

        $prisesEnCharge = $alertes->whereNotNull('acquittee_le');
        $delaiMoyen = $prisesEnCharge->isNotEmpty()
            ? (int) round($prisesEnCharge->avg(fn (Alerte $a) => $a->created_at->diffInMinutes($a->acquittee_le)))
            : null;

        $fiabilites = $ressources->map(fn (Ressource $r) => $evaluateur->evaluer($r)['h24'] ?? null)->filter(fn ($v) => $v !== null);

        return view('rapport', [
            'debut' => $debut,
            'fin' => $fin,
            'ressources' => $ressources,
            'aTraiter' => $aTraiter,
            'alertes' => $alertes,
            'nbPrisesEnCharge' => $prisesEnCharge->count(),
            'delaiMoyen' => $delaiMoyen,
            'fiabilite' => $fiabilites->isNotEmpty() ? round($fiabilites->avg(), 1) : null,
            'evenements' => Journal::with('utilisateur')
                ->whereBetween('created_at', [$debut, $fin])
                ->where(fn ($q) => $q->where('action', 'like', 'maintenance.%')->orWhere('action', 'like', 'ressource.%')->orWhere('action', 'like', 'equipement.%'))
                ->orderBy('created_at')
                ->get(),
        ]);
    }
}
