@extends('layouts.app')

@section('titre', $utilisateur->exists ? 'Modifier '.$utilisateur->name : 'Ajouter un compte')

@section('contenu')
    <div class="tete-page">
        <div>
            <nav class="fil" aria-label="Fil d'Ariane"><a href="{{ route('utilisateurs.index') }}">Utilisateurs</a></nav>
            <h1>{{ $utilisateur->exists ? 'Modifier le compte de '.$utilisateur->name : 'Ajouter un compte' }}</h1>
        </div>
    </div>

    <form method="POST" class="formulaire deux-colonnes" style="max-width:780px"
          action="{{ $utilisateur->exists ? route('utilisateurs.update', $utilisateur) : route('utilisateurs.store') }}">
        @csrf
        @if ($utilisateur->exists) @method('PUT') @endif

        <x-champ nom="name" libelle="Nom" :valeur="$utilisateur->name" required autocomplete="off" />
        <x-champ nom="email" libelle="Adresse e-mail" type="email" :valeur="$utilisateur->email" required autocomplete="off" />
        <x-champ nom="role" libelle="Rôle" type="select">
            <option value="lecteur" @selected(old('role', $utilisateur->role) === 'lecteur')>Lecture seule : consulte les prévisions et les alertes</option>
            <option value="admin" @selected(old('role', $utilisateur->role) === 'admin')>Administrateur : gère aussi les équipements, seuils, alertes et comptes</option>
        </x-champ>
        <div class="champ">
            <span class="libelle-groupe">Statut</span>
            <label class="case">
                <input type="hidden" name="actif" value="0">
                <input type="checkbox" name="actif" value="1" @checked(old('actif', $utilisateur->actif))> Compte actif (peut se connecter)
            </label>
            @error('actif')<p class="erreur">{{ $message }}</p>@enderror
        </div>
        <x-champ nom="password" libelle="{{ $utilisateur->exists ? 'Nouveau mot de passe' : 'Mot de passe' }}" type="password"
                 autocomplete="new-password" :required="! $utilisateur->exists"
                 aide="{{ $utilisateur->exists ? 'Laisser vide pour ne pas le changer. ' : '' }}10 caractères minimum, avec des lettres et des chiffres." />
        <x-champ nom="password_confirmation" libelle="Confirmer le mot de passe" type="password" autocomplete="new-password" />

        <div class="pleine-largeur actions">
            <button class="bouton principal" type="submit">{{ $utilisateur->exists ? 'Enregistrer les modifications' : 'Créer le compte' }}</button>
            <a class="bouton" href="{{ route('utilisateurs.index') }}">Annuler</a>
        </div>
    </form>
@endsection
