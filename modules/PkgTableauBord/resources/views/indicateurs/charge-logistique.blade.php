@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Charge Logistique Hebdomadaire (C_logistique)'),
    'pageSubtitle' => __('Estimation standardisée du temps administratif par session (conception, suivi, validation, feedbacks).'),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['charge_moyenne_formatee'] ?? '--' }}</h3>
                <p>{{ __('Charge moyenne par formateur') }}</p>
            </div>
            <div class="icon"><i class="fas fa-clipboard-check"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $detail['nombre_formateurs'] ?? 0 }}</h3>
                <p>{{ __('Formateur(s) analysé(s)') }}</p>
            </div>
            <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['plafond_cible'] ?? 0 }} h</h3>
                <p>{{ __('Plafond cible (:s sem.)', ['s' => $detail['nb_semaines'] ?? 2]) }}</p>
            </div>
            <div class="icon"><i class="fas fa-bullseye"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $detail['seuil_alerte'] ?? 0 }} h</h3>
                <p>{{ __('Seuil alerte surcharge') }}</p>
            </div>
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-table mr-1"></i>{{ __('Benchmark de charge logistique') }}</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th>{{ __('Formateur') }}</th>
                    <th>{{ __('Sessions') }}</th>
                    <th>{{ __('Conception (min)') }}</th>
                    <th>{{ __('Suivi (min)') }}</th>
                    <th>{{ __('Validation (min)') }}</th>
                    <th>{{ __('Feedbacks (min)') }}</th>
                    <th>{{ __('Total / session') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($detail['benchmark'] ?? []) as $row)
                    <tr>
                        <td><strong>{{ $row['formateur_nom'] }}</strong></td>
                        <td>{{ $row['nb_sessions'] }}</td>
                        <td>{{ $row['conception_min'] }}</td>
                        <td>{{ $row['suivi_min'] }}</td>
                        <td>{{ $row['validation_min'] }}</td>
                        <td>{{ $row['feedback_min'] }}</td>
                        <td><span class="badge badge-info">{{ $row['total_heures_formate'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">{{ __('Aucune donnée formateur.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
