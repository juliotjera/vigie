<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'Tableau de bord') · Vigie</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230f1b2d'/%3E%3Cpath d='M6 21l6-7 5 4 9-10' fill='none' stroke='%2360a5fa' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/vigie.css') }}">
</head>
<body>
<header class="barre">
    <div class="barre-contenu">
        <a href="{{ route('tableau-de-bord') }}" class="logo">
            <x-logo />
            <span>Vigie<small>Prévision de saturation</small></span>
        </a>

        <nav class="nav">
            <a href="{{ route('tableau-de-bord') }}" @class(['actif' => request()->routeIs('tableau-de-bord')])>Tableau de bord</a>
            <a href="{{ route('equipements.index') }}" @class(['actif' => request()->routeIs('equipements.*', 'ressources.*')])>Équipements</a>
            <a href="{{ route('alertes.index') }}" @class(['actif' => request()->routeIs('alertes.*')])>
                Alertes
                @if ($nbAlertesActives > 0)<span class="pastille">{{ $nbAlertesActives }}</span>@endif
            </a>
        </nav>

        <div class="utilisateur">
            <span class="source" title="Origine des métriques (VIGIE_SOURCE)">{{ $nomSource }}</span>
            <span>{{ auth()->user()->name }} <span class="discret">· {{ auth()->user()->role }}</span></span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="lien-barre" type="submit">Déconnexion</button>
            </form>
        </div>
    </div>
</header>

<main class="conteneur">
    @if (session('succes'))
        <div class="message-flash succes">{{ session('succes') }}</div>
    @endif

    @yield('contenu')
</main>
</body>
</html>
