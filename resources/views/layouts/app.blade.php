<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'Vue d\'ensemble') – Vigie</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%232e3d9e'/%3E%3Cpath d='M6 22h20' stroke='%238d97d6' stroke-width='2'/%3E%3Cpath d='M7 19l6-6 5 3 7-8' fill='none' stroke='%23fff' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/vigie.css') }}">
    <script>
        // Thème choisi par l'utilisateur, appliqué avant l'affichage pour éviter un flash
        try { var t = localStorage.getItem('vigie-theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}
    </script>
</head>
<body>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>

<header class="entete-site">
    <div class="entete-site-contenu">
        <a href="{{ route('tableau-de-bord') }}" class="marque"><x-logo /> Vigie</a>

        <nav class="navigation" aria-label="Navigation principale">
            <a href="{{ route('tableau-de-bord') }}" @if (request()->routeIs('tableau-de-bord')) aria-current="page" @endif>Vue d'ensemble</a>
            <a href="{{ route('equipements.index') }}" @if (request()->routeIs('equipements.*', 'ressources.*')) aria-current="page" @endif>Équipements</a>
            <a href="{{ route('alertes.index') }}" @if (request()->routeIs('alertes.*')) aria-current="page" @endif>
                Alertes
                @if ($nbAlertesActives > 0)
                    <span class="compteur">{{ $nbAlertesActives }}<span class="visuellement-cache"> à traiter</span></span>
                @endif
            </a>
            <a href="{{ route('fiabilite') }}" @if (request()->routeIs('fiabilite')) aria-current="page" @endif>Fiabilité</a>
            <a href="{{ route('rapport') }}" @if (request()->routeIs('rapport')) aria-current="page" @endif>Rapport</a>
            @can('administrer')
                <span class="separateur-nav" aria-hidden="true"></span>
                <a href="{{ route('utilisateurs.index') }}" @if (request()->routeIs('utilisateurs.*')) aria-current="page" @endif>Comptes</a>
                <a href="{{ route('journal') }}" @if (request()->routeIs('journal')) aria-current="page" @endif>Journal</a>
            @endcan
        </nav>

        <div class="session">
            <span @class(['fraicheur', 'en-retard' => $donneesEnRetard])
                  title="Source des mesures : {{ $nomSource }}{{ $dernierCycle ? ', dernier cycle le '.$dernierCycle->translatedFormat('j F à H \h i') : '' }}">
                @if ($dernierCycle)
                    {{ $donneesEnRetard ? 'En retard' : 'À jour' }}, {{ $dernierCycle->diffForHumans(['short' => true]) }}
                @else
                    Aucune collecte
                @endif
            </span>
            <span class="utilisateur">
                {{ auth()->user()->name }}
                <small>{{ auth()->user()->libelleRole() }}</small>
            </span>
            <button class="bouton-texte" type="button" id="bascule-theme">Thème</button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="bouton-texte" type="submit">Se déconnecter</button>
            </form>
        </div>
    </div>
</header>

<main class="page" id="contenu">
    @if (session('succes'))
        <p class="message-flash" role="status">{{ session('succes') }}</p>
    @endif

    @yield('contenu')
</main>

<script>
    (function () {
        var bouton = document.getElementById('bascule-theme');
        var racine = document.documentElement;
        var sombre = function () {
            return racine.dataset.theme ? racine.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
        };
        var libeller = function () { bouton.textContent = sombre() ? 'Thème clair' : 'Thème sombre'; };
        bouton.addEventListener('click', function () {
            racine.dataset.theme = sombre() ? 'light' : 'dark';
            try { localStorage.setItem('vigie-theme', racine.dataset.theme); } catch (e) {}
            libeller();
        });
        libeller();
    })();
</script>
@stack('scripts')
</body>
</html>
