@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __('Fréquence des révisions'),
    'pageSubtitle' => __('Nombre moyen de retours en correction par tâche et part des réussites dès le premier essai.'),
])

@section('indicateur-content')
@php
    $freq = $detail['frequence_globale'] ?? null;
    $opt = (float) ($detail['seuil_optimal'] ?? 0.5);
    $al = (float) ($detail['seuil_alerte'] ?? 1.0);
    $seuilDefinition = __('Seuils recommandés par tâche : Optimal (<= :opt), Vigilance (:opt - :al), Élevée (> :al).', [
        'opt' => $opt,
        'al' => $al,
    ]);
    $freqBadge = $freq === null
        ? ['label' => null, 'tone' => 'neutral']
        : ((float) $freq <= $opt
            ? ['label' => __('Optimal'), 'tone' => 'success']
            : ((float) $freq <= $al ? ['label' => __('Vigilance'), 'tone' => 'warning'] : ['label' => __('Élevée'), 'tone' => 'danger']));
    $tranches = $detail['tranches'] ?? [];
    $totalTaches = max(0, (int) ($detail['total_taches'] ?? 0));
    $trancheItems = [
        ['label' => __('1er essai (0 révision)'), 'count' => (int) ($tranches['premier_jet'] ?? 0), 'tone' => 'success', 'accent' => 'var(--aui-status-success)'],
        ['label' => __('1 reprise'), 'count' => (int) ($tranches['une_reprise'] ?? 0), 'tone' => 'info', 'accent' => 'var(--aui-status-info)'],
        ['label' => __('2 à 3 reprises'), 'count' => (int) ($tranches['deux_trois'] ?? 0), 'tone' => 'warning', 'accent' => 'var(--aui-status-warning)'],
        ['label' => __('4 reprises et plus'), 'count' => (int) ($tranches['quatre_plus'] ?? 0), 'tone' => 'danger', 'accent' => 'var(--aui-status-danger)'],
    ];
@endphp

<div class="space-y-4">
    @if(!empty($isAnonymized))
        <x-ui.alert tone="info" icon="fas fa-user-shield" :title="__('Pourquoi le nom des apprenants ne figure pas')">
            {{ __("Pour le rôle Chercheur, l'identité des apprenants est volontairement masquée afin d'analyser l'efficacité pédagogique des cohortes en toute neutralité.") }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Fréquence moyenne')"
            :value="$detail['frequence_globale_formatee'] ?? '--'"
            :trend="$freqBadge['label']"
            :hint="__('Cible optimale : <= :opt / tâche', ['opt' => $opt])"
            icon="fas fa-redo-alt"
            :tone="$freqBadge['tone']"
            :title="$seuilDefinition"
        />
        <x-ui.stat-card
            :label="__('Réussite au 1er essai')"
            :value="$detail['taux_premier_jet_formate'] ?? '--'"
            :hint="__('Tâches validées sans retour')"
            icon="fas fa-check-double"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Total révisions')"
            :value="$detail['total_revisions'] ?? 0"
            :hint="__('Retours enregistrés sur le périmètre')"
            icon="fas fa-exchange-alt"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Tâches analysées')"
            :value="$detail['total_taches'] ?? 0"
            :hint="__('Base de calcul directe')"
            icon="fas fa-tasks"
            tone="neutral"
        />
    </div>

    <x-ui.card :title="__('Répartition par nombre de révisions')" :subtitle="__(':n tâche(s) au total', ['n' => $totalTaches])" icon="fas fa-chart-bar">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4">
            @foreach($trancheItems as $tranche)
                @php $pct = $totalTaches > 0 ? (int) round(($tranche['count'] / $totalTaches) * 100) : 0; @endphp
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
        <x-ui.card :title="__('Tâches générant le plus de révisions')" icon="fas fa-fire" :padded="false">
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
                                <td class="max-w-[240px] truncate" title="{{ $t['titre'] }}">{{ $t['titre'] }}</td>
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

        <x-ui.card
            :title="!empty($isAnonymized) ? __('Synthèse anonymisée par apprenant') : __('Synthèse par apprenant')"
            :subtitle="!empty($isAnonymized) ? __('Identifiants séquentiels (#1..#N) — aucune donnée nominative exposée') : null"
            icon="fas fa-users"
            :padded="false">
            <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 340px;">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Tâches') }}</th>
                            <th>{{ __('Révisions') }}</th>
                            <th>{{ __('1er essai') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr>
                                <td class="font-medium">{{ $appr['nom_complet'] }}</td>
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
