@extends('layouts.app')

@section('titre', 'Vue d\'ensemble')

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Vue d'ensemble</h1>
            @if ($ressources->isNotEmpty())
                <ul class="decompte" aria-label="Ressources par état">
                    <li class="etat critique"><span><strong>{{ $compteurs['critique'] }}</strong> critique{{ $compteurs['critique'] > 1 ? 's' : '' }}, saturation sous 7 jours</span></li>
                    <li class="etat attention"><span><strong>{{ $compteurs['attention'] }}</strong> à surveiller, sous 30 jours</span></li>
                    <li class="etat ok"><span><strong>{{ $compteurs['ok'] }}</strong> normale{{ $compteurs['ok'] > 1 ? 's' : '' }}</span></li>
                    @if ($compteurs['inconnu'] > 0)
                        <li class="etat inconnu"><span><strong>{{ $compteurs['inconnu'] }}</strong> sans prévision</span></li>
                    @endif
                </ul>
            @endif
        </div>
        @can('administrer')
            <form method="POST" action="{{ route('cycle.lancer') }}" class="en-ligne">
                @csrf
                <button class="bouton principal" type="submit">Actualiser les prévisions</button>
            </form>
        @endcan
    </div>

    @if ($ressources->isEmpty())
        <section class="panneau panneau-vide">
            <h2>Aucune ressource surveillée</h2>
            <p class="secondaire" style="margin-top:6px">
                Importez les hôtes de Zabbix avec <code>php artisan vigie:synchroniser</code>,
                ou <a href="{{ route('equipements.create') }}">ajoutez un équipement</a> à la main.
            </p>
        </section>
    @else
        <x-echeancier :ressources="$ressources" />

        <div class="colonnes">
            <section class="panneau" aria-labelledby="titre-ressources">
                <div class="panneau-tete">
                    <h2 id="titre-ressources">Ressources, de la plus urgente à la moins urgente</h2>
                    <span class="discret petit">Mise à jour automatique toutes les 5 min</span>
                </div>
                <div class="tableau-defilant">
                    <table class="tableau">
                        <thead>
                        <tr>
                            <th scope="col">Ressource</th>
                            <th scope="col">Utilisation et seuil</th>
                            <th scope="col">Progression</th>
                            <th scope="col">Saturation prévue</th>
                            <th scope="col">État</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($ressources as $ressource)
                            @php($p = $ressource->dernierePrevision)
                            <tr class="ligne-lien">
                                <td>
                                    <a class="lien-principal" href="{{ route('ressources.show', $ressource) }}">{{ $ressource->equipement->nom }}</a>
                                    <span class="sous-ligne">{{ $ressource->libelle }}</span>
                                </td>
                                <td><x-jauge :ressource="$ressource" :prevision="$p" /></td>
                                <td><x-tendance :prevision="$p" /></td>
                                <td><x-saturation :prevision="$p" /></td>
                                <td><x-badge-niveau :niveau="$p?->niveau" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panneau" aria-labelledby="titre-alertes">
                <div class="panneau-tete">
                    <h2 id="titre-alertes">Alertes à traiter</h2>
                    <a class="petit" href="{{ route('alertes.index') }}">Toutes les alertes</a>
                </div>
                @if ($alertes->isEmpty())
                    <p class="panneau-vide">Aucune alerte en attente.</p>
                @else
                    <ul class="liste-alertes">
                        @foreach ($alertes as $alerte)
                            <li>
                                <div class="alerte-tete">
                                    <x-badge-niveau :niveau="$alerte->niveau" class="petit" />
                                    <time class="discret petit" datetime="{{ $alerte->created_at->toIso8601String() }}">{{ $alerte->created_at->diffForHumans() }}</time>
                                </div>
                                <p class="alerte-message"><a href="{{ route('ressources.show', $alerte->ressource) }}">{{ $alerte->message }}</a></p>
                            </li>
                        @endforeach
                    </ul>
                    @if ($nbAlertes > $alertes->count())
                        <p class="pagination"><a href="{{ route('alertes.index') }}">Voir les {{ $nbAlertes }} alertes à traiter</a></p>
                    @endif
                @endif
            </section>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        // Écran de supervision : rechargement toutes les 5 minutes, seulement si l'onglet est visible
        setInterval(function () {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 5 * 60 * 1000);
    </script>
@endpush
