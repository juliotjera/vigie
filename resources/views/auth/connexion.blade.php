<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion – Vigie</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%232e3d9e'/%3E%3Cpath d='M6 22h20' stroke='%238d97d6' stroke-width='2'/%3E%3Cpath d='M7 19l6-6 5 3 7-8' fill='none' stroke='%23fff' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/vigie.css') }}">
</head>
<body>
<main class="page-connexion">
    <div class="connexion">
        <p class="marque"><x-logo /> Vigie</p>

        <h1>Se connecter</h1>
        <p class="intro">Prévision de saturation des disques, de la mémoire et des liens réseau.</p>

        <form method="POST" action="{{ url('/connexion') }}" class="formulaire" novalidate>
            @csrf
            <x-champ nom="email" libelle="Adresse e-mail" type="email" required autofocus autocomplete="username" />
            <x-champ nom="password" libelle="Mot de passe" type="password" required autocomplete="current-password" />
            <label class="case"><input type="checkbox" name="souvenir" value="1"> Rester connecté sur cet ordinateur</label>
            <button class="bouton principal" type="submit">Se connecter</button>
        </form>

        @if (app()->isLocal())
            <p class="comptes-demo">
                Comptes de démonstration, mot de passe <code>password</code> :<br>
                <code>admin@vigie.test</code> (administration) ou <code>lecteur@vigie.test</code> (lecture seule).
            </p>
        @endif
    </div>
</main>
</body>
</html>
