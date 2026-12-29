@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Taux de Réalisation Validée par Sprint (TRVS)'),
    'pageSubtitle' => __('Proportion de projets validés (DONE) avant et après introduction du Live Coding N2.'),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('TRVS global')"
            :value="$detail['trvs_global_formate'] ?? '--'"
            icon="fas fa-chart-line"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Réalisations DONE')"
            :value="($detail['total_validees'] ?? 0) . ' / ' . ($detail['total_attendues'] ?? 0)"
            icon="fas fa-check-circle"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Avant Live Coding')"
            :value="isset($detail['trvs_avant_lc']) && $detail['trvs_avant_lc'] !== null ? $detail['trvs_avant_lc'] . '%' : '--'"
            icon="fas fa-step-backward"
            tone="neutral"
        />
        <x-ui.stat-card
            :label="__('Après Live Coding (Delta : :d)', ['d' => $detail['delta_trvs_formate'] ?? '--'])"
            :value="isset($detail['trvs_apres_lc']) && $detail['trvs_apres_lc'] !== null ? $detail['trvs_apres_lc'] . '%' : '--'"
            icon="fas fa-step-forward"
            tone="success"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-ui.card :title="__('Évolution par sprint')" icon="fas fa-stream" :padded="false">
            <div class="aui-table-wrap rounded-none border-0">
                <table class="aui-table">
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
                                <td><span class="aui-badge aui-badge-neutral">{{ $s['groupe_code'] }}</span></td>
                                <td>{{ $s['projet_titre'] }}</td>
                                <td><span class="aui-badge {{ $s['has_live_coding'] ? 'aui-badge-success' : 'aui-badge-neutral' }}">{{ $s['periode'] }}</span></td>
                                <td class="aui-tabular">{{ $s['n_validees'] }} / {{ $s['n_attendues'] }}</td>
                                <td class="aui-tabular font-semibold">{{ $s['trvs_formate'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun sprint.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('Réalisations du périmètre')" icon="fas fa-users" :padded="false">
            <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 360px;">
                <table class="aui-table">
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
                                <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                                <td>{{ $appr['projet_titre'] }}</td>
                                <td>
                                    <span class="aui-badge {{ $appr['est_valide'] ? 'aui-badge-success' : 'aui-badge-info' }}">
                                        {{ $appr['etat_code'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune réalisation.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
