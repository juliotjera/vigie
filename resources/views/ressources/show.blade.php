@extends('layouts.app')

@section('titre', $ressource->libelle.' sur '.$ressource->equipement->nom)

@section('contenu')
    @php
        $p = $ressource->dernierePrevision;
        $nombre = fn (?float $v, int $d = 1) => number_format((float) $v, $d, ',', ' ');
    @endphp

    <div class="tete-page">
        <div>
            <nav class="fil" aria-label="Fil d'Ariane">
                <a href="{{ route('equipements.index') }}">Équipements</a> /
                <a href="{{ route('equipements.show', $ressource->equipement) }}">{{ $ressource->equipement->nom }}</a>
            </nav>
            <h1>{{ $ressource->libelle }} sur {{ $ressource->equipement->nom }}</h1>
            <p class="resume">
                {{ $ressource->type->libelle() }}, <span class="adresse">{{ $ressource->equipement->adresse_ip }}</span>
                @if ($ressource->zabbix_itemid), item Zabbix {{ $ressource->zabbix_itemid }}@endif
            </p>
        </div>
        @can('administrer')
            <div class="actions">
                <a class="bouton" href="{{ route('ressources.edit', $ressource) }}">Modifier le seuil</a>
                <form method="POST" action="{{ route('ressources.destroy', $ressource) }}" class="en-ligne"
                      onsubmit="return confirm('Supprimer cette ressource et tout son historique de mesures ?')">
                    @csrf @method('DELETE')
                    <button class="bouton danger" type="submit">Supprimer</button>
                </form>
            </div>
        @endcan
    </div>

    <x-verdict :ressource="$ressource" :prevision="$p" />

    @if ($ressource->enMaintenance())
        <div class="maintenance" role="status">
            <p>
                <strong>Alertes suspendues jusqu'au {{ $ressource->maintenance_jusqua->translatedFormat('l j F à H \h i') }}</strong>
                pour maintenance : {{ $ressource->maintenance_motif }}. Les prévisions continuent d'être calculées.
            </p>
            @can('administrer')
                <form method="POST" action="{{ route('maintenance.destroy', $ressource) }}" class="en-ligne">
                    @csrf @method('DELETE')
                    <button class="bouton compact" type="submit">Reprendre les alertes</button>
                </form>
            @endcan
        </div>
    @endif

    @if (in_array($p?->niveau, [\App\Enums\Niveau::Critique, \App\Enums\Niveau::Attention], true))
        <section class="conseils" aria-labelledby="titre-conseils">
            <h2 id="titre-conseils">Que faire ?</h2>
            <ol>
                @foreach ($ressource->type->conseils() as $conseil)
                    <li>{{ $conseil['action'] }}@if ($conseil['commande'])<code>{{ $conseil['commande'] }}</code>@endif</li>
                @endforeach
            </ol>
        </section>
    @endif

    <div class="pile">
        <section class="panneau" aria-labelledby="titre-graphique">
            <div class="panneau-tete">
                <h2 id="titre-graphique">Évolution sur 7 jours et tendance prévue</h2>
                @if ($p)<span class="discret petit">Calculée {{ $p->calculee_le->diffForHumans() }}</span>@endif
            </div>
            <div style="padding-top:8px">
                <x-graphique :ressource="$ressource" :mesures="$mesures" :prevision="$p" :hauteur="300" />
            </div>
            <div class="legende" aria-hidden="true">
                <span class="l-mesures">Mesures</span>
                <span class="l-tendance">Tendance prolongée</span>
                <span class="l-seuil">Seuil d'alerte</span>
            </div>
            <dl class="chiffres">
                <div><dt>Utilisation actuelle</dt><dd>{{ $p?->valeur_actuelle !== null ? $nombre($p->valeur_actuelle).' %' : 'Inconnue' }}</dd></div>
                <div><dt>Seuil d'alerte</dt><dd>{{ $ressource->seuil }} %</dd></div>
                <div><dt>Progression</dt><dd><x-tendance :prevision="$p" />
                        @if ($p?->tendance)<small>{{ $p->tendance === 'recente' ? 'Accélération sur '.config('vigie.prevision.fenetre_recente_heures').' h' : 'Moyenne sur 7 jours' }}</small>@endif
                    </dd></div>
                <div><dt>Fiabilité de la tendance</dt><dd>{{ $p?->fiabilite !== null ? $nombre($p->fiabilite, 2) : 'Inconnue' }}
                        <small>R² sur {{ $p?->nb_mesures ?? 0 }} mesures, 1 = parfaite</small></dd></div>
            </dl>
        </section>

        @if ($p && $p->pente_par_jour !== null)
            <details class="panneau calcul">
                <summary>Détail du calcul</summary>
                <ol>
                    @if ($p->nettoyage_detecte_le)
                        <li>Un nettoyage a été détecté le {{ $p->nettoyage_detecte_le->translatedFormat('j F à H \h i') }}
                            (chute brutale de l'utilisation) : les mesures antérieures sont ignorées, car elles fausseraient la tendance.</li>
                    @endif
                    <li>Vigie trace la droite la plus proche
                        {{ $p->tendance === 'recente'
                            ? 'des mesures des '.config('vigie.prevision.fenetre_recente_heures').' dernières heures, car elles montent au moins deux fois plus vite que sur 7 jours'
                            : 'des '.$p->nb_mesures.' mesures '.($p->nettoyage_detecte_le ? 'reçues depuis ce nettoyage' : 'des '.config('vigie.prevision.fenetre_fond_jours').' derniers jours') }}
                        (régression linéaire, méthode des moindres carrés) :
                        <code>utilisation = {{ $nombre($p->ordonnee, 2) }} {{ $p->pente_par_jour >= 0 ? '+' : '−' }} {{ $nombre(abs($p->pente_par_jour), 3) }} × jours</code>,
                        les jours étant comptés à partir de maintenant.</li>
                    <li>Il cherche quand cette droite atteint le seuil :
                        @if ($p->pente_par_jour > 0)
                            <code>({{ $ressource->seuil }} − {{ $nombre($p->ordonnee, 2) }}) ÷ {{ $nombre($p->pente_par_jour, 3) }}
                                = {{ $nombre(max(0, ($ressource->seuil - $p->ordonnee) / $p->pente_par_jour)) }} jours</code>.
                        @else
                            la pente est nulle ou négative, la droite ne l'atteint jamais.
                        @endif
                    </li>
                    <li>Le délai donne l'état : critique sous {{ config('vigie.prevision.jours_critique') }} jours,
                        à surveiller sous {{ config('vigie.prevision.jours_attention') }} jours, normal au-delà.</li>
                    @if ($fiabilite)
                        <li>Testée sur l'historique de cette ressource, la méthode s'est trompée en moyenne de
                            <strong>{{ $nombre($fiabilite['h24']) }} point{{ $fiabilite['h24'] >= 2 ? 's' : '' }}</strong> à 24 heures
                            ({{ $fiabilite['nb_tests'] }} essais). <a href="{{ route('fiabilite') }}">Voir la fiabilité de toutes les ressources</a>.</li>
                    @endif
                </ol>
            </details>
        @endif

        @can('administrer')
            @unless ($ressource->enMaintenance())
                <section aria-labelledby="titre-maintenance">
                    <div class="panneau-tete"><h2 id="titre-maintenance">Planifier une maintenance</h2></div>
                    <p class="secondaire" style="max-width:72ch;margin-bottom:14px">
                        Pendant une intervention prévue (sauvegarde, migration, test de charge), suspendez les alertes de cette ressource.
                        Les prévisions continuent ; si le problème est toujours là à la fin, l'alerte partira.
                    </p>
                    <form method="POST" action="{{ route('maintenance.store', $ressource) }}" class="formulaire formulaire-ligne">
                        @csrf
                        <x-champ nom="duree" libelle="Durée" type="select">
                            @foreach (\App\Http\Controllers\MaintenanceController::DUREES as $cle => $libelle)
                                <option value="{{ $cle }}" @selected(old('duree') === $cle)>{{ $libelle }}</option>
                            @endforeach
                        </x-champ>
                        <x-champ nom="motif" libelle="Motif" placeholder="Sauvegarde complète du serveur" required maxlength="120" />
                        <button class="bouton" type="submit">Suspendre les alertes</button>
                    </form>
                </section>
            @endunless
        @endcan

        <div class="colonnes-egales">
            <section class="panneau" aria-labelledby="titre-historique">
                <div class="panneau-tete"><h2 id="titre-historique">Dernières prévisions</h2></div>
                @if ($previsions->isEmpty())
                    <p class="panneau-vide">Aucune prévision calculée pour l'instant.</p>
                @else
                    <div class="tableau-defilant">
                        <table class="tableau">
                            <thead><tr><th scope="col">Calculée le</th><th scope="col" class="nombre">Utilisation</th><th scope="col">Saturation</th><th scope="col">État</th></tr></thead>
                            <tbody>
                            @foreach ($previsions as $prevision)
                                <tr>
                                    <td class="sans-retour">{{ $prevision->calculee_le->translatedFormat('j M, H \h i') }}</td>
                                    <td class="nombre">{{ $prevision->valeur_actuelle !== null ? $nombre($prevision->valeur_actuelle).' %' : '' }}</td>
                                    <td>{{ $prevision->delaiLisible() ?? 'Aucune' }}</td>
                                    <td><x-badge-niveau :niveau="$prevision->niveau" /></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="panneau" aria-labelledby="titre-alertes-ressource">
                <div class="panneau-tete"><h2 id="titre-alertes-ressource">Alertes de cette ressource</h2></div>
                @if ($alertes->isEmpty())
                    <p class="panneau-vide">Aucune alerte pour cette ressource.</p>
                @else
                    <ul class="liste-alertes">
                        @foreach ($alertes as $alerte)
                            <li>
                                <div class="alerte-tete">
                                    <x-badge-niveau :niveau="$alerte->niveau" class="petit" />
                                    <time class="discret petit" datetime="{{ $alerte->created_at->toIso8601String() }}">{{ $alerte->created_at->translatedFormat('j M, H \h i') }}</time>
                                </div>
                                <p class="alerte-message">{{ $alerte->message }}</p>
                                <p class="discret petit" style="margin-top:4px">
                                    @if ($alerte->acquittee_le)
                                        Prise en charge par {{ $alerte->acquereur?->name ?? 'un compte supprimé' }}, {{ $alerte->acquittee_le->diffForHumans() }}.
                                    @else
                                        Pas encore prise en charge.
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
