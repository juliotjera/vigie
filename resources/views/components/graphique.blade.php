<svg class="graphique" viewBox="0 0 {{ $largeur }} {{ $hauteur }}" role="img"
     aria-label="Évolution de {{ $ressource->libelle }} et tendance prévue">
    {{-- Zone future (à droite de « maintenant ») --}}
    <rect class="zone-future" x="{{ $xMaintenant }}" y="{{ $haut }}" width="{{ $largeur - $droite - $xMaintenant }}" height="{{ $hauteur - $haut - $bas }}"/>

    @foreach ($graduationsY as $g)
        <line class="grille" x1="{{ $gauche }}" x2="{{ $largeur - $droite }}" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}"/>
        <text class="texte-axe" x="{{ $gauche - 6 }}" y="{{ $g['y'] + 4 }}" text-anchor="end">{{ $g['texte'] }}</text>
    @endforeach
    @foreach ($graduationsX as $g)
        <text class="texte-axe" x="{{ $g['x'] }}" y="{{ $hauteur - 8 }}" text-anchor="middle">{{ $g['texte'] }}</text>
    @endforeach

    @if ($aire)
        <path class="aire" d="{{ $aire }}"/>
        <polyline class="courbe" points="{{ $courbe }}"/>
    @endif

    <line class="seuil" x1="{{ $gauche }}" x2="{{ $largeur - $droite }}" y1="{{ $ySeuil }}" y2="{{ $ySeuil }}"/>
    <text class="texte-seuil" x="{{ $gauche + 6 }}" y="{{ $ySeuil - 5 }}">Seuil {{ $ressource->seuil }} %</text>

    <line class="maintenant" x1="{{ $xMaintenant }}" x2="{{ $xMaintenant }}" y1="{{ $haut }}" y2="{{ $hauteur - $bas }}"/>
    @unless ($compact)
        <text class="texte-axe" x="{{ $xMaintenant - 5 }}" y="{{ $hauteur - $bas - 6 }}" text-anchor="end">maintenant</text>
    @endunless

    @if ($projection)
        <line class="projection" x1="{{ $projection['x1'] }}" y1="{{ $projection['y1'] }}" x2="{{ $projection['x2'] }}" y2="{{ $projection['y2'] }}"/>
    @endif

    @if ($saturation)
        <circle class="point-saturation" cx="{{ $saturation['x'] }}" cy="{{ $saturation['y'] }}" r="5.5"/>
        @unless ($compact)
            <text class="texte-saturation" x="{{ $saturation['x'] - 9 }}" y="{{ $saturation['y'] - 11 }}" text-anchor="end">Saturation : {{ $saturation['texte'] }}</text>
        @endunless
    @endif
</svg>
