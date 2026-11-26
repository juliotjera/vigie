@extends('layouts.app')

@section('titre', 'Journal')

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Journal</h1>
            <p class="resume">Toutes les actions sur Vigie : connexions, changements de seuil, maintenances, prises en charge. Rien n'y est modifiable.</p>
        </div>
    </div>

    <nav class="onglets" aria-label="Filtrer le journal">
        @foreach ($filtres as $cle => $libelle)
            <a href="{{ route('journal', array_filter(['action' => $cle])) }}" @if (($filtre ?? '') === $cle) aria-current="page" @endif>{{ $libelle }}</a>
        @endforeach
    </nav>

    @if ($entrees->isEmpty())
        <p class="panneau-vide">Aucune entrée.</p>
    @else
        <div class="tableau-defilant">
            <table class="tableau">
                <thead>
                <tr><th scope="col">Date</th><th scope="col">Auteur</th><th scope="col">Action</th><th scope="col">Adresse IP</th></tr>
                </thead>
                <tbody>
                @foreach ($entrees as $entree)
                    <tr>
                        <td class="sans-retour"><time datetime="{{ $entree->created_at->toIso8601String() }}">{{ $entree->created_at->translatedFormat('j M Y, H \h i') }}</time></td>
                        <td class="sans-retour">{{ $entree->utilisateur?->name ?? ($entree->action === 'connexion.echec' ? 'Inconnu' : 'Système') }}</td>
                        <td>{{ $entree->description }}</td>
                        <td><span class="adresse">{{ $entree->adresse_ip ?? '' }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($entrees->hasPages())
            <nav class="pagination" aria-label="Pages">
                @if ($entrees->previousPageUrl())<a href="{{ $entrees->previousPageUrl() }}">Page précédente</a>@else<span></span>@endif
                <span class="discret">Page {{ $entrees->currentPage() }} sur {{ $entrees->lastPage() }}</span>
                @if ($entrees->nextPageUrl())<a href="{{ $entrees->nextPageUrl() }}">Page suivante</a>@else<span></span>@endif
            </nav>
        @endif
    @endif
@endsection
