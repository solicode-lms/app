@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __("Taux d'Intervention et de Remédiation Ciblée (T_intervention)"),
    'pageSubtitle' => __('Autonomie initiale après Live Coding et taux de résolution des remédiations enregistrées.'),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['taux_autonomie_formate'] ?? '--' }}</h3>
                <p>{{ __('Autonomie initiale') }}</p>
            </div>
            <div class="icon"><i class="fas fa-user-check"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['taux_resolution_formate'] ?? '--' }}</h3>
                <p>{{ __('Résolution des remédiations') }}</p>
            </div>
            <div class="icon"><i class="fas fa-bolt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $detail['total_bloques'] ?? 0 }}</h3>
                <p>{{ __('Tâches en remédiation active') }}</p>
            </div>
            <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $detail['total_resolus'] ?? 0 }} / {{ $detail['total_remedies'] ?? 0 }}</h3>
                <p>{{ __('Apprenants remédiés résolus') }}</p>
            </div>
            <div class="icon"><i class="fas fa-check-double"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-pie mr-1"></i>{{ __('Benchmark par session') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('Remédiés') }}</th>
                            <th>{{ __('Autonomie') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['benchmark'] ?? []) as $row)
                            <tr>
                                <td><span class="badge badge-light border">{{ $row['groupe_code'] }}</span></td>
                                <td>{{ $row['projet_titre'] }}</td>
                                <td>{{ $row['total_remedies'] }} / {{ $row['total_apprenants'] }}</td>
                                <td><strong>{{ $row['taux_autonomie_formate'] }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune session.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-notes-medical mr-1"></i>{{ __('Journal des remédiations') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 360px;">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Apprenant') }}</th>
                            <th>{{ __('Tâche') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Diagnostic') }}</th>
                            <th>{{ __('État') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['remediations_list'] ?? []) as $rem)
                            <tr>
                                <td>{{ $rem['apprenant_nom'] }}</td>
                                <td>{{ $rem['tache_titre'] }}</td>
                                <td><span class="badge badge-light border">{{ $rem['type_remediation'] }}</span></td>
                                <td class="small">{{ $rem['diagnostic'] ?? '--' }}</td>
                                <td>
                                    @if(!empty($rem['est_traite']) || !empty($rem['est_resolu']))
                                        <span class="badge badge-success">{{ __('Traité') }}</span>
                                        @if(!empty($rem['traite_le_label']))
                                            <div class="small text-muted">{{ $rem['traite_le_label'] }}</div>
                                        @endif
                                    @else
                                        <span class="badge badge-warning">{{ __('À accompagner') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucune remédiation enregistrée.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
