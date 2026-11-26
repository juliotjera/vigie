<?php

namespace App\Http\Controllers;

use App\Models\Alerte;
use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlerteController extends Controller
{
    public function index(Request $request): View
    {
        $alertes = Alerte::with(['ressource.equipement', 'acquereur'])
            ->when($request->query('filtre') !== 'toutes', fn ($q) => $q->nonAcquittees())
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('alertes.index', [
            'alertes' => $alertes,
            'filtre' => $request->query('filtre', 'actives'),
        ]);
    }

    public function acquitter(Request $request, Alerte $alerte): RedirectResponse
    {
        if ($alerte->acquittee_le === null) {
            $alerte->update(['acquittee_par' => $request->user()->id, 'acquittee_le' => now()]);
            Journal::noter('alerte.prise_en_charge', 'Alerte prise en charge : '.$alerte->message);
        }

        return back()->with('succes', 'Alerte prise en charge.');
    }
}
