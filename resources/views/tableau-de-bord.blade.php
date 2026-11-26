@extends('layouts.app')

@section('titre', 'Tableau de bord')

@section('contenu')
    <div class="entete">
        <div>
            <h1>Tableau de bord</h1>
            <p>
                @if ($dernierCycle)
                    Dernier cycle {{ \Illuminate\Support\Carbon::parse($dernierCycle['le'])->diffForHumans() }}
                    · {{ $dernierCycle['ressources'] }} ressources analysées
                    @if ($dernierCycle['erreurs'] > 0)· <span style="color:var(--critique)">{{ $dernierCycle['erreurs'] }} en erreur</span>@endif
                @else
                    Aucun cycle de supervision n'a encore été exécuté.
                @endif
            </p>
        </div>
        @can('administrer')
            <form method="POST" action="{{ route('cycle.lancer') }}" class="en-ligne">
                @csrf
                <button class="bouton principal" type="submit">↻ Lancer un cycle</button>
            </form>
        @endcan
    </div>

    <div class="indicateurs">
        <div class="carte indicateur critique">
            <div class="titre">Critique</div>
            <div class="valeur">{{ $compteurs['critique'] }}</div>
            <div class="discret petit">Saturation dans moins de {{ config('vigie.prevision.jours_critique') }} jours</div>
        </div>
        <div class="carte indicateur attention">
            <div class="titre">Attention</div>
            <div class="valeur">{{ $compteurs['attention'] }}</div>
            <div class="discret petit">Saturation dans moins de {{ config('vigie.prevision.jours_attention') }} jours</div>
        </div>
        <div class="carte indicateur ok">
            <div class="titre">Normal</div>
            <div class="valeur">{{ $compteurs['ok'] }}</div>
            <div class="discret petit">Aucune saturation à 30 jours</div>
        </div>
        <div class="carte indicateur alerte">
            <div class="titre">Alertes à traiter</div>
            <div class="valeur">{{ $nbAlertes }}</div>
            <div class="discret petit"><a href="{{ route('alertes.index') }}">Voir les alertes →</a></div>
        </div>
    </div>

    <div class="grille-2">
        <section class="carte">
            <div class="carte-tete">
                <h2>Ressources par urgence</h2>
                <span class="discret petit">{{ $ressources->count() }} ressources surveillées</span>
            </div>
            <div class="tableau-defilant">
                <table class="tableau">
                    <thead>
                    <tr>
                        <th>Ressource</th>
                        <th>Utilisation</th>
                        <th>Tendance</th>
                        <th>Saturation prévue</th>
                        <th>Niveau</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($ressources as $ressource)
                        @php($p = $ressource->dernierePrevision)
                        <tr class="cliquable" onclick="location.href='{{ route('ressources.show', $ressource) }}'">
                            <td>
                                <a class="ressource-nom" href="{{ route('ressources.show', $ressource) }}">{{ $ressource->equipement->nom }}</a>
                                <div class="discret petit">{{ $ressource->libelle }}</div>
                            </td>
                            <td><x-jauge :ressource="$ressource" :prevision="$p" /></td>
                            <td><x-tendance :prevision="$p" /></td>
                            <td><x-saturation :prevision="$p" /></td>
                            <td><x-badge-niveau :niveau="$p?->niveau" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="vide">Aucune ressource. Ajoutez un équipement ou lancez <span class="mono">php artisan vigie:synchroniser</span>.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="carte">
            <div class="carte-tete">
                <h2>Alertes récentes</h2>
                <a class="petit" href="{{ route('alertes.index') }}">Tout voir</a>
            </div>
            @if ($alertes->isEmpty())
                <div class="vide">Aucune alerte en attente. ✓</div>
            @else
                <ul class="liste-alertes">
                    @foreach ($alertes as $alerte)
                        <li>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                                <x-badge-niveau :niveau="$alerte->niveau" />
                                <span class="discret petit">{{ $alerte->created_at->diffForHumans() }}</span>
                            </div>
                            <a class="message" href="{{ route('ressources.show', $alerte->ressource) }}" style="color:inherit">{{ $alerte->message }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>
    </div>
@endsection
