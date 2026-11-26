@extends('layouts.app')

@section('titre', $equipement->nom)

@section('contenu')
    <div class="entete">
        <div>
            <div class="fil"><a href="{{ route('equipements.index') }}">Équipements</a> / {{ $equipement->nom }}</div>
            <h1>{{ $equipement->nom }}</h1>
            <p>
                <span class="mono">{{ $equipement->adresse_ip }}</span> · {{ $equipement->type->libelle() }}
                @if ($equipement->description) · {{ $equipement->description }} @endif
                @if ($equipement->zabbix_hostid) · <span class="etiquette">Zabbix hostid {{ $equipement->zabbix_hostid }}</span> @endif
                @unless ($equipement->actif) · <span class="etiquette">Désactivé</span> @endunless
            </p>
        </div>
        @can('administrer')
            <div class="actions">
                <a class="bouton" href="{{ route('equipements.edit', $equipement) }}">Modifier</a>
                <form method="POST" action="{{ route('equipements.destroy', $equipement) }}" class="en-ligne"
                      onsubmit="return confirm('Supprimer {{ $equipement->nom }} et tout son historique ?')">
                    @csrf @method('DELETE')
                    <button class="bouton danger" type="submit">Supprimer</button>
                </form>
            </div>
        @endcan
    </div>

    <div class="grille-cartes" style="grid-template-columns:repeat(auto-fill,minmax(480px,1fr))">
        @forelse ($equipement->ressources as $ressource)
            @php($p = $ressource->dernierePrevision)
            <section class="carte">
                <div class="carte-tete">
                    <div>
                        <h2><a href="{{ route('ressources.show', $ressource) }}" style="color:inherit">{{ $ressource->libelle }}</a></h2>
                        <div class="discret petit">{{ $ressource->type->libelle() }} · seuil {{ $ressource->seuil }} %</div>
                    </div>
                    <x-badge-niveau :niveau="$p?->niveau" />
                </div>
                <x-graphique :ressource="$ressource" :mesures="$ressource->mesures" :prevision="$p" :hauteur="200" compact />
                <div class="stats" style="border-top:1px solid var(--bord)">
                    <div class="stat"><div class="titre">Actuel</div><div class="valeur">{{ $p?->valeur_actuelle !== null ? number_format($p->valeur_actuelle, 1, ',', ' ').' %' : '—' }}</div></div>
                    <div class="stat"><div class="titre">Tendance</div><div class="valeur"><x-tendance :prevision="$p" /></div></div>
                    <div class="stat"><div class="titre">Saturation</div><div class="valeur" style="font-size:1rem"><x-saturation :prevision="$p" /></div></div>
                </div>
            </section>
        @empty
            <div class="carte vide">Aucune ressource déclarée pour cet équipement.</div>
        @endforelse
    </div>

    @can('administrer')
        <section class="carte" style="margin-top:22px;max-width:760px">
            <div class="carte-tete"><h2>Ajouter une ressource à surveiller</h2></div>
            <form method="POST" action="{{ route('ressources.store', $equipement) }}" class="carte-corps formulaire colonnes">
                @csrf
                <x-champ nom="type" libelle="Type" type="select">
                    @foreach ($typesRessource as $type)
                        <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->libelle() }}</option>
                    @endforeach
                </x-champ>
                <x-champ nom="libelle" libelle="Libellé" placeholder="Disque /var" required />
                <x-champ nom="seuil" libelle="Seuil d'alerte (%)" type="number" min="50" max="100" valeur="90" required />
                <x-champ nom="zabbix_itemid" libelle="Item Zabbix (itemid)" aide="Laisser vide en mode simulation." />
                <div class="pleine"><button class="bouton principal" type="submit">Ajouter</button></div>
            </form>
        </section>
    @endcan
@endsection
