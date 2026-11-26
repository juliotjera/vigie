<?php

namespace App\Http\Controllers;

use App\Enums\TypeRessource;
use App\Http\Requests\RessourceRequest;
use App\Models\Equipement;
use App\Models\Ressource;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RessourceController extends Controller
{
    public function show(Ressource $ressource): View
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
        ]);
    }

    public function store(RessourceRequest $request, Equipement $equipement): RedirectResponse
    {
        $ressource = $equipement->ressources()->create($request->validated());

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
        $ressource->update($request->validated());

        return redirect()->route('ressources.show', $ressource)->with('succes', 'Ressource modifiée.');
    }

    public function destroy(Ressource $ressource): RedirectResponse
    {
        $ressource->delete();

        return redirect()->route('equipements.show', $ressource->equipement_id)->with('succes', 'Ressource supprimée.');
    }
}
