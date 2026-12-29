@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Fréquence de Révision & Stabilité du Premier Jet (F_révision)'),
    'pageSubtitle' => __('Nombre moyen de retours en correction par tâche et taux de validation directe.'),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Fréquence moyenne de révision')"
            :value="$detail['frequence_globale_formatee'] ?? '--'"
            icon="fas fa-redo-alt"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Réussite au 1er jet')"
            :value="$detail['taux_premier_jet_formate'] ?? '--'"
            icon="fas fa-check-double"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Total révisions enregistrées')"
            :value="$detail['total_revisions'] ?? 0"
            icon="fas fa-exchange-alt"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Tâches analysées')"
            :value="$detail['total_taches'] ?? 0"
            icon="fas fa-tasks"
            tone="neutral"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-ui.card :title="__('Top tâches générant le plus de révisions')" icon="fas fa-fire" :padded="false">
            <div class="aui-table-wrap rounded-none border-0">
                <table class="aui-table">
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
                                <td><span class="aui-badge aui-badge-warning aui-tabular">{{ $t['total_rejets'] }}</span></td>
                                <td class="aui-tabular">{{ $t['total_evaluations'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune révision enregistrée.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('Synthèse par apprenant')" icon="fas fa-users" :padded="false">
            <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 340px;">
                <table class="aui-table">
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
                                <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                                <td class="aui-tabular">{{ $appr['total_taches'] }}</td>
                                <td class="aui-tabular">{{ $appr['total_revisions'] }}</td>
                                <td class="aui-tabular">{{ $appr['taux_premier_jet'] !== null ? $appr['taux_premier_jet'] . '%' : '--' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
