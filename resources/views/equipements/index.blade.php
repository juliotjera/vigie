@extends('layouts.app')

@section('titre', 'Équipements')

@section('contenu')
    <div class="entete">
        <div>
            <h1>Équipements</h1>
            <p>Hôtes de la maquette supervisés par Zabbix et analysés par Vigie.</p>
        </div>
        @can('administrer')
            <a class="bouton principal" href="{{ route('equipements.create') }}">+ Ajouter un équipement</a>
        @endcan
    </div>

    <div class="grille-cartes">
        @forelse ($equipements as $equipement)
            @php($pire = $equipement->ressources->map(fn ($r) => $r->dernierePrevision?->niveau)->filter()->sortByDesc(fn ($n) => $n->gravite())->first())
            <a href="{{ route('equipements.show', $equipement) }}" class="carte" style="color:inherit;text-decoration:none">
                <div class="carte-tete">
                    <div>
                        <h2>{{ $equipement->nom }}</h2>
                        <div class="discret petit"><span class="mono">{{ $equipement->adresse_ip }}</span> · {{ $equipement->type->libelle() }}</div>
                    </div>
                    @if ($equipement->actif)
                        <x-badge-niveau :niveau="$pire" />
                    @else
                        <span class="etiquette">Désactivé</span>
                    @endif
                </div>
                <div class="carte-corps pile" style="--gap:12px">
                    @if ($equipement->description)
                        <div class="discret petit">{{ $equipement->description }}</div>
                    @endif
                    @forelse ($equipement->ressources as $ressource)
                        <div>
                            <div class="petit" style="display:flex;justify-content:space-between;margin-bottom:4px">
                                <span>{{ $ressource->libelle }}</span>
                                <span class="discret">{{ $ressource->dernierePrevision?->delaiLisible() ?? '' }}</span>
                            </div>
                            <x-jauge :ressource="$ressource" :prevision="$ressource->dernierePrevision" />
                        </div>
                    @empty
                        <div class="discret petit">Aucune ressource déclarée.</div>
                    @endforelse
                </div>
            </a>
        @empty
            <div class="carte vide">Aucun équipement pour le moment.</div>
        @endforelse
    </div>
@endsection
