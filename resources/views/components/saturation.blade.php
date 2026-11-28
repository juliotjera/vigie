@props(['prevision' => null])
@if ($prevision === null || $prevision->niveau === \App\Enums\Niveau::Inconnu)
    <span class="discret">Historique trop court</span>
@elseif ($prevision->saturation_prevue_le === null)
    <span class="secondaire">Aucune</span>
@elseif ($prevision->saturation_prevue_le->gt($prevision->calculee_le->copy()->addYear()))
    <span class="secondaire">Plus d'un an</span>
@else
    <span class="sans-retour">{{ ucfirst($prevision->delaiLisible()) }}</span>
    <span class="sous-ligne sans-retour">{{ $prevision->saturation_prevue_le->translatedFormat('D j M, H \h i') }}</span>
@endif
