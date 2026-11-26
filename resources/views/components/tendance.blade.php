@props(['prevision' => null])
@php($pente = $prevision?->pente_par_jour)
@if ($pente === null)
    <span class="discret">—</span>
@else
    <span @class(['tendance', 'hausse' => $pente > 0.05, 'baisse' => $pente < -0.05])>
        {{ $pente > 0.05 ? '↗' : ($pente < -0.05 ? '↘' : '→') }}
        {{ ($pente >= 0 ? '+' : '').number_format($pente, abs($pente) < 10 ? 2 : 0, ',', ' ') }} %/j
    </span>
@endif
