<?php

namespace App\Http\Controllers;

use App\Enums\TypeRessource;
use App\Http\Requests\RessourceRequest;
use App\Models\Equipement;
use App\Models\Journal;
use App\Models\Ressource;
use App\Services\Prevision\EvaluateurFiabilite;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RessourceController extends Controller
{
    public function show(Ressource $ressource, EvaluateurFiabilite $evaluateur): View
    {
        $ressource->load(['equipement', 'dernierePrevision']);

        return view('ressources.show', [
            'ressource' => $ressource,
            'mesures' => $ressource->mesures()
                ->where('mesuree_le', '>', now()->subDays(config('vigie.prevision.fenetre_fond_jours')))
                ->orderBy('mesuree_le')
                ->get(),
            'previsions' => $ressource->previsions()->latest('calculee_le')->latest('id')->take(10)->get(),
            'alertes' => $ressource->alertes()->with('acquereur')->latest()->take(10)->get(),
            'fiabilite' => $evaluateur->evaluer($ressource),
        ]);
    }

    public function store(RessourceRequest $request, Equipement $equipement): RedirectResponse
    {
        $ressource = $equipement->ressources()->create($request->validated());
        Journal::noter('ressource.creation', "{$ressource->libelle} sur {$equipement->nom} surveillé (seuil {$ressource->seuil} %).");

        return redirect()->route('equipements.show', $equipement)
            ->with('succes', "Ressource « {$ressource->libelle} » ajoutée. Elle sera collectée au prochain cycle.");
    }

    public function edit(Ressource $ressource): View
    {
        return view('ressources.edit', [
            'ressource' => $ressource->load('equipement'),
            'typesRessource' => TypeRessource::cases(),
        ]);
    }

    public function update(RessourceRequest $request, Ressource $ressource): RedirectResponse
    {
        $ressource->fill($request->validated());
        $ancienSeuil = $ressource->getOriginal('seuil');
        $modifie = array_keys($ressource->getDirty());
        $ressource->save();

        $cible = "{$ressource->libelle} sur {$ressource->equipement->nom}";
        if (in_array('seuil', $modifie, true)) {
            Journal::noter('ressource.seuil', "Seuil de {$cible} passé de {$ancienSeuil} % à {$ressource->seuil} %.");
        }
        if (array_diff($modifie, ['seuil']) !== []) {
            Journal::noter('ressource.modification', "{$cible} modifié (".implode(', ', array_diff($modifie, ['seuil'])).').');
        }

        return redirect()->route('ressources.show', $ressource)->with('succes', 'Ressource modifiée.');
    }

    public function destroy(Ressource $ressource): RedirectResponse
    {
        $ressource->delete();
        Journal::noter('ressource.suppression', "{$ressource->libelle} sur {$ressource->equipement->nom} n'est plus surveillé (historique supprimé).");

        return redirect()->route('equipements.show', $ressource->equipement_id)->with('succes', 'Ressource supprimée.');
    }
}
