<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function formulaire(): View
    {
        return view('auth.connexion');
    }

    public function connecter(Request $request): RedirectResponse
    {
        $identifiants = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Un compte désactivé est refusé avec le même message : on ne révèle pas qu'il existe
        if (! Auth::attempt([...$identifiants, 'actif' => true], $request->boolean('souvenir'))) {
            Journal::noter('connexion.echec', "Échec de connexion pour {$identifiants['email']}.");

            return back()
                ->withErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        Journal::noter('connexion', 'Connexion.');

        return redirect()->intended(route('tableau-de-bord'));
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
