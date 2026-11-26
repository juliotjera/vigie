@extends('layouts.app')

@section('titre', 'Fiabilité des prévisions')

@php($nombre = fn (?float $v) => $v === null ? 'Inconnue' : number_format($v, 1, ',', ' ').' pt')

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Fiabilité des prévisions</h1>
            <p class="resume">
                Vigie se replace à une date passée, calcule sa prévision avec les seules mesures connues à ce moment,
                puis la compare à ce qui s'est réellement passé 24 h et 72 h plus tard. L'écart est exprimé en points de pourcentage.
            </p>
        </div>
    </div>

    @if ($moyenne24 !== null)
        <p class="chiffre-cle">
            En moyenne, la prévision à 24 h se trompe de <strong>{{ $nombre($moyenne24) }}</strong>,
            celle à 72 h de <strong>{{ $nombre($moyenne72) }}</strong>.
        </p>
    @endif

    <div class="tableau-defilant">
        <table class="tableau">
            <thead>
            <tr>
                <th scope="col">Ressource</th>
                <th scope="col" class="nombre">Écart moyen à 24 h</th>
                <th scope="col" class="nombre">Écart moyen à 72 h</th>
                <th scope="col" class="nombre">Essais</th>
                <th scope="col">Appréciation</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($lignes as ['ressource' => $ressource, 'resultat' => $resultat])
                <tr class="ligne-lien">
                    <td>
                        <a class="lien-principal" href="{{ route('ressources.show', $ressource) }}">{{ $ressource->equipement->nom }}</a>
                        <span class="sous-ligne">{{ $ressource->libelle }}</span>
                    </td>
                    <td class="nombre">{{ $nombre($resultat['h24'] ?? null) }}</td>
                    <td class="nombre">{{ $nombre($resultat['h72'] ?? null) }}</td>
                    <td class="nombre">{{ $resultat['nb_tests'] ?? 0 }}</td>
                    <td>{{ \App\Services\Prevision\EvaluateurFiabilite::appreciation($resultat['h24'] ?? null) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <section class="explication-bas">
        <h2>Comment lire ce tableau</h2>
        <p>Un écart de 1 point signifie que, pour un disque annoncé à 80 % le lendemain, la valeur réelle était entre 79 et 81 %.
            Les disques, qui se remplissent régulièrement, sont en général très fiables. La mémoire et la bande passante varient
            selon l'heure de la journée : l'écart y est plus grand, et leurs dates de saturation sont à prendre comme un ordre de grandeur.
            Un incident ou un nettoyage récent augmente aussi l'écart, puisque personne ne pouvait le prévoir.</p>
    </section>
@endsection
