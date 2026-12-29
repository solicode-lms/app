@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __("Planification des unités d'apprentissage"),
    'pageSubtitle' => __("Part des unités d'apprentissage du référentiel intégrées dans les sessions de formation."),
])

@section('indicateur-content')
@php
    $macro = (float) ($detail['tcp_ua_macro'] ?? 0);
    $cible = (float) ($detail['seuil_cible'] ?? 90.0);
    $impasse = (float) ($detail['seuil_impasse'] ?? 50.0);
    $seuilDef = __('Seuils de planification : Complète (>= :cible %), Partielle (:imp - :cible %), Incomplète (< :imp %).', [
        'cible' => $cible,
        'imp' => $impasse,
    ]);
    $badgeFor = static function (?float $rate) use ($cible, $impasse): array {
        if ($rate === null) {
            return ['label' => null, 'tone' => 'neutral'];
        }
        if ($rate >= $cible) {
            return ['label' => __('Complète'), 'tone' => 'success'];
        }
        if ($rate >= $impasse) {
            return ['label' => __('Partielle'), 'tone' => 'info'];
        }

        return ['label' => __('Incomplète'), 'tone' => 'warning'];
    };
    $globalBadge = $badgeFor($macro);
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Taux de planification')"
            :value="$detail['tcp_ua_macro_formate'] ?? '--'"
            :trend="$globalBadge['label']"
            :hint="__('Cible programme : >= :cible %', ['cible' => $cible])"
            icon="fas fa-calendar-check"
            :tone="$globalBadge['tone']"
            :title="$seuilDef"
        />
        <x-ui.stat-card
            :label="__('Unités planifiées')"
            :value="($detail['total_couvertes'] ?? 0) . ' / ' . ($detail['total_attendues'] ?? 0)"
            :hint="__('Intégrées en session')"
            icon="fas fa-check"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Unités non planifiées')"
            :value="$detail['total_manquantes'] ?? 0"
            :hint="__('Restantes sur le programme')"
            icon="fas fa-exclamation"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Sessions de formation')"
            :value="$detail['total_sessions'] ?? 0"
            :hint="__('Sessions prises en compte')"
            icon="fas fa-folder-open"
            tone="brand"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-ui.card :title="__('Comparatif par filière')" icon="fas fa-sitemap" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>{{ __('Filière') }}</th>
                                <th>{{ __('Sessions') }}</th>
                                <th>{{ __('Planifiées') }}</th>
                                <th>{{ __('Taux') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['filieres_benchmark'] ?? []) as $f)
                                @php $fBadge = $badgeFor(isset($f['tcp_ua']) && $f['tcp_ua'] !== null ? (float) $f['tcp_ua'] : null); @endphp
                                <tr>
                                    <td class="max-w-[180px] truncate" title="{{ $f['filiere_code'] }} — {{ $f['filiere_nom'] }}">
                                        <strong>{{ $f['filiere_code'] }}</strong> — {{ $f['filiere_nom'] }}
                                    </td>
                                    <td class="aui-tabular">{{ $f['nb_sessions'] }}</td>
                                    <td class="aui-tabular">{{ $f['couvertes_uas'] }} / {{ $f['total_uas'] }}</td>
                                    <td>
                                        <span class="aui-badge aui-badge-{{ $fBadge['tone'] }} aui-tabular" title="{{ $seuilDef }}">
                                            {{ $f['tcp_ua_formate'] }}
                                        </span>
                                    </td>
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
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Unité d\'apprentissage') }}</th>
                                <th>{{ __('Statut') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['matrice_uas'] ?? []) as $ua)
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $ua['module_code'] }}</span></td>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $ua['comp_code'] }}</span></td>
                                    <td><code class="aui-kbd">{{ $ua['code'] }}</code></td>
                                    <td class="max-w-[220px] truncate" title="{{ $ua['nom'] }}">{{ $ua['nom'] }}</td>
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
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune unité d\'apprentissage.') }}</td>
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
