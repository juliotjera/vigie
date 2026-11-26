@extends('layouts.app')

@section('titre', 'Équipements')

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Équipements</h1>
            <p class="resume">Hôtes supervisés par Zabbix et analysés par Vigie, avec l'utilisation actuelle de chaque ressource.</p>
        </div>
        @can('administrer')
            <a class="bouton principal" href="{{ route('equipements.create') }}">Ajouter un équipement</a>
        @endcan
    </div>

    <section class="panneau">
        @if ($equipements->isEmpty())
            <p class="panneau-vide">
                Aucun équipement. Importez-les depuis Zabbix avec <code>php artisan vigie:synchroniser</code>
                @can('administrer') ou <a href="{{ route('equipements.create') }}">ajoutez-en un à la main</a>@endcan.
            </p>
        @else
            <div class="tableau-defilant">
                <table class="tableau">
                    <thead>
                    <tr>
                        <th scope="col">Équipement</th>
                        <th scope="col">Adresse IP</th>
                        <th scope="col">Ressources surveillées</th>
                        <th scope="col">État le plus grave</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($equipements as $equipement)
                        @php($pire = $equipement->ressources->map(fn ($r) => $r->dernierePrevision?->niveau)->filter()->sortByDesc(fn ($n) => $n->gravite())->first())
                        <tr class="ligne-lien">
                            <td>
                                <a class="lien-principal" href="{{ route('equipements.show', $equipement) }}">{{ $equipement->nom }}</a>
                                <span class="sous-ligne">{{ $equipement->type->libelle() }}@if ($equipement->description), {{ $equipement->description }}@endif</span>
                            </td>
                            <td><span class="adresse">{{ $equipement->adresse_ip }}</span></td>
                            <td style="min-width:280px">
                                @forelse ($equipement->ressources as $ressource)
                                    <div class="ressource-ligne">
                                        <span class="petit secondaire">{{ $ressource->libelle }}</span>
                                        <x-jauge :ressource="$ressource" :prevision="$ressource->dernierePrevision" />
                                    </div>
                                @empty
                                    <span class="discret petit">Aucune</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($equipement->actif)
                                    <x-badge-niveau :niveau="$pire" />
                                @else
                                    <span class="discret">Non surveillé</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
