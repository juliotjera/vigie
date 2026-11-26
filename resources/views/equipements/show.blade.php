@extends('layouts.app')

@section('titre', $equipement->nom)

@section('contenu')
    <div class="tete-page">
        <div>
            <nav class="fil" aria-label="Fil d'Ariane"><a href="{{ route('equipements.index') }}">Équipements</a></nav>
            <h1>{{ $equipement->nom }}</h1>
            <p class="resume">
                {{ $equipement->type->libelle() }}, <span class="adresse">{{ $equipement->adresse_ip }}</span>
                @if ($equipement->description)<br>{{ $equipement->description }}@endif
            </p>
            @unless ($equipement->actif)
                <p class="message-flash" style="background:var(--attention-fond);border-color:var(--attention-marque);color:var(--attention);margin:12px 0 0">
                    Cet équipement n'est plus surveillé : ses mesures ne sont plus collectées.
                </p>
            @endunless
        </div>
        @can('administrer')
            <div class="actions">
                <a class="bouton" href="{{ route('equipements.edit', $equipement) }}">Modifier</a>
                <form method="POST" action="{{ route('equipements.destroy', $equipement) }}" class="en-ligne"
                      onsubmit="return confirm('Supprimer {{ $equipement->nom }} et tout son historique de mesures ?')">
                    @csrf @method('DELETE')
                    <button class="bouton danger" type="submit">Supprimer</button>
                </form>
            </div>
        @endcan
    </div>

    @if ($equipement->ressources->isEmpty())
        <section class="panneau panneau-vide">
            Aucune ressource surveillée sur cet équipement.
            @can('administrer') Ajoutez-en une avec le formulaire ci-dessous.@endcan
        </section>
    @else
        <div class="ressources-equipement">
            @foreach ($equipement->ressources as $ressource)
                @php($p = $ressource->dernierePrevision)
                <section class="panneau ressource-carte" aria-labelledby="ressource-{{ $ressource->id }}">
                    <div class="panneau-tete">
                        <h2 id="ressource-{{ $ressource->id }}"><a href="{{ route('ressources.show', $ressource) }}">{{ $ressource->libelle }}</a></h2>
                        <x-badge-niveau :niveau="$p?->niveau" />
                    </div>
                    <x-graphique :ressource="$ressource" :mesures="$ressource->mesures" :prevision="$p" :hauteur="190" compact />
                    <dl class="chiffres">
                        <div><dt>Utilisation</dt><dd>{{ $p?->valeur_actuelle !== null ? number_format($p->valeur_actuelle, 1, ',', ' ').' %' : 'Inconnue' }}<small>seuil {{ $ressource->seuil }} %</small></dd></div>
                        <div><dt>Progression</dt><dd><x-tendance :prevision="$p" /></dd></div>
                        <div><dt>Saturation prévue</dt><dd style="font-size:1rem"><x-saturation :prevision="$p" /></dd></div>
                    </dl>
                </section>
            @endforeach
        </div>
    @endif

    @can('administrer')
        <section class="panneau" style="margin-top:56px;max-width:780px" aria-labelledby="titre-ajout">
            <div class="panneau-tete"><h2 id="titre-ajout">Surveiller une nouvelle ressource</h2></div>
            <form method="POST" action="{{ route('ressources.store', $equipement) }}" class="panneau-corps formulaire deux-colonnes">
                @csrf
                <x-champ nom="type" libelle="Type de ressource" type="select">
                    @foreach ($typesRessource as $type)
                        <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->libelle() }}</option>
                    @endforeach
                </x-champ>
                <x-champ nom="libelle" libelle="Nom affiché" placeholder="Disque /var" required aide="Par exemple le point de montage ou le nom de l'interface." />
                <x-champ nom="seuil" libelle="Seuil d'alerte, en %" type="number" min="50" max="100" valeur="90" required />
                <x-champ nom="zabbix_itemid" libelle="Identifiant de l'item Zabbix" inputmode="numeric" aide="Facultatif en mode simulation." />
                <div class="pleine-largeur"><button class="bouton principal" type="submit">Surveiller cette ressource</button></div>
            </form>
        </section>
    @endcan
@endsection
