@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Validation Prototype & Gating (R_gating)'),
    'pageSubtitle' => __('Taux de réussite dès le premier essai lors de la soutenance Live Coding Niveau 2.'),
])

@section('indicateur-content')
@php $counts = $detail['counts'] ?? []; @endphp
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['taux_gating_formate'] ?? '--' }}</h3>
                <p>{{ __('Taux de gating (1er essai)') }}</p>
            </div>
            <div class="icon"><i class="fas fa-shield-alt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $counts['valides_1er'] ?? 0 }} / {{ $counts['total_evalues'] ?? 0 }}</h3>
                <p>{{ __('Validés au 1er essai') }}</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $counts['en_remediation'] ?? 0 }}</h3>
                <p>{{ __('En remédiation N2') }}</p>
            </div>
            <div class="icon"><i class="fas fa-tools"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ $detail['seuil_excellence'] ?? 80 }}%</h3>
                <p>{{ __('Seuil excellence') }}</p>
            </div>
            <div class="icon"><i class="fas fa-award"></i></div>
        </div>
    </div>
</div>

<div class="card card-outline card-info mb-3">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i>{{ __('Benchmark par session') }}</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th>{{ __('Groupe') }}</th>
                    <th>{{ __('Projet') }}</th>
                    <th>{{ __('Évalués') }}</th>
                    <th>{{ __('1er essai') }}</th>
                    <th>{{ __('Taux Gating') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($detail['benchmark_sessions'] ?? []) as $row)
                    <tr>
                        <td><span class="badge badge-light border">{{ $row['groupe_code'] }}</span></td>
                        <td>{{ $row['projet_titre'] }}</td>
                        <td>{{ $row['total_evalues'] }} / {{ $row['total_apprenants'] }}</td>
                        <td>{{ $row['valides_1er'] }}</td>
                        <td><strong>{{ $row['taux_gating_formate'] }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucune session évaluée.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-users mr-1"></i>{{ __('Détail des évaluations N2') }}</h3>
    </div>
    <div class="card-body p-0 table-responsive" style="max-height: 360px;">
        <table class="table table-sm table-striped mb-0">
            <thead>
                <tr>
                    <th>{{ __('Apprenant') }}</th>
                    <th>{{ __('Groupe') }}</th>
                    <th>{{ __('Prototype') }}</th>
                    <th>{{ __('Tentatives') }}</th>
                    <th>{{ __('Statut') }}</th>
                    <th>{{ __('Accès N3') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($detail['apprenants'] ?? []) as $appr)
                    <tr>
                        <td>{{ $appr['nom_complet'] }}</td>
                        <td><span class="badge badge-light border">{{ $appr['groupe_code'] }}</span></td>
                        <td>{{ $appr['prototype_titre'] }}</td>
                        <td>{{ $appr['tentatives'] }}</td>
                        <td><span class="badge badge-info">{{ $appr['statut_label'] }}</span></td>
                        <td>{{ $appr['acces_projet'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">{{ __('Aucun apprenant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
