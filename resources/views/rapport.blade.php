@extends('layouts.app')

@section('titre', 'Rapport hebdomadaire')

@php
    $nombre = fn (?float $v, int $d = 1) => number_format((float) $v, $d, ',', ' ');
    $duree = fn (?int $minutes) => $minutes === null ? 'aucune' : ($minutes < 60 ? $minutes.' min' : intdiv($minutes, 60).' h '.str_pad($minutes % 60, 2, '0', STR_PAD_LEFT));
@endphp

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Rapport hebdomadaire</h1>
            <p class="resume">Du {{ $debut->translatedFormat('l j F') }} au {{ $fin->translatedFormat('l j F Y') }}, édité à {{ $fin->format('H \h i') }}.</p>
        </div>
        <button class="bouton principal ne-pas-imprimer" type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button>
    </div>

    <section class="rapport-section">
        <h2>En bref</h2>
        <ul class="rapport-resume">
            <li><strong>{{ $ressources->count() }}</strong> ressources surveillées, dont <strong>{{ $aTraiter->count() }}</strong> à traiter.</li>
            <li><strong>{{ $alertes->count() }}</strong> alerte{{ $alertes->count() > 1 ? 's' : '' }} émise{{ $alertes->count() > 1 ? 's' : '' }} cette semaine,
                <strong>{{ $nbPrisesEnCharge }}</strong> prise{{ $nbPrisesEnCharge > 1 ? 's' : '' }} en charge{{ $delaiMoyen !== null ? ', en '.$duree($delaiMoyen).' en moyenne' : '' }}.</li>
            @if ($fiabilite !== null)
                <li>Écart moyen des prévisions à 24 h : <strong>{{ $nombre($fiabilite) }} point</strong>.</li>
            @endif
        </ul>
    </section>

    <section class="rapport-section">
        <h2>Ressources à traiter</h2>
        @if ($aTraiter->isEmpty())
            <p class="secondaire">Aucune ressource ne doit saturer dans les 30 prochains jours.</p>
        @else
            <table class="tableau">
                <thead>
                <tr><th scope="col">Ressource</th><th scope="col" class="nombre">Utilisation</th><th scope="col">Saturation prévue</th><th scope="col">État</th><th scope="col">Première action</th></tr>
                </thead>
                <tbody>
                @foreach ($aTraiter as $r)
                    @php($p = $r->dernierePrevision)
                    <tr>
                        <td><strong>{{ $r->equipement->nom }}</strong><span class="sous-ligne">{{ $r->libelle }}</span></td>
                        <td class="nombre">{{ $nombre($p->valeur_actuelle) }} %</td>
                        <td>{{ $p->saturation_prevue_le?->translatedFormat('D j M, H \h i') ?? 'Seuil atteint' }}</td>
                        <td><x-badge-niveau :niveau="$p->niveau" /></td>
                        <td class="petit">{{ $r->type->conseils()[0]['action'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="rapport-section">
        <h2>Alertes de la semaine</h2>
        @if ($alertes->isEmpty())
            <p class="secondaire">Aucune alerte.</p>
        @else
            <table class="tableau">
                <thead><tr><th scope="col">Émise le</th><th scope="col">État</th><th scope="col">Message</th><th scope="col">Prise en charge</th></tr></thead>
                <tbody>
                @foreach ($alertes as $a)
                    <tr>
                        <td class="sans-retour">{{ $a->created_at->translatedFormat('j M, H \h i') }}</td>
                        <td><x-badge-niveau :niveau="$a->niveau" /></td>
                        <td>{{ $a->message }}</td>
                        <td class="petit">{{ $a->acquittee_le ? ($a->acquereur?->name ?? 'Compte supprimé').', après '.$duree($a->created_at->diffInMinutes($a->acquittee_le)) : 'En attente' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="rapport-section">
        <h2>Changements et maintenances</h2>
        @if ($evenements->isEmpty())
            <p class="secondaire">Aucun changement de configuration cette semaine.</p>
        @else
            <ul class="rapport-evenements">
                @foreach ($evenements as $e)
                    <li><span class="discret">{{ $e->created_at->translatedFormat('j M, H \h i') }}</span> {{ $e->description }}
                        @if ($e->utilisateur)<span class="discret">({{ $e->utilisateur->name }})</span>@endif</li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
