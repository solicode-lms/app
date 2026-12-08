@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Couverture Pédagogique du Référentiel (ICP)'),
    'pageSubtitle' => __('Taux de validation (DONE) des micro-compétences sur les groupes du périmètre.'),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['taux_macro_formate'] ?? '--' }}</h3>
                <p>{{ __('Taux de couverture macro (ICP)') }}</p>
            </div>
            <div class="icon"><i class="fas fa-graduation-cap"></i></div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['total_validations'] ?? 0 }} / {{ $detail['total_requis'] ?? 0 }}</h3>
                <p>{{ __('Validations DONE') }}</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-lg-4 col-md-12">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ count($detail['groupes_benchmark'] ?? []) }}</h3>
                <p>{{ __('Groupes évalués') }}</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-layer-group mr-1"></i>{{ __('Couverture par groupe') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Filière') }}</th>
                            <th>{{ __('Effectif') }}</th>
                            <th>{{ __('Validations') }}</th>
                            <th>{{ __('ICP') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['groupes_benchmark'] ?? []) as $g)
                            <tr>
                                <td><span class="badge badge-light border">{{ $g['groupe_code'] }}</span></td>
                                <td class="small">{{ $g['filiere_nom'] }}</td>
                                <td>{{ $g['effectif'] }}</td>
                                <td>{{ $g['validations'] }} / {{ $g['requis'] }}</td>
                                <td><strong>{{ $g['icp_formate'] }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucun groupe.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-th mr-1"></i>{{ __('Matrice des micro-compétences') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 380px;">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Comp.') }}</th>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Micro-compétence') }}</th>
                            <th>{{ __('Validés') }}</th>
                            <th>{{ __('Taux') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['matrice_micro_competences'] ?? []) as $mc)
                            <tr>
                                <td><span class="badge badge-secondary">{{ $mc['competence_code'] }}</span></td>
                                <td><code>{{ $mc['code'] }}</code></td>
                                <td>{{ $mc['titre'] }}</td>
                                <td>{{ $mc['nb_valides'] }} / {{ $mc['total_inscrits'] }}</td>
                                <td><strong>{{ $mc['taux_formate'] }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucune micro-compétence.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
