@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __("Délai Moyen de File d'Attente Live Coding (T_file)"),
    'pageSubtitle' => __('Console FIFO Niveau 2 : suivi des passages en cours, file active et soutenances récentes.'),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['delai_moyen_formate'] ?? '--' }}</h3>
                <p>{{ __('Délai moyen en file') }}</p>
            </div>
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $detail['total_en_attente'] ?? 0 }}</h3>
                <p>{{ __('En attente (FIFO)') }}</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $detail['total_en_cours'] ?? 0 }}</h3>
                <p>{{ __('En passage Live Coding') }}</p>
            </div>
            <div class="icon"><i class="fas fa-laptop-code"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ $detail['temps_estime_solo_formate'] ?? '--' }}</h3>
                <p>{{ __('Projection Solo (4x4 : :g)', ['g' => $detail['temps_estime_groupe_formate'] ?? '--']) }}</p>
            </div>
            <div class="icon"><i class="fas fa-clock"></i></div>
        </div>
    </div>
</div>

@if(!empty($detail['en_cours']))
    <div class="callout callout-info">
        <h5 class="mb-1"><i class="fas fa-play-circle mr-1"></i>{{ __('Passage en cours : :nom', ['nom' => $detail['en_cours']['apprenant_nom']]) }}</h5>
        <p class="mb-0 small">
            {{ $detail['en_cours']['tache_titre'] }} — {{ __('Durée : :d', ['d' => $detail['en_cours']['duree_en_cours_formate']]) }}
        </p>
    </div>
@endif

<div class="row">
    <div class="col-lg-7">
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list-ol mr-1"></i>{{ __('File active FIFO') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Prototype') }}</th>
                            <th>{{ __('Attente') }}</th>
                            @if(empty($isAnonymized))
                                <th>{{ __('Action') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['file_active'] ?? []) as $item)
                            <tr>
                                <td><span class="badge badge-secondary">{{ $item['rang'] }}</span></td>
                                <td>{{ $item['apprenant_nom'] }}</td>
                                <td><span class="badge badge-light border">{{ $item['groupe_code'] }}</span></td>
                                <td>{{ $item['tache_titre'] }}</td>
                                <td><strong>{{ $item['temps_attente_formate'] }}</strong></td>
                                @if(empty($isAnonymized))
                                    <td>
                                        <form method="POST" action="{{ route('admin.PkgTableauBord.indicateurs.file-attente.appeler', ['id' => $item['id']]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-primary">
                                                <i class="fas fa-play mr-1"></i>{{ __('Appeler') }}
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ empty($isAnonymized) ? 6 : 5 }}" class="text-center text-muted py-3">{{ __('Aucun apprenant en attente.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history mr-1"></i>{{ __('Soutenances récentes') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Apprenant') }}</th>
                            <th>{{ __('Délai') }}</th>
                            <th>{{ __('Décision') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['soutenances_recentes'] ?? []) as $s)
                            <tr>
                                <td>{{ $s['apprenant_nom'] }}</td>
                                <td>{{ $s['delai_formate'] }}</td>
                                <td><span class="badge badge-info">{{ $s['decision'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">{{ __('Aucune soutenance mesurée.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
