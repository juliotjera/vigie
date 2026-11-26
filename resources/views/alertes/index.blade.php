@extends('layouts.app')

@section('titre', 'Alertes')

@section('contenu')
    <div class="entete">
        <div>
            <h1>Alertes</h1>
            <p>Une alerte est créée quand une prévision s'aggrave. Elle reste active jusqu'à son acquittement.</p>
        </div>
        <nav class="onglets">
            <a href="{{ route('alertes.index') }}" @class(['actif' => $filtre !== 'toutes'])>À traiter</a>
            <a href="{{ route('alertes.index', ['filtre' => 'toutes']) }}" @class(['actif' => $filtre === 'toutes'])>Historique complet</a>
        </nav>
    </div>

    <section class="carte">
        <div class="tableau-defilant">
            <table class="tableau">
                <thead>
                <tr><th>Date</th><th>Niveau</th><th>Message</th><th>Prise en charge</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($alertes as $alerte)
                    <tr>
                        <td class="petit" style="white-space:nowrap">{{ $alerte->created_at->translatedFormat('d/m/Y H\hi') }}</td>
                        <td><x-badge-niveau :niveau="$alerte->niveau" /></td>
                        <td><a href="{{ route('ressources.show', $alerte->ressource) }}" style="color:inherit">{{ $alerte->message }}</a></td>
                        <td class="petit">
                            @if ($alerte->acquittee_le)
                                {{ $alerte->acquereur?->name ?? '—' }}<div class="discret">{{ $alerte->acquittee_le->translatedFormat('d/m H\hi') }}</div>
                            @else
                                <span class="discret">En attente</span>
                            @endif
                        </td>
                        <td class="nombre">
                            @if (! $alerte->acquittee_le)
                                @can('administrer')
                                    <form method="POST" action="{{ route('alertes.acquitter', $alerte) }}" class="en-ligne">
                                        @csrf @method('PATCH')
                                        <button class="bouton mini" type="submit">Acquitter</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vide">Aucune alerte {{ $filtre === 'toutes' ? '' : 'à traiter' }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($alertes->hasPages())
            <div class="pagination">
                @if ($alertes->previousPageUrl())<a href="{{ $alertes->previousPageUrl() }}">← Précédentes</a>@endif
                <span class="courante">Page {{ $alertes->currentPage() }} / {{ $alertes->lastPage() }}</span>
                @if ($alertes->nextPageUrl())<a href="{{ $alertes->nextPageUrl() }}">Suivantes →</a>@endif
            </div>
        @endif
    </section>
@endsection
