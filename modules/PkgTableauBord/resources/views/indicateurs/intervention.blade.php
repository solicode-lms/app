@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __("Taux d'Intervention et de Remédiation Ciblée (T_intervention)"),
    'pageSubtitle' => __('Autonomie initiale après Live Coding et taux de résolution des remédiations enregistrées.'),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Autonomie initiale')"
            :value="$detail['taux_autonomie_formate'] ?? '--'"
            icon="fas fa-user-check"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Résolution des remédiations')"
            :value="$detail['taux_resolution_formate'] ?? '--'"
            icon="fas fa-bolt"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Tâches en remédiation active')"
            :value="$detail['total_bloques'] ?? 0"
            icon="fas fa-exclamation-circle"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Apprenants remédiés résolus')"
            :value="($detail['total_resolus'] ?? 0) . ' / ' . ($detail['total_remedies'] ?? 0)"
            icon="fas fa-check-double"
            tone="brand"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-ui.card :title="__('Benchmark par session')" icon="fas fa-chart-pie" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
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
                                    <td><span class="aui-badge aui-badge-neutral">{{ $row['groupe_code'] }}</span></td>
                                    <td>{{ $row['projet_titre'] }}</td>
                                    <td class="aui-tabular">{{ $row['total_remedies'] }} / {{ $row['total_apprenants'] }}</td>
                                    <td class="aui-tabular font-semibold">{{ $row['taux_autonomie_formate'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune session.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <div class="lg:col-span-7">
            <x-ui.card :title="__('Journal des remédiations')" icon="fas fa-notes-medical" :padded="false">
                <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 360px;">
                    <table class="aui-table">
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
                                    <td><span class="aui-badge aui-badge-neutral">{{ $rem['type_remediation'] }}</span></td>
                                    <td class="text-xs">{{ $rem['diagnostic'] ?? '--' }}</td>
                                    <td>
                                        @if(!empty($rem['est_traite']) || !empty($rem['est_resolu']))
                                            <span class="aui-badge aui-badge-success">{{ __('Traité') }}</span>
                                            @if(!empty($rem['traite_le_label']))
                                                <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);">{{ $rem['traite_le_label'] }}</div>
                                            @endif
                                        @else
                                            <span class="aui-badge aui-badge-warning">{{ __('À accompagner') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune remédiation enregistrée.') }}</td>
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
