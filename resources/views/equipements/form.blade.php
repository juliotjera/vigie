@extends('layouts.app')

@section('titre', $equipement->exists ? 'Modifier '.$equipement->nom : 'Ajouter un équipement')

@section('contenu')
    <div class="tete-page">
        <div>
            <nav class="fil" aria-label="Fil d'Ariane">
                <a href="{{ route('equipements.index') }}">Équipements</a>
                @if ($equipement->exists) / <a href="{{ route('equipements.show', $equipement) }}">{{ $equipement->nom }}</a>@endif
            </nav>
            <h1>{{ $equipement->exists ? 'Modifier '.$equipement->nom : 'Ajouter un équipement' }}</h1>
            @unless ($equipement->exists)
                <p class="resume">Avec Zabbix, préférez <code>php artisan vigie:synchroniser</code> : les équipements et leurs ressources sont importés automatiquement.</p>
            @endunless
        </div>
    </div>

    <form method="POST" class="panneau panneau-corps formulaire deux-colonnes" style="max-width:780px"
          action="{{ $equipement->exists ? route('equipements.update', $equipement) : route('equipements.store') }}">
        @csrf
        @if ($equipement->exists) @method('PUT') @endif

        <x-champ nom="nom" libelle="Nom d'hôte" :valeur="$equipement->nom" placeholder="srv-web" required autocomplete="off"
                 aide="Lettres, chiffres, points et tirets. Identique au nom dans Zabbix." />
        <x-champ nom="adresse_ip" libelle="Adresse IP" :valeur="$equipement->adresse_ip" placeholder="192.168.20.10" required inputmode="decimal" />
        <x-champ nom="type" libelle="Type" type="select">
            @foreach (\App\Enums\TypeEquipement::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $equipement->type?->value) === $type->value)>{{ $type->libelle() }}</option>
            @endforeach
        </x-champ>
        <x-champ nom="zabbix_hostid" libelle="Identifiant de l'hôte Zabbix" :valeur="$equipement->zabbix_hostid" inputmode="numeric"
                 aide="Facultatif. Rempli par la synchronisation." />
        <x-champ class="pleine-largeur" nom="description" libelle="Description" :valeur="$equipement->description" placeholder="Ubuntu 24.04, Nginx" />
        <label class="case pleine-largeur">
            <input type="hidden" name="actif" value="0">
            <input type="checkbox" name="actif" value="1" @checked(old('actif', $equipement->actif))> Collecter les mesures de cet équipement
        </label>
        <div class="pleine-largeur actions">
            <button class="bouton principal" type="submit">{{ $equipement->exists ? 'Enregistrer les modifications' : 'Ajouter l\'équipement' }}</button>
            <a class="bouton" href="{{ $equipement->exists ? route('equipements.show', $equipement) : route('equipements.index') }}">Annuler</a>
        </div>
    </form>
@endsection
