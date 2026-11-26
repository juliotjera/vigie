@extends('layouts.app')

@section('titre', 'Alertes')

@section('contenu')
    <div class="tete-page">
        <div>
            <h1>Alertes</h1>
            <p class="resume">Une alerte est créée quand l'état d'une ressource s'aggrave. Elle reste à traiter jusqu'à sa prise en charge.</p>
        </div>
    </div>

    <section class="panneau">
        <nav class="onglets" aria-label="Filtrer les alertes" style="padding:0 12px">
            <a href="{{ route('alertes.index') }}" @if ($filtre !== 'toutes') aria-current="page" @endif>À traiter</a>
            <a href="{{ route('alertes.index', ['filtre' => 'toutes']) }}" @if ($filtre === 'toutes') aria-current="page" @endif>Historique complet</a>
        </nav>

        @if ($alertes->isEmpty())
            <p class="panneau-vide">
                {{ $filtre === 'toutes' ? 'Aucune alerte n\'a encore été émise.' : 'Aucune alerte à traiter. Les nouvelles alertes apparaîtront ici.' }}
            </p>
        @else
            <div class="tableau-defilant">
                <table class="tableau">
                    <thead>
                    <tr>
                        <th scope="col">Émise le</th>
                        <th scope="col">État</th>
                        <th scope="col">Message</th>
                        <th scope="col">Prise en charge</th>
                        @can('administrer')<th scope="col"><span class="visuellement-cache">Action</span></th>@endcan
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($alertes as $alerte)
                        <tr>
                            <td class="sans-retour">
                                <time datetime="{{ $alerte->created_at->toIso8601String() }}">{{ $alerte->created_at->translatedFormat('j M, H \h i') }}</time>
                            </td>
                            <td><x-badge-niveau :niveau="$alerte->niveau" /></td>
                            <td class="alerte-message"><a href="{{ route('ressources.show', $alerte->ressource) }}">{{ $alerte->message }}</a></td>
                            <td class="petit">
                                @if ($alerte->acquittee_le)
                                    {{ $alerte->acquereur?->name ?? 'Compte supprimé' }}
                                    <span class="sous-ligne">{{ $alerte->acquittee_le->translatedFormat('j M, H \h i') }}</span>
                                @else
                                    <span class="discret">En attente</span>
                                @endif
                            </td>
                            @can('administrer')
                                <td class="nombre">
                                    @unless ($alerte->acquittee_le)
                                        <form method="POST" action="{{ route('alertes.acquitter', $alerte) }}" class="en-ligne">
                                            @csrf @method('PATCH')
                                            <button class="bouton compact" type="submit">Prendre en charge</button>
                                        </form>
                                    @endunless
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($alertes->hasPages())
            <nav class="pagination" aria-label="Pages">
                @if ($alertes->previousPageUrl())<a href="{{ $alertes->previousPageUrl() }}">Page précédente</a>@else<span></span>@endif
                <span class="discret">Page {{ $alertes->currentPage() }} sur {{ $alertes->lastPage() }}</span>
                @if ($alertes->nextPageUrl())<a href="{{ $alertes->nextPageUrl() }}">Page suivante</a>@else<span></span>@endif
            </nav>
        @endif
    </section>
@endsection
