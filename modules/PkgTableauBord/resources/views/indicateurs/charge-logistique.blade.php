@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Charge Logistique Hebdomadaire (C_logistique)'),
    'pageSubtitle' => __('Estimation standardisée du temps administratif par session (conception, suivi, validation, feedbacks).'),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Charge moyenne par formateur')"
            :value="$detail['charge_moyenne_formatee'] ?? '--'"
            icon="fas fa-clipboard-check"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Formateur(s) analysé(s)')"
            :value="$detail['nombre_formateurs'] ?? 0"
            icon="fas fa-chalkboard-teacher"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Plafond cible (:s sem.)', ['s' => $detail['nb_semaines'] ?? 2])"
            :value="($detail['plafond_cible'] ?? 0) . ' h'"
            icon="fas fa-bullseye"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Seuil alerte surcharge')"
            :value="($detail['seuil_alerte'] ?? 0) . ' h'"
            icon="fas fa-exclamation-triangle"
            tone="warning"
        />
    </div>

    <x-ui.card :title="__('Benchmark de charge logistique')" icon="fas fa-table" :padded="false">
        <div class="aui-table-wrap rounded-none border-0">
            <table class="aui-table">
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
                            <td class="font-semibold">{{ $row['formateur_nom'] }}</td>
                            <td class="aui-tabular">{{ $row['nb_sessions'] }}</td>
                            <td class="aui-tabular">{{ $row['conception_min'] }}</td>
                            <td class="aui-tabular">{{ $row['suivi_min'] }}</td>
                            <td class="aui-tabular">{{ $row['validation_min'] }}</td>
                            <td class="aui-tabular">{{ $row['feedback_min'] }}</td>
                            <td><span class="aui-badge aui-badge-info aui-tabular">{{ $row['total_heures_formate'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune donnée formateur.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
@endsection
