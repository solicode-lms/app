@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __('Charge de préparation et suivi'),
    'pageSubtitle' => __('Estimation standardisée du temps formateur moyen par session (conception, suivi, validation, retours).'),
])

@section('indicateur-content')
@php
    $heures = (float) ($detail['charge_moyenne_heures'] ?? 0);
    $opt = (float) ($detail['seuil_optimal'] ?? 2.5);
    $plaf = (float) ($detail['plafond_cible'] ?? 3.0);
    $al = (float) ($detail['seuil_alerte'] ?? 5.0);
    $seuilDefinition = __('Seuils par session : Maîtrisée (<= :opt h), Cible (<= :plaf h), Alerte (> :al h).', [
        'opt' => $opt,
        'plaf' => $plaf,
        'al' => $al,
    ]);
    $badgeFor = static function (float $val) use ($opt, $plaf, $al): array {
        if ($val <= $opt) {
            return ['label' => __('Maîtrisée'), 'tone' => 'success'];
        }
        if ($val <= $plaf) {
            return ['label' => __('Dans la cible'), 'tone' => 'info'];
        }
        if ($val <= $al) {
            return ['label' => __('Vigilance'), 'tone' => 'warning'];
        }

        return ['label' => __('Surcharge'), 'tone' => 'danger'];
    };
    $globalBadge = $badgeFor($heures);
@endphp

<div class="space-y-4">
    @if(!empty($isAnonymized))
        <x-ui.alert tone="info" icon="fas fa-user-shield" :title="__('Pourquoi le nom des formateurs ne figure pas')">
            {{ __("En mode Chercheur Anonymisé, les identités des formateurs sont masquées afin d'évaluer la charge organisationnelle des sessions sans juger les individus.") }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Charge moyenne / session')"
            :value="$detail['charge_moyenne_formatee'] ?? '--'"
            :trend="$globalBadge['label']"
            :hint="__('Cible : <= :cible h par session', ['cible' => $plaf])"
            icon="fas fa-clipboard-check"
            :tone="$globalBadge['tone']"
            :title="$seuilDefinition"
        />
        <x-ui.stat-card
            :label="__('Formateur(s) analysé(s)')"
            :value="$detail['nombre_formateurs'] ?? 0"
            :hint="__('Rattachés aux sessions filtrées')"
            icon="fas fa-chalkboard-teacher"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Plafond cible / session')"
            :value="$plaf . ' h'"
            :hint="__('Seuil optimal : <= :opt h', ['opt' => $opt])"
            icon="fas fa-bullseye"
            tone="success"
            :title="$seuilDefinition"
        />
        <x-ui.stat-card
            :label="__('Seuil alerte / session')"
            :value="$al . ' h'"
            :hint="__('Au-delà : surcharge administrative')"
            icon="fas fa-exclamation-triangle"
            tone="warning"
            :title="$seuilDefinition"
        />
    </div>

    <x-ui.card
        :title="!empty($isAnonymized) ? __('Comparatif anonymisé par formateur') : __('Comparatif par formateur')"
        :subtitle="!empty($isAnonymized) ? __('Identifiants séquentiels (#1..#N) — moyennes estimées par session') : __('Moyennes estimées par session')"
        icon="fas fa-table"
        :padded="false">
        <div class="aui-table-wrap rounded-none border-0">
            <table class="aui-table">
                <thead>
                    <tr>
                        <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Formateur') }}</th>
                        <th>{{ __('Sessions') }}</th>
                        <th>{{ __('Conception (min)') }}</th>
                        <th>{{ __('Suivi (min)') }}</th>
                        <th>{{ __('Validation (min)') }}</th>
                        <th>{{ __('Retours (min)') }}</th>
                        <th>{{ __('Total / session') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($detail['benchmark'] ?? []) as $row)
                        @php $rowBadge = $badgeFor((float) ($row['total_heures'] ?? 0)); @endphp
                        <tr>
                            <td class="font-semibold">{{ $row['formateur_nom'] }}</td>
                            <td class="aui-tabular">{{ $row['nb_sessions'] }}</td>
                            <td class="aui-tabular">{{ $row['conception_min'] }}</td>
                            <td class="aui-tabular">{{ $row['suivi_min'] }}</td>
                            <td class="aui-tabular">{{ $row['validation_min'] }}</td>
                            <td class="aui-tabular">{{ $row['feedback_min'] }}</td>
                            <td>
                                <span class="aui-badge aui-badge-{{ $rowBadge['tone'] }} aui-tabular" title="{{ $rowBadge['label'] }} · {{ $seuilDefinition }}">
                                    {{ $row['total_heures_formate'] }}
                                </span>
                            </td>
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
