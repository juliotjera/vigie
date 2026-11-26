@props(['ressource', 'prevision' => null])
@php
    $valeur = $prevision?->valeur_actuelle;
    $niveau = $prevision?->niveau ?? \App\Enums\Niveau::Inconnu;
@endphp
<div class="jauge" title="Seuil d'alerte : {{ $ressource->seuil }} %">
    <div class="jauge-piste">
        <div class="jauge-remplie {{ $niveau->value }}" style="width: {{ min(100, $valeur ?? 0) }}%"></div>
        <div class="jauge-seuil" style="left: {{ $ressource->seuil }}%"></div>
    </div>
    <span class="jauge-valeur">{{ $valeur !== null ? number_format($valeur, 1, ',', ' ').' %' : '—' }}</span>
</div>
