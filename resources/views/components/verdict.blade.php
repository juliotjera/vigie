@props(['ressource', 'prevision' => null])
@php
    $p = $prevision;
    $nombre = fn (?float $v, int $d = 1) => number_format((float) $v, $d, ',', ' ');
    $periode = $p?->tendance === 'recente'
        ? 'sur les '.\App\Services\Prevision\PredicteurSaturation::libelleFenetreRecente().', nettement plus vite que d\'habitude'
        : 'sur les '.config('vigie.prevision.fenetre_fond_jours').' derniers jours';
@endphp
<div {{ $attributes->class(['verdict', $p?->niveau->value ?? 'inconnu']) }} role="status">
    <x-badge-niveau :niveau="$p?->niveau" />
    <p class="verdict-texte">
        @if ($p === null || $p->niveau === \App\Enums\Niveau::Inconnu)
            <strong>Pas encore de prévision.</strong>
            <span class="secondaire">Il faut au moins {{ config('vigie.prevision.mesures_minimum') }} mesures couvrant {{ $ressource->type->estCumulative() ? config('vigie.prevision.historique_minimum_heures') : config('vigie.prevision.historique_minimum_cyclique_heures') }} h d'observation ; {{ $p?->nb_mesures ?? 0 }} mesure(s) pour l'instant.</span>
        @elseif ($p->valeur_actuelle >= $ressource->seuil)
            <strong>Seuil dépassé : {{ $nombre($p->valeur_actuelle) }} % pour un seuil de {{ $ressource->seuil }} %.</strong>
            <span class="secondaire">Une intervention est nécessaire dès maintenant.</span>
        @elseif ($p->saturation_prevue_le === null && $p->pente_par_jour > 0)
            <strong>Pas de saturation prévue avant un an.</strong>
            <span class="secondaire">La hausse est très lente : {{ $nombre($p->pente_par_jour, 2) }} point par jour {{ $periode }}.</span>
        @elseif ($p->saturation_prevue_le === null)
            <strong>Aucune saturation prévue.</strong>
            <span class="secondaire">L'utilisation est stable ou en baisse {{ $periode }} ({{ $nombre($p->valeur_actuelle) }} % actuellement).</span>
        @else
            <strong>Atteindra {{ $ressource->seuil }} % {{ $p->delaiLisible() }}, {{ $p->saturation_prevue_le->translatedFormat('l j F \v\e\r\s H \h i') }}.</strong>
            <span class="secondaire">
                Utilisation actuelle {{ $nombre($p->valeur_actuelle) }} %, en hausse de {{ $nombre($p->pente_par_jour) }} points par jour {{ $periode }}.
            </span>
        @endif
    </p>
</div>
