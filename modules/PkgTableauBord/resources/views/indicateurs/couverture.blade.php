@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __('Couverture des compétences'),
    'pageSubtitle' => __('Taux d\'acquisition des micro-compétences du référentiel sur les groupes analysés.'),
])

@section('indicateur-content')
@php
    $tauxMacro = (float) ($detail['taux_macro'] ?? 0);
    $cible = (float) ($detail['seuil_cible'] ?? 90.0);
    $impasse = (float) ($detail['seuil_impasse'] ?? 50.0);
    $seuilDef = __('Seuils de couverture : Cible (>= :cible %), En progression (:imp - :cible %), Sous le seuil (< :imp %).', [
        'cible' => $cible,
        'imp' => $impasse,
    ]);
    $badgeFor = static function (float $rate) use ($cible, $impasse): array {
        if ($rate >= $cible) {
            return ['label' => __('Cible atteinte'), 'tone' => 'success'];
        }
        if ($rate >= $impasse) {
            return ['label' => __('En progression'), 'tone' => 'info'];
        }

        return ['label' => __('Sous le seuil'), 'tone' => 'warning'];
    };
    $globalBadge = $badgeFor($tauxMacro);
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.stat-card
            :label="__('Couverture globale')"
            :value="$detail['taux_macro_formate'] ?? '--'"
            :trend="$globalBadge['label']"
            :hint="__('Objectif cible : >= :cible %', ['cible' => $cible])"
            icon="fas fa-graduation-cap"
            :tone="$globalBadge['tone']"
            :title="$seuilDef"
        />
        <x-ui.stat-card
            :label="__('Acquisitions validées')"
            :value="($detail['total_validations'] ?? 0) . ' / ' . ($detail['total_requis'] ?? 0)"
            :hint="__('Validations sur micro-compétences')"
            icon="fas fa-check-circle"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Groupes évalués')"
            :value="count($detail['groupes_benchmark'] ?? [])"
            :hint="__('Cohortes disposant d\'évaluations')"
            icon="fas fa-users"
            tone="brand"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-ui.card :title="__('Couverture par groupe')" icon="fas fa-layer-group" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>{{ __('Groupe') }}</th>
                                <th>{{ __('Filière') }}</th>
                                <th>{{ __('Effectif') }}</th>
                                <th>{{ __('Validées') }}</th>
                                <th>{{ __('Taux') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['groupes_benchmark'] ?? []) as $g)
                                @php $gBadge = $badgeFor((float) ($g['icp'] ?? 0)); @endphp
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $g['groupe_code'] }}</span></td>
                                    <td class="max-w-[140px] truncate text-xs" title="{{ $g['filiere_nom'] }}">{{ $g['filiere_nom'] }}</td>
                                    <td class="aui-tabular">{{ $g['effectif'] }}</td>
                                    <td class="aui-tabular">{{ $g['validations'] }} / {{ $g['requis'] }}</td>
                                    <td>
                                        <span class="aui-badge aui-badge-{{ $gBadge['tone'] }} aui-tabular" title="{{ $gBadge['label'] }} · {{ $seuilDef }}">
                                            {{ $g['icp_formate'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun groupe.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <div class="lg:col-span-7">
            <x-ui.card :title="__('Matrice des micro-compétences')" icon="fas fa-th" :padded="false">
                <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 380px;">
                    <table class="aui-table">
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
                                @php $mcBadge = $badgeFor((float) ($mc['taux'] ?? 0)); @endphp
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $mc['competence_code'] }}</span></td>
                                    <td><code class="aui-kbd">{{ $mc['code'] }}</code></td>
                                    <td class="max-w-[220px] truncate" title="{{ $mc['titre'] }}">{{ $mc['titre'] }}</td>
                                    <td class="aui-tabular">{{ $mc['nb_valides'] }} / {{ $mc['total_inscrits'] }}</td>
                                    <td><span class="aui-badge aui-badge-{{ $mcBadge['tone'] }} aui-tabular">{{ $mc['taux_formate'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune micro-compétence.') }}</td>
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
