@props(['nom', 'libelle', 'type' => 'text', 'valeur' => null, 'aide' => null])
<div {{ $attributes->only('class')->class('champ') }}>
    <label for="{{ $nom }}">{{ $libelle }}</label>
    @if ($type === 'select')
        <select id="{{ $nom }}" name="{{ $nom }}" {{ $attributes->except('class') }}>{{ $slot }}</select>
    @else
        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom, $valeur) }}" {{ $attributes->except('class') }}>
    @endif
    @if ($aide)<div class="aide">{{ $aide }}</div>@endif
    @error($nom)<div class="erreur">{{ $message }}</div>@enderror
</div>
