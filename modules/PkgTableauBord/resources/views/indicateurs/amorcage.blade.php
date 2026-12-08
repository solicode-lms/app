@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __("Temps d'Amorçage & Mise au Travail (T_amorçage)"),
    'pageSubtitle' => __("Délai entre le lancement officiel de la session et la première soumission de tâche."),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['delai_moyen_formate'] ?? '--' }}</h3>
                <p>{{ __('Délai moyen (présents)') }}</p>
            </div>
            <div class="icon"><i class="fas fa-stopwatch"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $detail['delai_median_formate'] ?? '--' }}</h3>
                <p>{{ __('Délai médian') }}</p>
            </div>
            <div class="icon"><i class="fas fa-balance-scale"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['taux_presence'] ?? 0 }}%</h3>
                <p>{{ __(':n / :t amorcés en séance', ['n' => $detail['nb_amorces'] ?? 0, 't' => $detail['total_apprenants'] ?? 0]) }}</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ $detail['seuil_optimal_formate'] ?? '--' }}</h3>
                <p>{{ __('Objectif SLA') }}</p>
            </div>
            <div class="icon"><i class="fas fa-bullseye"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-layer-group mr-1"></i>{{ __('Benchmark par session') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('Amorcés') }}</th>
                            <th>{{ __('Délai moyen') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['benchmark_sessions'] ?? []) as $row)
                            <tr>
                                <td><span class="badge badge-light border">{{ $row['groupe_code'] }}</span></td>
                                <td>{{ $row['projet_titre'] }}</td>
                                <td>{{ $row['nb_amorces'] }} / {{ $row['total_apprenants'] }} ({{ $row['taux_presence'] }}%)</td>
                                <td><strong>{{ $row['delai_moyen_formate'] }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune session sur ce périmètre.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list mr-1"></i>{{ __('Détail des apprenants') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 360px;">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Délai') }}</th>
                            <th>{{ __('Statut') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td>{{ $appr['nom_complet'] }}</td>
                                <td><span class="badge badge-light border">{{ $appr['groupe_code'] }}</span></td>
                                <td><strong>{{ $appr['delai_formate'] }}</strong></td>
                                <td><span class="badge badge-info">{{ $appr['statut_label'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucun apprenant.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
