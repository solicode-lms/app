@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Taux de Couverture de Planification des UA (TCP-UA)'),
    'pageSubtitle' => __("Part des unités d'apprentissage du référentiel alignées dans les sessions de formation."),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Taux de planification TCP-UA')"
            :value="$detail['tcp_ua_macro_formate'] ?? '--'"
            icon="fas fa-calendar-check"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('UA planifiées')"
            :value="($detail['total_couvertes'] ?? 0) . ' / ' . ($detail['total_attendues'] ?? 0)"
            icon="fas fa-check"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('UA non planifiées')"
            :value="$detail['total_manquantes'] ?? 0"
            icon="fas fa-exclamation"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Sessions de formation')"
            :value="$detail['total_sessions'] ?? 0"
            icon="fas fa-folder-open"
            tone="brand"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-ui.card :title="__('Benchmark par filière')" icon="fas fa-sitemap" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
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
                                    <td class="aui-tabular">{{ $f['nb_sessions'] }}</td>
                                    <td class="aui-tabular">{{ $f['couvertes_uas'] }} / {{ $f['total_uas'] }}</td>
                                    <td class="aui-tabular font-semibold">{{ $f['tcp_ua_formate'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune filière.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <div class="lg:col-span-7">
            <x-ui.card :title="__('Matrice des unités d\'apprentissage')" icon="fas fa-list" :padded="false">
                <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 380px;">
                    <table class="aui-table">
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
                                    <td><span class="aui-badge aui-badge-neutral">{{ $ua['module_code'] }}</span></td>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $ua['comp_code'] }}</span></td>
                                    <td><code class="aui-kbd">{{ $ua['code'] }}</code></td>
                                    <td>{{ $ua['nom'] }}</td>
                                    <td>
                                        @if($ua['est_couverte'])
                                            <span class="aui-badge aui-badge-success">{{ __('Planifiée') }}</span>
                                        @else
                                            <span class="aui-badge aui-badge-warning">{{ __('Non planifiée') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune UA.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
@endsection
