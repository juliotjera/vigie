@props(['nom', 'libelle', 'type' => 'text', 'valeur' => null, 'aide' => null])
@php
    $enErreur = $errors->has($nom);
    $decrit = trim(($aide ? "aide-$nom " : '').($enErreur ? "erreur-$nom" : ''));
@endphp
<div {{ $attributes->only('class')->class('champ') }}>
    <label for="{{ $nom }}">{{ $libelle }}</label>
    @if ($type === 'select')
        <select id="{{ $nom }}" name="{{ $nom }}" @if ($decrit) aria-describedby="{{ $decrit }}" @endif {{ $attributes->except('class') }}>{{ $slot }}</select>
    @else
        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom, $valeur) }}"
               @if ($enErreur) aria-invalid="true" @endif
               @if ($decrit) aria-describedby="{{ $decrit }}" @endif
               {{ $attributes->except('class') }}>
    @endif
    @if ($aide)<p class="aide" id="aide-{{ $nom }}">{{ $aide }}</p>@endif
    @error($nom)<p class="erreur" id="erreur-{{ $nom }}">{{ $message }}</p>@enderror
</div>
