@props(['prevision' => null])
@if ($prevision?->saturation_prevue_le === null)
    <span class="discret">{{ $prevision?->niveau === \App\Enums\Niveau::Inconnu ? '—' : 'Non prévue' }}</span>
@elseif ($prevision->saturation_prevue_le->gt($prevision->calculee_le->copy()->addYear()))
    <span class="discret">Au-delà d'un an</span>
@else
    <div>{{ ucfirst($prevision->delaiLisible()) }}</div>
    <div class="discret petit">{{ $prevision->saturation_prevue_le->translatedFormat('D d M, H\hi') }}</div>
@endif
