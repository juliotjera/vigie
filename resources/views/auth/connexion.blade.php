<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion – Vigie</title>
    <link rel="stylesheet" href="{{ asset('css/vigie.css') }}">
</head>
<body>
<main class="page-connexion">
    <div class="connexion">
        <p class="marque"><x-logo /> Vigie</p>

        <div class="panneau">
            <div class="panneau-corps">
                <h1>Se connecter</h1>
                <p class="intro">Prévision de saturation des disques, de la mémoire et des liens réseau.</p>

                <form method="POST" action="{{ url('/connexion') }}" class="formulaire" novalidate>
                    @csrf
                    <x-champ nom="email" libelle="Adresse e-mail" type="email" required autofocus autocomplete="username" />
                    <x-champ nom="password" libelle="Mot de passe" type="password" required autocomplete="current-password" />
                    <label class="case"><input type="checkbox" name="souvenir" value="1"> Rester connecté sur cet ordinateur</label>
                    <button class="bouton principal" type="submit">Se connecter</button>
                </form>
            </div>
        </div>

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
