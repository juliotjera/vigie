@extends('layouts.app')

@section('titre', 'Modifier '.$ressource->libelle)

@section('contenu')
    <div class="entete">
        <div>
            <div class="fil">
                <a href="{{ route('equipements.index') }}">Équipements</a> /
                <a href="{{ route('equipements.show', $ressource->equipement) }}">{{ $ressource->equipement->nom }}</a> /
                <a href="{{ route('ressources.show', $ressource) }}">{{ $ressource->libelle }}</a> / Modifier
            </div>
            <h1>Modifier la ressource</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('ressources.update', $ressource) }}" class="carte carte-corps formulaire colonnes" style="max-width:760px">
        @csrf @method('PUT')
        <x-champ nom="type" libelle="Type" type="select">
            @foreach ($typesRessource as $type)
                <option value="{{ $type->value }}" @selected(old('type', $ressource->type->value) === $type->value)>{{ $type->libelle() }}</option>
            @endforeach
        </x-champ>
        <x-champ nom="libelle" libelle="Libellé" :valeur="$ressource->libelle" required />
        <x-champ nom="seuil" libelle="Seuil d'alerte (%)" type="number" min="50" max="100" :valeur="$ressource->seuil" required
                 aide="Le nouveau seuil sera pris en compte au prochain cycle." />
        <x-champ nom="zabbix_itemid" libelle="Item Zabbix (itemid)" :valeur="$ressource->zabbix_itemid" />
        <div class="pleine actions">
            <button class="bouton principal" type="submit">Enregistrer</button>
            <a class="bouton" href="{{ route('ressources.show', $ressource) }}">Annuler</a>
        </div>
    </form>
@endsection
