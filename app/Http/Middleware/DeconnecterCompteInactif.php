<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un compte désactivé pendant qu'il est connecté perd l'accès à sa prochaine requête. */
class DeconnecterCompteInactif
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->actif) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Ce compte a été désactivé.']);
        }

        return $next($request);
    }
}
