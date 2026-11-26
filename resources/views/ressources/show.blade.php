@extends('layouts.app')

@section('titre', $ressource->equipement->nom.' · '.$ressource->libelle)

@section('contenu')
    @php($p = $ressource->dernierePrevision)
    <div class="entete">
        <div>
            <div class="fil">
                <a href="{{ route('equipements.index') }}">Équipements</a> /
                <a href="{{ route('equipements.show', $ressource->equipement) }}">{{ $ressource->equipement->nom }}</a> /
                {{ $ressource->libelle }}
            </div>
            <h1 style="display:flex;align-items:center;gap:12px">
                {{ $ressource->equipement->nom }} — {{ $ressource->libelle }}
                <x-badge-niveau :niveau="$p?->niveau" />
            </h1>
            <p>{{ $ressource->type->libelle() }} · <span class="mono">{{ $ressource->equipement->adresse_ip }}</span>
                @if ($ressource->zabbix_itemid) · <span class="etiquette">Zabbix itemid {{ $ressource->zabbix_itemid }}</span> @endif
            </p>
        </div>
        @can('administrer')
            <div class="actions">
                <a class="bouton" href="{{ route('ressources.edit', $ressource) }}">Modifier</a>
                <form method="POST" action="{{ route('ressources.destroy', $ressource) }}" class="en-ligne"
                      onsubmit="return confirm('Supprimer cette ressource et son historique ?')">
                    @csrf @method('DELETE')
                    <button class="bouton danger" type="submit">Supprimer</button>
                </form>
            </div>
        @endcan
    </div>

    <div class="pile">
        <section class="carte">
            <div class="stats" style="border-bottom:1px solid var(--bord)">
                <div class="stat"><div class="titre">Utilisation actuelle</div><div class="valeur">{{ $p?->valeur_actuelle !== null ? number_format($p->valeur_actuelle, 1, ',', ' ').' %' : '—' }}</div></div>
                <div class="stat"><div class="titre">Seuil d'alerte</div><div class="valeur">{{ $ressource->seuil }} %</div></div>
                <div class="stat"><div class="titre">Tendance</div><div class="valeur"><x-tendance :prevision="$p" /></div>
                    @if ($p?->tendance)<div class="discret petit">{{ $p->tendance === 'recente' ? 'récente (6 h) — accélération' : 'de fond (7 jours)' }}</div>@endif
                </div>
                <div class="stat"><div class="titre">Saturation prévue</div><div class="valeur" style="font-size:1.05rem"><x-saturation :prevision="$p" /></div></div>
                <div class="stat"><div class="titre">Fiabilité (R²)</div><div class="valeur">{{ $p?->fiabilite !== null ? number_format($p->fiabilite, 2, ',', ' ') : '—' }}</div>
                    <div class="discret petit">{{ $p?->nb_mesures ?? 0 }} mesures analysées</div>
                </div>
            </div>
            <div style="padding:14px 8px 4px">
                <x-graphique :ressource="$ressource" :mesures="$mesures" :prevision="$p" :hauteur="300" />
            </div>
            <div class="legende">
                <span class="l-mesures">Mesures (7 derniers jours)</span>
                <span class="l-tendance">Tendance prolongée</span>
                <span class="l-seuil">Seuil d'alerte</span>
            </div>
        </section>

        @if ($p && $p->pente_par_jour !== null)
            <div class="explication">
                <h3>Comment cette prévision est-elle calculée ?</h3>
                <ol>
                    <li>Vigie trace la droite qui passe au plus près
                        {{ $p->tendance === 'recente'
                            ? 'des mesures des '.config('vigie.prevision.fenetre_recente_heures').' dernières heures (elles montent au moins deux fois plus vite que sur 7 jours : accélération)'
                            : 'des '.$p->nb_mesures.' mesures des '.config('vigie.prevision.fenetre_fond_jours').' derniers jours' }}
                        (régression linéaire par moindres carrés) :
                        <code>utilisation = {{ number_format($p->ordonnee, 2, ',', ' ') }} {{ $p->pente_par_jour >= 0 ? '+' : '−' }} {{ number_format(abs($p->pente_par_jour), 3, ',', ' ') }} × jours</code>
                        (jours comptés à partir de maintenant).</li>
                    <li>Il cherche quand cette droite atteint le seuil :
                        @if ($p->pente_par_jour > 0)
                            <code>({{ $ressource->seuil }} − {{ number_format($p->ordonnee, 2, ',', ' ') }}) ÷ {{ number_format($p->pente_par_jour, 3, ',', ' ') }}
                                = {{ number_format(max(0, ($ressource->seuil - $p->ordonnee) / $p->pente_par_jour), 1, ',', ' ') }} jours</code>.
                        @else
                            la pente est nulle ou négative, la ressource ne se sature pas.
                        @endif
                    </li>
                    <li>Le niveau dépend du délai : critique sous {{ config('vigie.prevision.jours_critique') }} jours,
                        attention sous {{ config('vigie.prevision.jours_attention') }} jours.
                        Le R² ({{ number_format($p->fiabilite, 2, ',', ' ') }}) indique à quel point les mesures suivent la droite (1 = parfaitement).</li>
                </ol>
            </div>
        @endif

        <div class="grille-2" style="grid-template-columns:minmax(0,1fr) minmax(0,1fr)">
            <section class="carte">
                <div class="carte-tete"><h2>Dernières prévisions</h2></div>
                <div class="tableau-defilant">
                    <table class="tableau">
                        <thead><tr><th>Calculée</th><th class="nombre">Actuel</th><th>Saturation</th><th>Niveau</th></tr></thead>
                        <tbody>
                        @forelse ($previsions as $prevision)
                            <tr>
                                <td class="petit" style="white-space:nowrap">{{ $prevision->calculee_le->translatedFormat('d/m H\hi') }}</td>
                                <td class="nombre">{{ $prevision->valeur_actuelle !== null ? number_format($prevision->valeur_actuelle, 1, ',', ' ').' %' : '—' }}</td>
                                <td class="petit">{{ $prevision->delaiLisible() ?? '—' }}</td>
                                <td><x-badge-niveau :niveau="$prevision->niveau" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="vide">Pas encore de prévision.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="carte">
                <div class="carte-tete"><h2>Alertes de cette ressource</h2></div>
                @if ($alertes->isEmpty())
                    <div class="vide">Aucune alerte.</div>
                @else
                    <ul class="liste-alertes">
                        @foreach ($alertes as $alerte)
                            <li>
                                <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                                    <x-badge-niveau :niveau="$alerte->niveau" />
                                    <span class="discret petit">{{ $alerte->created_at->translatedFormat('d/m H\hi') }}</span>
                                </div>
                                <div class="message">{{ $alerte->message }}</div>
                                <div class="discret petit">
                                    @if ($alerte->acquittee_le)
                                        Acquittée par {{ $alerte->acquereur?->name ?? '—' }} {{ $alerte->acquittee_le->diffForHumans() }}
                                    @else
                                        En attente de prise en charge
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
