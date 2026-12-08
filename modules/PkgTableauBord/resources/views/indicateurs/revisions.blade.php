@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Fréquence de Révision & Stabilité du Premier Jet (F_révision)'),
    'pageSubtitle' => __('Nombre moyen de retours en correction par tâche et taux de validation directe.'),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['frequence_globale_formatee'] ?? '--' }}</h3>
                <p>{{ __('Fréquence moyenne de révision') }}</p>
            </div>
            <div class="icon"><i class="fas fa-redo-alt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['taux_premier_jet_formate'] ?? '--' }}</h3>
                <p>{{ __('Réussite au 1er jet') }}</p>
            </div>
            <div class="icon"><i class="fas fa-check-double"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $detail['total_revisions'] ?? 0 }}</h3>
                <p>{{ __('Total révisions enregistrées') }}</p>
            </div>
            <div class="icon"><i class="fas fa-exchange-alt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3>{{ $detail['total_taches'] ?? 0 }}</h3>
                <p>{{ __('Tâches analysées') }}</p>
            </div>
            <div class="icon"><i class="fas fa-tasks"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-fire mr-1"></i>{{ __('Top tâches générant le plus de révisions') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Tâche') }}</th>
                            <th>{{ __('Révisions') }}</th>
                            <th>{{ __('Évaluations') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['taches_pareto'] ?? []) as $t)
                            <tr>
                                <td>{{ $t['titre'] }}</td>
                                <td><span class="badge badge-warning">{{ $t['total_rejets'] }}</span></td>
                                <td>{{ $t['total_evaluations'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">{{ __('Aucune révision enregistrée.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-users mr-1"></i>{{ __('Synthèse par apprenant') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 340px;">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Tâches') }}</th>
                            <th>{{ __('Révisions') }}</th>
                            <th>{{ __('1er jet') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td>{{ $appr['nom_complet'] }}</td>
                                <td><span class="badge badge-light border">{{ $appr['groupe_code'] }}</span></td>
                                <td>{{ $appr['total_taches'] }}</td>
                                <td>{{ $appr['total_revisions'] }}</td>
                                <td>{{ $appr['taux_premier_jet'] !== null ? $appr['taux_premier_jet'] . '%' : '--' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucun apprenant.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
