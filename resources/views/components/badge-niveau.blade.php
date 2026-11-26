@props(['niveau'])
@php($niveau ??= \App\Enums\Niveau::Inconnu)
<span {{ $attributes->class(['badge', $niveau->value]) }}>{{ $niveau->libelle() }}</span>
