@props(['prevision' => null])
@php($pente = $prevision?->pente_par_jour)
@if ($pente === null)
    <span class="discret">Inconnue</span>
@else
    @php($sens = $pente > 0.05 ? 'hausse' : ($pente < -0.05 ? 'baisse' : 'stable'))
    <span class="progression {{ $sens }}" title="Points de pourcentage gagnés ou perdus par jour">
        @if ($sens === 'stable')
            Stable
        @else
            {{ ($pente > 0 ? '+' : '−').number_format(abs($pente), abs($pente) < 10 ? 1 : 0, ',', ' ') }} pt/jour
        @endif
    </span>
@endif
