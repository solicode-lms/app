@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __('Validation des sprints'),
    'pageSubtitle' => __('Part des réalisations validées en fin de sprint, avec comparaison sans et avec soutenance Live Coding.'),
])

@section('indicateur-content')
@php
    $delta = $detail['delta_trvs'] ?? null;
    $deltaLabel = $delta === null ? null : (($delta >= 0 ? '+' : '') . $delta . ' pts');
    $deltaTone = $delta === null ? 'neutral' : ($delta >= 0 ? 'success' : 'warning');
@endphp

<div class="space-y-4">
    @if(!empty($isAnonymized))
        <x-ui.alert tone="info" icon="fas fa-user-shield" :title="__('Pourquoi le nom des apprenants ne figure pas')">
            {{ __("En mode Chercheur Anonymisé, l'avancement des réalisations est consulté de manière anonyme (#1..#N) pour analyser l'effet des sprints sur la cohorte.") }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Taux de validation')"
            :value="$detail['trvs_global_formate'] ?? '--'"
            :hint="__('Ensemble des sprints filtrés')"
            icon="fas fa-chart-line"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Réalisations validées')"
            :value="($detail['total_validees'] ?? 0) . ' / ' . ($detail['total_attendues'] ?? 0)"
            :hint="__('Total sur le périmètre')"
            icon="fas fa-check-circle"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Sprints sans soutenance')"
            :value="isset($detail['trvs_avant_lc']) && $detail['trvs_avant_lc'] !== null ? $detail['trvs_avant_lc'] . '%' : '--'"
            :hint="__('Base comparative initiale')"
            icon="fas fa-step-backward"
            tone="neutral"
        />
        <x-ui.stat-card
            :label="__('Sprints avec soutenance')"
            :value="isset($detail['trvs_apres_lc']) && $detail['trvs_apres_lc'] !== null ? $detail['trvs_apres_lc'] . '%' : '--'"
            :trend="$deltaLabel"
            :hint="__('Écart : :d', ['d' => $detail['delta_trvs_formate'] ?? '--'])"
            icon="fas fa-step-forward"
            :tone="$deltaTone"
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
                            <th>{{ __('Format') }}</th>
                            <th>{{ __('Validées') }}</th>
                            <th>{{ __('Taux') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['sprints_evolution'] ?? []) as $s)
                            @php
                                $tx = (float) ($s['trvs'] ?? 0);
                                $sTone = $tx >= 80 ? 'success' : ($tx >= 50 ? 'info' : 'warning');
                            @endphp
                            <tr>
                                <td><span class="aui-badge aui-badge-neutral">{{ $s['groupe_code'] }}</span></td>
                                <td class="max-w-[180px] truncate" title="{{ $s['projet_titre'] }}">{{ $s['projet_titre'] }}</td>
                                <td><span class="aui-badge {{ $s['has_live_coding'] ? 'aui-badge-success' : 'aui-badge-neutral' }}">{{ $s['periode'] }}</span></td>
                                <td class="aui-tabular">{{ $s['n_validees'] }} / {{ $s['n_attendues'] }}</td>
                                <td><span class="aui-badge aui-badge-{{ $sTone }} aui-tabular">{{ $s['trvs_formate'] }}</span></td>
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

        <x-ui.card
            :title="!empty($isAnonymized) ? __('Réalisations anonymisées') : __('Réalisations du périmètre')"
            :subtitle="!empty($isAnonymized) ? __('Identifiants séquentiels (#1..#N)') : null"
            icon="fas fa-users"
            :padded="false">
            <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 360px;">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('État') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td class="font-medium">{{ $appr['nom_complet'] }}</td>
                                <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                                <td class="max-w-[180px] truncate" title="{{ $appr['projet_titre'] }}">{{ $appr['projet_titre'] }}</td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $appr['etat_tone'] ?? ($appr['est_valide'] ? 'success' : 'info') }}">
                                        {{ $appr['etat_label'] ?? $appr['etat_code'] }}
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
