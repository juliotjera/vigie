@extends('layouts.app')

@section('titre', 'Utilisateurs')

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Utilisateurs</h1>
            <p class="resume">Les administrateurs gèrent les équipements, les seuils et les alertes. Les comptes en lecture seule consultent.</p>
        </div>
        <a class="bouton principal" href="{{ route('utilisateurs.create') }}">Ajouter un compte</a>
    </div>

    <div class="tableau-defilant">
        <table class="tableau">
            <thead>
            <tr>
                <th scope="col">Nom</th>
                <th scope="col">Adresse e-mail</th>
                <th scope="col">Rôle</th>
                <th scope="col">Statut</th>
                <th scope="col"><span class="visuellement-cache">Action</span></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($utilisateurs as $utilisateur)
                <tr @class(['inactif' => ! $utilisateur->actif])>
                    <td>
                        <strong>{{ $utilisateur->name }}</strong>
                        @if ($utilisateur->is(auth()->user()))<span class="sous-ligne">Vous</span>@endif
                    </td>
                    <td>{{ $utilisateur->email }}</td>
                    <td>{{ $utilisateur->libelleRole() }}</td>
                    <td>{{ $utilisateur->actif ? 'Actif' : 'Désactivé' }}</td>
                    <td class="nombre"><a href="{{ route('utilisateurs.edit', $utilisateur) }}">Modifier</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
