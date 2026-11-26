<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Ressource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Suspend les alertes d'une ressource pendant une intervention prévue (sauvegarde, migration...). */
class MaintenanceController extends Controller
{
    public const DUREES = [
        '1h' => 'Une heure',
        '4h' => 'Quatre heures',
        'demain' => 'Jusqu\'à demain 8 h',
        '24h' => '24 heures',
        '7j' => 'Une semaine',
    ];

    public function store(Request $request, Ressource $ressource): RedirectResponse
    {
        $donnees = $request->validate([
            'duree' => ['required', Rule::in(array_keys(self::DUREES))],
            'motif' => ['required', 'string', 'max:120'],
        ], [], ['duree' => 'durée']);

        $jusqua = self::finDeMaintenance($donnees['duree'], now());

        $ressource->update(['maintenance_jusqua' => $jusqua, 'maintenance_motif' => $donnees['motif']]);

        Journal::noter('maintenance.debut', sprintf(
            'Alertes suspendues sur %s sur %s jusqu\'au %s : %s.',
            $ressource->libelle, $ressource->equipement->nom, $jusqua->translatedFormat('j F à H \h i'), $donnees['motif'],
        ));

        return back()->with('succes', 'Alertes suspendues jusqu\'au '.$jusqua->translatedFormat('j F à H \h i').'.');
    }

    public function destroy(Ressource $ressource): RedirectResponse
    {
        $ressource->update(['maintenance_jusqua' => now(), 'maintenance_motif' => null]);

        Journal::noter('maintenance.fin', "Alertes reprises sur {$ressource->libelle} sur {$ressource->equipement->nom}.");

        return back()->with('succes', 'Les alertes sont de nouveau actives.');
    }

    public static function finDeMaintenance(string $duree, Carbon $maintenant): Carbon
    {
        return match ($duree) {
            '1h' => $maintenant->copy()->addHour(),
            '4h' => $maintenant->copy()->addHours(4),
            'demain' => $maintenant->copy()->addDay()->setTime(8, 0),
            '24h' => $maintenant->copy()->addDay(),
            '7j' => $maintenant->copy()->addWeek(),
        };
    }
}
