@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __('Validation du Prototype au 1er essai'),
    'pageSubtitle' => __('Part des apprenants validant le Prototype dès le 1er essai, avec suivi des rattrapages et des notes en attente.'),
])

@section('indicateur-content')
@php
    $counts = $detail['counts'] ?? [];
    $taux = $detail['taux_gating'] ?? null;
    $tauxFinal = $detail['taux_succes_final_formate'] ?? '--';
    $couverture = (float) ($detail['taux_couverture_evaluation'] ?? 0);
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
    $enRattrapageCount = (int) ($counts['en_rattrapage'] ?? 0);
    $nonValidesCount = (int) ($counts['non_valides'] ?? 0);
    $notesEnAttenteCount = (int) ($counts['notes_en_attente'] ?? 0);
    $suivisOuverts = (int) ($counts['suivis_a_accompagner'] ?? 0);
    $suivisClos = (int) ($counts['suivis_accompagnes'] ?? 0);

    $trancheItems = [
        ['key' => 'valide_1er', 'label' => __('Validé (1er essai)'), 'count' => (int) ($counts['valides_1er'] ?? 0), 'tone' => 'success', 'accent' => 'var(--aui-status-success)'],
        ['key' => 'valide_rattrapage', 'label' => __('Validé (après rattrapage)'), 'count' => (int) ($counts['valides_rattrapage'] ?? 0), 'tone' => 'info', 'accent' => 'var(--aui-status-info)'],
        ['key' => 'en_rattrapage', 'label' => __('En rattrapage'), 'count' => $enRattrapageCount, 'tone' => 'warning', 'accent' => 'var(--aui-status-warning)'],
        ['key' => 'non_valide', 'label' => __('Non validé'), 'count' => $nonValidesCount, 'tone' => 'danger', 'accent' => 'var(--aui-status-danger)'],
        ['key' => 'non_evalue', 'label' => __('Non évalué'), 'count' => (int) ($counts['non_evalues'] ?? 0), 'tone' => 'neutral', 'accent' => 'var(--aui-text-muted)'],
    ];
@endphp

<div class="space-y-4" x-data="{ activeFilter: 'all' }">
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
            :hint="__('Sur :n évalué(s) (:couv % du périmètre)', ['n' => $counts['total_evalues'] ?? 0, 'couv' => $couverture])"
            icon="fas fa-shield-alt"
            :tone="$globalBadge['tone']"
            :title="$seuilDefinition"
        />
        <x-ui.stat-card
            :label="__('Réussite finale (avec rattrapage)')"
            :value="$tauxFinal"
            :hint="__(':v1 au 1er essai · :vr après rattrapage · :na note(s) en attente', ['v1' => $counts['valides_1er'] ?? 0, 'vr' => $counts['valides_rattrapage'] ?? 0, 'na' => $notesEnAttenteCount])"
            icon="fas fa-check-double"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('En rattrapage / Non validés')"
            :value="$enRattrapageCount + $nonValidesCount"
            :hint="__(':r en rattrapage · :nv non validé(s) · :ne non évalué(s)', ['r' => $enRattrapageCount, 'nv' => $nonValidesCount, 'ne' => $counts['non_evalues'] ?? 0])"
            icon="fas fa-redo-alt"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Suivi Besoin d’aide')"
            :value="$suivisOuverts"
            :hint="__(':clos accompagné(s) · Seuils : >= :exc % / :vig %', ['clos' => $suivisClos, 'exc' => $seuilExc, 'vig' => $seuilVig])"
            icon="fas fa-hands-helping"
            :tone="$suivisOuverts > 0 ? 'danger' : 'neutral'"
            :title="$seuilDefinition"
        />
    </div>

    <x-ui.card :title="__('Répartition des apprenants')" :subtitle="__(':n apprenant(s) actifs — cliquez sur une tranche pour filtrer la liste', ['n' => $totalApprenants])" icon="fas fa-chart-bar">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($notesEnAttenteCount > 0)
                    <button type="button"
                            class="aui-btn aui-btn-xs"
                            :class="activeFilter === 'note_en_attente' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                            @click="activeFilter = (activeFilter === 'note_en_attente' ? 'all' : 'note_en_attente')">
                        {{ __('Notes en attente') }} ({{ $notesEnAttenteCount }})
                    </button>
                @endif
                <button type="button"
                        class="aui-btn aui-btn-xs aui-btn-ghost"
                        x-show="activeFilter !== 'all'"
                        x-cloak
                        @click="activeFilter = 'all'">
                    {{ __('Tout afficher') }}
                </button>
            </div>
        </x-slot:actions>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach($trancheItems as $tranche)
                @php
                    $pct = $totalApprenants > 0 ? (int) round(($tranche['count'] / $totalApprenants) * 100) : 0;
                @endphp
                <button type="button"
                        class="rounded-lg border p-3 text-left transition-all"
                        :style="activeFilter === '{{ $tranche['key'] }}'
                            ? { borderColor: 'var(--aui-brand)', backgroundColor: 'var(--aui-brand-soft)' }
                            : { borderColor: 'var(--aui-border)', backgroundColor: 'var(--aui-surface-subtle)' }"
                        @click="activeFilter = (activeFilter === '{{ $tranche['key'] }}' ? 'all' : '{{ $tranche['key'] }}')">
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
                </button>
            @endforeach
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-ui.card :title="__('Benchmark par session')" :subtitle="__('Trié par taux 1er essai croissant (sessions à surveiller en priorité)')" icon="fas fa-layer-group" :padded="false">
            <div class="aui-table-wrap rounded-none border-0">
                <table class="aui-table">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Projet') }}</th>
                            <th>{{ __('Évalués') }}</th>
                            <th>{{ __('1er essai') }}</th>
                            <th>{{ __('Rattrapage / Non val.') }}</th>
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
                                <td class="aui-tabular">{{ $row['alertes_rattrapage'] ?? 0 }}</td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $rowBadge['tone'] }} aui-tabular" title="{{ $seuilDefinition }}">
                                        {{ $row['taux_gating_formate'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune session évaluée.') }}</td>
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
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Suivi d’aide') }}</th>
                            <th>{{ __('Accès suite') }}</th>
                            <th>{{ __('Date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($detail['apprenants'] ?? []) as $appr)
                            <tr x-show="activeFilter === 'all' || activeFilter === '{{ $appr['bucket'] ?? 'non_evalue' }}' || (activeFilter === 'note_en_attente' && {{ !empty($appr['note_en_attente']) ? 'true' : 'false' }})">
                                <td class="font-medium">{{ $appr['nom_complet'] }}</td>
                                <td><span class="aui-badge aui-badge-neutral">{{ $appr['groupe_code'] }}</span></td>
                                <td class="max-w-[160px] truncate" title="{{ $appr['prototype_titre'] }}">{{ $appr['prototype_titre'] }}</td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span class="aui-badge aui-badge-{{ $appr['statut_tone'] ?? 'neutral' }}">
                                            {{ $appr['statut_label'] }}
                                        </span>
                                        @if(!empty($appr['note_en_attente']))
                                            <span class="aui-badge aui-badge-neutral text-[10px]">{{ __('Note en attente') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $appr['suivi_tone'] ?? 'neutral' }}">
                                        {{ $appr['suivi_label'] ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="aui-badge aui-badge-{{ $appr['acces_tone'] ?? 'neutral' }}">
                                        {{ $appr['acces_projet'] }}
                                    </span>
                                </td>
                                <td class="aui-tabular text-xs" style="color: var(--aui-text-muted);">{{ $appr['date_validation'] ?? '--' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
@endsection
