@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __("Temps d'amorçage et mise au travail"),
    'pageSubtitle' => __("Délai entre le lancement officiel de la session et la première soumission de tâche."),
])

@section('indicateur-content')
@php
    $dansSla = $detail['dans_sla'] ?? null;
    $targetLabel = $detail['seuil_optimal_formate'] ?? '--';
    $targetDefinition = __('Délai cible recommandé : maximum :cible entre le lancement officiel de la session et la 1re tâche soumise par un apprenant présent.', ['cible' => $targetLabel]);
    $presenceSource = $detail['presence_source'] ?? 'fallback_horaire';
    $presenceHint = match ($presenceSource) {
        'pkg_absences' => __('Présences vérifiées sur la feuille de présence'),
        'mixte' => __('Feuille de présence et activité horaire'),
        default => __('Estimation horaire (aucune séance enregistrée)'),
    };
    $tranches = $detail['tranches'] ?? [];
    $totalApprenants = max(0, (int) ($detail['total_apprenants'] ?? 0));
    $trancheItems = [
        ['label' => __('Démarrage éclair (< 1h)'), 'count' => (int) ($tranches['eclair'] ?? 0), 'tone' => 'success', 'accent' => 'var(--aui-status-success)'],
        ['label' => __('Dans les temps (<= :cible)', ['cible' => $targetLabel]), 'count' => (int) ($tranches['optimal'] ?? 0), 'tone' => 'info', 'accent' => 'var(--aui-status-info)'],
        ['label' => __('Démarrage tardif (> :cible)', ['cible' => $targetLabel]), 'count' => (int) ($tranches['tardif'] ?? 0), 'tone' => 'amber', 'accent' => 'var(--aui-status-amber)'],
        ['label' => __('Absent au lancement'), 'count' => (int) ($tranches['absence'] ?? 0), 'tone' => 'warning', 'accent' => 'var(--aui-status-warning)'],
        ['label' => __('Présent, non amorcé'), 'count' => (int) ($tranches['critique'] ?? 0), 'tone' => 'danger', 'accent' => 'var(--aui-status-danger)'],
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
            :label="__('Délai moyen (présents)')"
            :value="$detail['delai_moyen_formate'] ?? '--'"
            :hint="$presenceHint"
            icon="fas fa-stopwatch"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('Délai médian')"
            :value="$detail['delai_median_formate'] ?? '--'"
            :hint="__('50 % des apprenants présents sous ce délai')"
            icon="fas fa-balance-scale"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Amorcés en séance')"
            :value="($detail['taux_presence'] ?? 0) . '%'"
            :hint="__(':n / :t amorcés en séance', ['n' => $detail['nb_amorces'] ?? 0, 't' => $detail['total_apprenants'] ?? 0])"
            icon="fas fa-users"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Objectif de délai')"
            :value="$targetLabel"
            :trend="$dansSla === null ? null : ($dansSla ? __('Dans les temps') : __('Hors délai'))"
            :hint="__('Délai cible au lancement : max :cible', ['cible' => $targetLabel])"
            icon="fas fa-bullseye"
            :tone="$dansSla === false ? 'warning' : ($dansSla === true ? 'success' : 'neutral')"
            :title="$targetDefinition"
        />
    </div>

    <x-ui.card :title="__('Répartition par tranches d\'amorçage')" :subtitle="$presenceHint" icon="fas fa-chart-bar">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-5">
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
            <div class="aui-table-wrap border-0 rounded-none">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('Amorcés') }}</th>
                            <th>{{ __('Délai moyen') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['benchmark_sessions'] ?? []) as $row)
                            <tr>
                                <td><span class="aui-badge aui-badge-neutral">{{ $row['groupe_code'] }}</span></td>
                                <td>{{ $row['projet_titre'] }}</td>
                                <td class="aui-tabular">{{ $row['nb_amorces'] }} / {{ $row['total_apprenants'] }} ({{ $row['taux_presence'] }}%)</td>
                                <td>
                                    @if(($row['dans_sla'] ?? null) === true)
                                        <span class="aui-badge aui-badge-success aui-tabular" title="{{ $targetDefinition }}">{{ $row['delai_moyen_formate'] }}</span>
                                    @elseif(($row['dans_sla'] ?? null) === false)
                                        <span class="aui-badge aui-badge-warning aui-tabular" title="{{ $targetDefinition }}">{{ $row['delai_moyen_formate'] }}</span>
                                    @else
                                        <span class="aui-badge aui-badge-neutral aui-tabular">{{ $row['delai_moyen_formate'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Aucune session sur ce périmètre.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card
            :title="!empty($isAnonymized) ? __('Échantillon anonymisé des réalisations') : __('Détail des apprenants')"
            :subtitle="!empty($isAnonymized) ? __('Identifiants séquentiels anonymes (#1..#N) — aucune donnée nominative exposée') : null"
            icon="fas fa-list"
            :padded="false">
            <div class="aui-table-wrap border-0 rounded-none overflow-y-auto" style="max-height: 360px;">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Délai') }}</th>
                            <th>{{ __('Statut') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td class="font-medium">{{ $appr['nom_complet'] }}</td>
                                <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                                <td class="aui-tabular font-semibold">{{ $appr['delai_formate'] }}</td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $appr['statut_tone'] ?? 'info' }}">
                                        {{ $appr['statut_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Aucun apprenant.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
