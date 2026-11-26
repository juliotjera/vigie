<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · Vigie</title>
    <link rel="stylesheet" href="{{ asset('css/vigie.css') }}">
</head>
<body>
<div class="page-connexion">
    <section class="connexion-visuel">
        <div class="logo"><x-logo /> <span>Vigie<small>Prévision de saturation</small></span></div>
        <div>
            <h1>Soyez prévenu avant la panne, pas après.</h1>
            <p>Vigie lit l'historique de Zabbix, calcule la tendance de chaque disque, mémoire et lien WAN,
                et prévient l'équipe plusieurs jours avant la saturation.</p>
        </div>
        <p class="petit">Projet Génie Logiciel × Systèmes et Réseaux</p>
    </section>

    <section class="connexion-formulaire">
        <div class="carte">
            <h2 style="font-size:1.3rem">Connexion</h2>
            <p class="discret" style="margin:4px 0 22px">Accès réservé à l'équipe d'exploitation.</p>

            <form method="POST" action="{{ url('/connexion') }}" class="formulaire">
                @csrf
                <x-champ nom="email" libelle="Adresse e-mail" type="email" required autofocus autocomplete="username" />
                <x-champ nom="password" libelle="Mot de passe" type="password" required autocomplete="current-password" />
                <label class="case"><input type="checkbox" name="souvenir" value="1"> Rester connecté</label>
                <button class="bouton principal" type="submit">Se connecter</button>
            </form>

            @if (app()->isLocal())
                <div class="comptes-demo">
                    Comptes de démonstration (mot de passe <span class="mono">password</span>) :<br>
                    <span class="mono">admin@vigie.test</span> · <span class="mono">lecteur@vigie.test</span>
                </div>
            @endif
        </div>
    </section>
</div>
</body>
</html>
