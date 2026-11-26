@extends('layouts.app')

@section('titre', 'Modifier '.$ressource->libelle)

@section('contenu')
    <div class="tete-page">
        <div>
            <nav class="fil" aria-label="Fil d'Ariane">
                <a href="{{ route('equipements.index') }}">Équipements</a> /
                <a href="{{ route('equipements.show', $ressource->equipement) }}">{{ $ressource->equipement->nom }}</a> /
                <a href="{{ route('ressources.show', $ressource) }}">{{ $ressource->libelle }}</a>
            </nav>
            <h1>Modifier {{ $ressource->libelle }} sur {{ $ressource->equipement->nom }}</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('ressources.update', $ressource) }}" class="panneau panneau-corps formulaire deux-colonnes" style="max-width:780px">
        @csrf @method('PUT')
        <x-champ nom="type" libelle="Type de ressource" type="select">
            @foreach ($typesRessource as $type)
                <option value="{{ $type->value }}" @selected(old('type', $ressource->type->value) === $type->value)>{{ $type->libelle() }}</option>
            @endforeach
        </x-champ>
        <x-champ nom="libelle" libelle="Nom affiché" :valeur="$ressource->libelle" required />
        <x-champ nom="seuil" libelle="Seuil d'alerte, en %" type="number" min="50" max="100" :valeur="$ressource->seuil" required
                 aide="Pris en compte à la prochaine actualisation des prévisions." />
        <x-champ nom="zabbix_itemid" libelle="Identifiant de l'item Zabbix" :valeur="$ressource->zabbix_itemid" inputmode="numeric" />
        <div class="pleine-largeur actions">
            <button class="bouton principal" type="submit">Enregistrer les modifications</button>
            <a class="bouton" href="{{ route('ressources.show', $ressource) }}">Annuler</a>
        </div>
    </form>
@endsection
