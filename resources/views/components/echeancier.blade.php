<figure class="echeancier" aria-labelledby="titre-echeancier">
    <figcaption id="titre-echeancier" class="echeancier-titre">
        <h2>Échéancier des saturations</h2>
        <p>Date à laquelle chaque ressource atteindra son seuil d'alerte, sur les 30 prochains jours.</p>
    </figcaption>

    <div class="echeancier-defilant">
        <div class="echeancier-axe" style="--lignes: {{ $nbLignes }}">
            <div class="zone-proche" style="width: {{ $limiteCritique }}%"><span>Moins de 7 jours</span></div>

            @foreach ($graduations as $g)
                <div @class(['graduation', 'debut' => $loop->first, 'fin' => $loop->last]) style="left: {{ $g['position'] }}%" aria-hidden="true">
                    <span>{{ $g['texte'] }}</span>
                </div>
            @endforeach

            <ol class="echeancier-points">
                @foreach ($points as $pt)
                    @php($r = $pt['ressource'])
                    <li @class(['point', $r->dernierePrevision->niveau->value, 'a-droite' => $pt['aDroite']])
                        style="{{ $pt['aDroite'] ? 'right: '.(100 - $pt['position']) : 'left: '.$pt['position'] }}%; --ligne: {{ $pt['ligne'] }}">
                        <a href="{{ route('ressources.show', $r) }}">
                            <span class="point-nom">{{ $r->equipement->nom }}</span>
                            <span class="point-detail">{{ $r->libelle }}, {{ $r->dernierePrevision->delaiLisible() }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>

            @if ($points === [])
                <p class="echeancier-vide">Aucune saturation prévue dans les 30 prochains jours.</p>
            @endif
        </div>
    </div>

    @if ($auDela > 0)
        <p class="echeancier-note">
            {{ $auDela === 1 ? '1 autre ressource saturera' : $auDela.' autres ressources satureront' }} au-delà de 30 jours.
        </p>
    @endif
</figure>
