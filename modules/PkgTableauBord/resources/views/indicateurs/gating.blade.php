@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Validation Prototype & Gating (R_gating)'),
    'pageSubtitle' => __('Taux de réussite dès le premier essai lors de la soutenance Live Coding Niveau 2.'),
])

@section('indicateur-content')
@php $counts = $detail['counts'] ?? []; @endphp
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Taux de gating (1er essai)')"
            :value="$detail['taux_gating_formate'] ?? '--'"
            icon="fas fa-shield-alt"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Validés au 1er essai')"
            :value="($counts['valides_1er'] ?? 0) . ' / ' . ($counts['total_evalues'] ?? 0)"
            icon="fas fa-check-circle"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('En remédiation N2')"
            :value="$counts['en_remediation'] ?? 0"
            icon="fas fa-tools"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Seuil excellence')"
            :value="($detail['seuil_excellence'] ?? 80) . '%'"
            icon="fas fa-award"
            tone="neutral"
        />
    </div>

    <x-ui.card :title="__('Benchmark par session')" icon="fas fa-chart-bar" :padded="false">
        <div class="aui-table-wrap rounded-none border-0">
            <table class="aui-table">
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
                            <td><span class="aui-badge aui-badge-neutral">{{ $row['groupe_code'] }}</span></td>
                            <td>{{ $row['projet_titre'] }}</td>
                            <td class="aui-tabular">{{ $row['total_evalues'] }} / {{ $row['total_apprenants'] }}</td>
                            <td class="aui-tabular">{{ $row['valides_1er'] }}</td>
                            <td class="aui-tabular font-semibold">{{ $row['taux_gating_formate'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune session évaluée.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <x-ui.card :title="__('Détail des évaluations N2')" icon="fas fa-users" :padded="false">
        <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 360px;">
            <table class="aui-table">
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
                            <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                            <td>{{ $appr['prototype_titre'] }}</td>
                            <td class="aui-tabular">{{ $appr['tentatives'] }}</td>
                            <td><span class="aui-badge aui-badge-info">{{ $appr['statut_label'] }}</span></td>
                            <td>{{ $appr['acces_projet'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
@endsection
