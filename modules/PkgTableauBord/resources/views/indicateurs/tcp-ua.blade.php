@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Taux de Couverture de Planification des UA (TCP-UA)'),
    'pageSubtitle' => __("Part des unités d'apprentissage du référentiel alignées dans les sessions de formation."),
])

@section('indicateur-content')
<div class="row">
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $detail['tcp_ua_macro_formate'] ?? '--' }}</h3>
                <p>{{ __('Taux de planification TCP-UA') }}</p>
            </div>
            <div class="icon"><i class="fas fa-calendar-check"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $detail['total_couvertes'] ?? 0 }} / {{ $detail['total_attendues'] ?? 0 }}</h3>
                <p>{{ __('UA planifiées') }}</p>
            </div>
            <div class="icon"><i class="fas fa-check"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $detail['total_manquantes'] ?? 0 }}</h3>
                <p>{{ __('UA non planifiées') }}</p>
            </div>
            <div class="icon"><i class="fas fa-exclamation"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $detail['total_sessions'] ?? 0 }}</h3>
                <p>{{ __('Sessions de formation') }}</p>
            </div>
            <div class="icon"><i class="fas fa-folder-open"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-sitemap mr-1"></i>{{ __('Benchmark par filière') }}</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Filière') }}</th>
                            <th>{{ __('Sessions') }}</th>
                            <th>{{ __('Planifiées') }}</th>
                            <th>{{ __('TCP-UA') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['filieres_benchmark'] ?? []) as $f)
                            <tr>
                                <td><strong>{{ $f['filiere_code'] }}</strong> — {{ $f['filiere_nom'] }}</td>
                                <td>{{ $f['nb_sessions'] }}</td>
                                <td>{{ $f['couvertes_uas'] }} / {{ $f['total_uas'] }}</td>
                                <td><strong>{{ $f['tcp_ua_formate'] }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune filière.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list mr-1"></i>{{ __("Matrice des unités d'apprentissage") }}</h3>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 380px;">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Module') }}</th>
                            <th>{{ __('Comp.') }}</th>
                            <th>{{ __('Code UA') }}</th>
                            <th>{{ __('Libellé') }}</th>
                            <th>{{ __('Statut') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['matrice_uas'] ?? []) as $ua)
                            <tr>
                                <td><span class="badge badge-light border">{{ $ua['module_code'] }}</span></td>
                                <td><span class="badge badge-secondary">{{ $ua['comp_code'] }}</span></td>
                                <td><code>{{ $ua['code'] }}</code></td>
                                <td>{{ $ua['nom'] }}</td>
                                <td>
                                    @if($ua['est_couverte'])
                                        <span class="badge badge-success">{{ __('Planifiée') }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ __('Non planifiée') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucune UA.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
