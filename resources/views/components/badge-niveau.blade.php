@props(['niveau'])
@php($niveau ??= \App\Enums\Niveau::Inconnu)
<span {{ $attributes->class(['etat', $niveau->value]) }}>{{ $niveau->libelle() }}</span>
