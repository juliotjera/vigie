<?php

namespace App\Http\Controllers;

use App\Enums\TypeRessource;
use App\Http\Requests\EquipementRequest;
use App\Models\Equipement;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EquipementController extends Controller
{
    public function index(): View
    {
        $equipements = Equipement::with('ressources.dernierePrevision')->orderBy('nom')->get();

        return view('equipements.index', compact('equipements'));
    }

    public function show(Equipement $equipement): View
    {
        $equipement->load(['ressources.dernierePrevision', 'ressources.mesures' => fn ($q) => $q
            ->where('mesuree_le', '>', now()->subDays(config('vigie.prevision.fenetre_fond_jours')))
            ->orderBy('mesuree_le'),
        ]);

        return view('equipements.show', [
            'equipement' => $equipement,
            'typesRessource' => TypeRessource::cases(),
        ]);
    }

    public function create(): View
    {
        return view('equipements.form', ['equipement' => new Equipement(['actif' => true])]);
    }

    public function store(EquipementRequest $request): RedirectResponse
    {
        $equipement = Equipement::create($request->validated());
        Journal::noter('equipement.creation', "Équipement {$equipement->nom} ({$equipement->adresse_ip}) ajouté.");

        return redirect()->route('equipements.show', $equipement)
            ->with('succes', 'Équipement ajouté. Déclarez maintenant ses ressources à surveiller.');
    }

    public function edit(Equipement $equipement): View
    {
        return view('equipements.form', compact('equipement'));
    }

    public function update(EquipementRequest $request, Equipement $equipement): RedirectResponse
    {
        $equipement->fill($request->validated());
        $modifie = array_keys($equipement->getDirty());
        $equipement->save();

        if ($modifie !== []) {
            Journal::noter('equipement.modification', "Équipement {$equipement->nom} modifié (".implode(', ', $modifie).').');
        }

        return redirect()->route('equipements.show', $equipement)->with('succes', 'Équipement modifié.');
    }

    public function destroy(Equipement $equipement): RedirectResponse
    {
        $equipement->delete();
        Journal::noter('equipement.suppression', "Équipement {$equipement->nom} supprimé avec son historique.");

        return redirect()->route('equipements.index')->with('succes', "Équipement « {$equipement->nom} » supprimé.");
    }
}
