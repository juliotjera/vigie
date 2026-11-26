<?php

namespace App\Http\Controllers;

use App\Http\Requests\UtilisateurRequest;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Comptes de l'équipe. Pas de suppression : un compte est désactivé, pour garder le journal lisible. */
class UtilisateurController extends Controller
{
    public function index(): View
    {
        return view('utilisateurs.index', [
            'utilisateurs' => User::orderByDesc('actif')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('utilisateurs.form', ['utilisateur' => new User(['role' => User::ROLE_LECTEUR, 'actif' => true])]);
    }

    public function store(UtilisateurRequest $request): RedirectResponse
    {
        $utilisateur = User::create($request->validated());

        Journal::noter('utilisateur.creation', "Compte créé pour {$utilisateur->name} ({$utilisateur->email}), {$utilisateur->libelleRole()}.");

        return redirect()->route('utilisateurs.index')->with('succes', "Compte de {$utilisateur->name} créé.");
    }

    public function edit(User $utilisateur): View
    {
        return view('utilisateurs.form', compact('utilisateur'));
    }

    public function update(UtilisateurRequest $request, User $utilisateur): RedirectResponse
    {
        $donnees = $request->validated();

        if (blank($donnees['password'] ?? null)) {
            unset($donnees['password']); // champ laissé vide : mot de passe inchangé
        }

        $utilisateur->fill($donnees);
        $changements = $this->decrireChangements($utilisateur);
        $utilisateur->save();

        if ($changements !== []) {
            Journal::noter('utilisateur.modification', "Compte de {$utilisateur->name} : ".implode(', ', $changements).'.');
        }

        return redirect()->route('utilisateurs.index')->with('succes', "Compte de {$utilisateur->name} enregistré.");
    }

    private function decrireChangements(User $utilisateur): array
    {
        $changements = [];

        if ($utilisateur->isDirty('role')) {
            $changements[] = 'rôle « '.$utilisateur->libelleRole().' »';
        }
        if ($utilisateur->isDirty('actif')) {
            $changements[] = $utilisateur->actif ? 'réactivé' : 'désactivé';
        }
        if ($utilisateur->isDirty('password')) {
            $changements[] = 'mot de passe changé';
        }
        if ($utilisateur->isDirty(['name', 'email'])) {
            $changements[] = 'identité modifiée';
        }

        return $changements;
    }
}
