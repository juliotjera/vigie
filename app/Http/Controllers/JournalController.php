<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __invoke(Request $request): View
    {
        $entrees = Journal::with('utilisateur')
            ->when($request->query('action'), fn ($q, $action) => $q->where('action', 'like', $action.'%'))
            ->latest('created_at')
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('journal', [
            'entrees' => $entrees,
            'filtre' => $request->query('action'),
            'filtres' => [
                '' => 'Tout',
                'connexion' => 'Connexions',
                'equipement' => 'Équipements',
                'ressource' => 'Ressources et seuils',
                'maintenance' => 'Maintenances',
                'alerte' => 'Alertes',
                'utilisateur' => 'Comptes',
            ],
        ]);
    }
}
