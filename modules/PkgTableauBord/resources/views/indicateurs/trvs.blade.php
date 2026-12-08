@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Taux de Réalisation Validée par Sprint (TRVS)'),
    'pageSubtitle' => __('Proportion de projets validés (DONE) avant et après introduction du Live Coding N2.'),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $detail['trvs_global_formate'] ?? '--' }}</h3>
                <p>{{ __('TRVS global') }}</p>
            </div>
            <div class="icon"><i class="fas fa-chart-line"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['total_validees'] ?? 0 }} / {{ $detail['total_attendues'] ?? 0 }}</h3>
                <p>{{ __('Réalisations DONE') }}</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ isset($detail['trvs_avant_lc']) && $detail['trvs_avant_lc'] !== null ? $detail['trvs_avant_lc'] . '%' : '--' }}</h3>
                <p>{{ __('Avant Live Coding') }}</p>
            </div>
            <div class="icon"><i class="fas fa-step-backward"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ isset($detail['trvs_apres_lc']) && $detail['trvs_apres_lc'] !== null ? $detail['trvs_apres_lc'] . '%' : '--' }}</h3>
                <p>{{ __('Après Live Coding (Delta : :d)', ['d' => $detail['delta_trvs_formate'] ?? '--']) }}</p>
            </div>
            <div class="icon"><i class="fas fa-step-forward"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-stream mr-1"></i>{{ __('Évolution par sprint') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Sprint / Projet') }}</th>
                            <th>{{ __('Période') }}</th>
                            <th>{{ __('Validées') }}</th>
                            <th>{{ __('TRVS') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['sprints_evolution'] ?? []) as $s)
                            <tr>
                                <td><span class="badge badge-light border">{{ $s['groupe_code'] }}</span></td>
                                <td>{{ $s['projet_titre'] }}</td>
                                <td><span class="badge {{ $s['has_live_coding'] ? 'badge-success' : 'badge-secondary' }}">{{ $s['periode'] }}</span></td>
                                <td>{{ $s['n_validees'] }} / {{ $s['n_attendues'] }}</td>
                                <td><strong>{{ $s['trvs_formate'] }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucun sprint.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-users mr-1"></i>{{ __('Réalisations du périmètre') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 360px;">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('État') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td>{{ $appr['nom_complet'] }}</td>
                                <td><span class="badge badge-light border">{{ $appr['groupe_code'] }}</span></td>
                                <td>{{ $appr['projet_titre'] }}</td>
                                <td>
                                    <span class="badge {{ $appr['est_valide'] ? 'badge-success' : 'badge-info' }}">
                                        {{ $appr['etat_code'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune réalisation.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
