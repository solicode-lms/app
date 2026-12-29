@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __('Validation du Prototype au 1er essai'),
    'pageSubtitle' => __('Part des apprenants validant le Prototype dès la 1re soutenance, sans passer par une remédiation.'),
])

@section('indicateur-content')
@php
    $counts = $detail['counts'] ?? [];
    $taux = $detail['taux_gating'] ?? null;
    $seuilExc = (float) ($detail['seuil_excellence'] ?? 80);
    $seuilVig = (float) ($detail['seuil_vigilance'] ?? 65);
    $seuilDefinition = __('Seuils cibles de réussite au 1er essai : Excellence (>= :exc %), Vigilance (:vig % - :exc %), Alerte (< :vig %).', [
        'exc' => $seuilExc,
        'vig' => $seuilVig,
    ]);
    $statusBadge = static function (?float $rate) use ($seuilExc, $seuilVig): array {
        if ($rate === null) {
            return ['label' => null, 'tone' => 'neutral'];
        }
        if ($rate >= $seuilExc) {
            return ['label' => __('Excellence'), 'tone' => 'success'];
        }
        if ($rate >= $seuilVig) {
            return ['label' => __('Vigilance'), 'tone' => 'warning'];
        }

        return ['label' => __('Alerte'), 'tone' => 'danger'];
    };
    $globalBadge = $statusBadge($taux !== null ? (float) $taux : null);
    $totalApprenants = max(0, (int) ($counts['total_apprenants'] ?? 0));
    $trancheItems = [
        ['label' => __('Validé (1er essai)'), 'count' => (int) ($counts['valides_1er'] ?? 0), 'tone' => 'success', 'accent' => 'var(--aui-status-success)'],
        ['label' => __('Validé (après remédiation)'), 'count' => (int) ($counts['valides_remediation'] ?? 0), 'tone' => 'info', 'accent' => 'var(--aui-status-info)'],
        ['label' => __('En remédiation'), 'count' => (int) ($counts['en_remediation'] ?? 0), 'tone' => 'warning', 'accent' => 'var(--aui-status-warning)'],
        ['label' => __('Non évalué'), 'count' => (int) ($counts['non_evalues'] ?? 0), 'tone' => 'neutral', 'accent' => 'var(--aui-text-muted)'],
    ];
@endphp

<div class="space-y-4">
    @if(!empty($isAnonymized))
        <x-ui.alert tone="info" icon="fas fa-user-shield" :title="__('Pourquoi le nom des apprenants ne figure pas')">
            {{ __("Pour le rôle Chercheur, les noms, prénoms et matricules des apprenants sont volontairement masqués. Cette anonymisation protège la vie privée et garantit une démarche Recherche-Action neutre : évaluer la méthode pédagogique sur les cohortes et sessions sans classer ni juger les individus.") }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Réussite au 1er essai')"
            :value="$detail['taux_gating_formate'] ?? '--'"
            :trend="$globalBadge['label']"
            :hint="__('Sur :n apprenant(s) évalué(s)', ['n' => $counts['total_evalues'] ?? 0])"
            icon="fas fa-shield-alt"
            :tone="$globalBadge['tone']"
            :title="$seuilDefinition"
        />
        <x-ui.stat-card
            :label="__('Validés au 1er essai')"
            :value="($counts['valides_1er'] ?? 0) . ' / ' . ($counts['total_evalues'] ?? 0)"
            :hint="__(':n validé(s) après remédiation', ['n' => $counts['valides_remediation'] ?? 0])"
            icon="fas fa-check-circle"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('En remédiation')"
            :value="$counts['en_remediation'] ?? 0"
            :hint="__(':n non encore évalué(s)', ['n' => $counts['non_evalues'] ?? 0])"
            icon="fas fa-tools"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Seuils cibles')"
            :value="'>= ' . $seuilExc . '%'"
            :hint="__('Vigilance dès :vig % · Alerte < :vig %', ['vig' => $seuilVig])"
            icon="fas fa-award"
            tone="neutral"
            :title="$seuilDefinition"
        />
    </div>

    <x-ui.card :title="__('Répartition des apprenants')" :subtitle="__(':n apprenant(s) au total sur le périmètre', ['n' => $totalApprenants])" icon="fas fa-chart-bar">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4">
            @foreach($trancheItems as $tranche)
                @php
                    $pct = $totalApprenants > 0 ? (int) round(($tranche['count'] / $totalApprenants) * 100) : 0;
                @endphp
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-medium" style="color: var(--aui-text);">{{ $tranche['label'] }}</span>
                        <span class="aui-badge aui-badge-{{ $tranche['tone'] }} aui-tabular">{{ $tranche['count'] }}</span>
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <div class="aui-progress flex-1">
                            <div class="aui-progress-bar" style="width: {{ $pct }}%; background-color: {{ $tranche['accent'] }};"></div>
                        </div>
                        <span class="aui-tabular text-[11px] font-semibold" style="color: var(--aui-text-muted);">{{ $pct }}%</span>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-ui.card :title="__('Benchmark par session')" :subtitle="__('Comparaison par Cohorte (Groupe) et Session (Projet)')" icon="fas fa-layer-group" :padded="false">
            <div class="aui-table-wrap rounded-none border-0">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('Évalués') }}</th>
                            <th>{{ __('1er essai') }}</th>
                            <th>{{ __('Taux') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['benchmark_sessions'] ?? []) as $row)
                            @php
                                $rowBadge = $statusBadge(isset($row['taux_gating']) && $row['taux_gating'] !== null ? (float) $row['taux_gating'] : null);
                            @endphp
                            <tr>
                                <td><span class="aui-badge aui-badge-neutral">{{ $row['groupe_code'] }}</span></td>
                                <td>{{ $row['projet_titre'] }}</td>
                                <td class="aui-tabular">{{ $row['total_evalues'] }} / {{ $row['total_apprenants'] }}</td>
                                <td class="aui-tabular">{{ $row['valides_1er'] }}</td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $rowBadge['tone'] }} aui-tabular" title="{{ $seuilDefinition }}">
                                        {{ $row['taux_gating_formate'] }}
                                    </span>
                                </td>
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

        <x-ui.card
            :title="!empty($isAnonymized) ? __('Échantillon anonymisé des évaluations') : __('Détail des évaluations Prototype')"
            :subtitle="!empty($isAnonymized) ? __('Identifiants séquentiels anonymes (#1..#N) — aucune donnée nominative exposée') : null"
            icon="fas fa-users"
            :padded="false">
            <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 360px;">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Prototype') }}</th>
                            <th>{{ __('Tentatives') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Accès suite') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td class="font-medium">{{ $appr['nom_complet'] }}</td>
                                <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                                <td class="max-w-[180px] truncate" title="{{ $appr['prototype_titre'] }}">{{ $appr['prototype_titre'] }}</td>
                                <td class="aui-tabular">{{ $appr['tentatives'] }}</td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $appr['statut_tone'] ?? 'neutral' }}">
                                        {{ $appr['statut_label'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $appr['acces_tone'] ?? 'neutral' }}">
                                        {{ $appr['acces_projet'] }}
                                    </span>
                                </td>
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
</div>
@endsection
