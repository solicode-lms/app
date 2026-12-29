@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __('Couverture Pédagogique du Référentiel (ICP)'),
    'pageSubtitle' => __('Taux de validation (DONE) des micro-compétences sur les groupes du périmètre.'),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <x-ui.stat-card
            :label="__('Taux de couverture macro (ICP)')"
            :value="$detail['taux_macro_formate'] ?? '--'"
            icon="fas fa-graduation-cap"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Validations DONE')"
            :value="($detail['total_validations'] ?? 0) . ' / ' . ($detail['total_requis'] ?? 0)"
            icon="fas fa-check-circle"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Groupes évalués')"
            :value="count($detail['groupes_benchmark'] ?? [])"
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
                                <th>{{ __('Validations') }}</th>
                                <th>{{ __('ICP') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['groupes_benchmark'] ?? []) as $g)
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $g['groupe_code'] }}</span></td>
                                    <td class="text-xs">{{ $g['filiere_nom'] }}</td>
                                    <td class="aui-tabular">{{ $g['effectif'] }}</td>
                                    <td class="aui-tabular">{{ $g['validations'] }} / {{ $g['requis'] }}</td>
                                    <td class="aui-tabular font-semibold">{{ $g['icp_formate'] }}</td>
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
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $mc['competence_code'] }}</span></td>
                                    <td><code class="aui-kbd">{{ $mc['code'] }}</code></td>
                                    <td>{{ $mc['titre'] }}</td>
                                    <td class="aui-tabular">{{ $mc['nb_valides'] }} / {{ $mc['total_inscrits'] }}</td>
                                    <td class="aui-tabular font-semibold">{{ $mc['taux_formate'] }}</td>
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
