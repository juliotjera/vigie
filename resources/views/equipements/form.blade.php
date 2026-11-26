@extends('layouts.app')

@section('titre', $equipement->exists ? 'Modifier '.$equipement->nom : 'Nouvel équipement')

@section('contenu')
    <div class="entete">
        <div>
            <div class="fil"><a href="{{ route('equipements.index') }}">Équipements</a> / {{ $equipement->exists ? $equipement->nom : 'Nouveau' }}</div>
            <h1>{{ $equipement->exists ? 'Modifier l\'équipement' : 'Nouvel équipement' }}</h1>
        </div>
    </div>

    <form method="POST" class="carte carte-corps formulaire colonnes" style="max-width:760px"
          action="{{ $equipement->exists ? route('equipements.update', $equipement) : route('equipements.store') }}">
        @csrf
        @if ($equipement->exists) @method('PUT') @endif

        <x-champ nom="nom" libelle="Nom d'hôte" :valeur="$equipement->nom" placeholder="srv-web" required />
        <x-champ nom="adresse_ip" libelle="Adresse IP" :valeur="$equipement->adresse_ip" placeholder="192.168.20.10" required />
        <x-champ nom="type" libelle="Type" type="select">
            @foreach (\App\Enums\TypeEquipement::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $equipement->type?->value) === $type->value)>{{ $type->libelle() }}</option>
            @endforeach
        </x-champ>
        <x-champ nom="zabbix_hostid" libelle="Hôte Zabbix (hostid)" :valeur="$equipement->zabbix_hostid"
                 aide="Rempli automatiquement par « php artisan vigie:synchroniser »." />
        <x-champ class="pleine" nom="description" libelle="Description" :valeur="$equipement->description" placeholder="Ubuntu 24.04 — Nginx" />
        <label class="case pleine">
            <input type="hidden" name="actif" value="0">
            <input type="checkbox" name="actif" value="1" @checked(old('actif', $equipement->actif))> Surveiller cet équipement
        </label>
        <div class="pleine actions">
            <button class="bouton principal" type="submit">Enregistrer</button>
            <a class="bouton" href="{{ $equipement->exists ? route('equipements.show', $equipement) : route('equipements.index') }}">Annuler</a>
        </div>
    </form>
@endsection
