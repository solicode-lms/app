@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __("Autonomie et remédiations"),
    'pageSubtitle' => __('Part des apprenants autonomes sans remédiation et suivi de clôture des accompagnements.'),
])

@section('indicateur-content')
@php
    $resRate = $detail['taux_resolution'] ?? null;
    $seuilExc = (float) ($detail['seuil_excellence'] ?? 85.0);
    $resBadge = $resRate === null
        ? ['label' => __('Aucune remédiation'), 'tone' => 'success']
        : ((float) $resRate >= $seuilExc
            ? ['label' => __('Excellence'), 'tone' => 'success']
            : ((float) $resRate >= 65.0 ? ['label' => __('Vigilance'), 'tone' => 'warning'] : ['label' => __('Critique'), 'tone' => 'danger']));
    $defText = __('Objectif de clôture des remédiations engagées : >= :exc %.', ['exc' => $seuilExc]);
@endphp

<div class="space-y-4">
    @if(!empty($isAnonymized))
        <x-ui.alert tone="info" icon="fas fa-user-shield" :title="__('Pourquoi le nom des apprenants ne figure pas')">
            {{ __("En mode Chercheur Anonymisé, chaque apprenant est représenté par un identifiant stable (#1..#N) afin de mesurer l'efficacité des remédiations sans exposer les personnes.") }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Autonomie sans remédiation')"
            :value="$detail['taux_autonomie_formate'] ?? '--'"
            :hint="__(':a / :t autonomes', ['a' => $detail['total_autonomes'] ?? 0, 't' => $detail['total_apprenants'] ?? 0])"
            icon="fas fa-user-check"
            tone="success"
        />
        <x-ui.stat-card
            :label="__('Clôture des remédiations')"
            :value="$detail['taux_resolution_formate'] ?? '--'"
            :trend="$resBadge['label']"
            :hint="__('Cible : >= :exc %', ['exc' => $seuilExc])"
            icon="fas fa-bolt"
            :tone="$resBadge['tone']"
            :title="$defText"
        />
        <x-ui.stat-card
            :label="__('Tâches en remédiation active')"
            :value="$detail['total_bloques'] ?? 0"
            :hint="__('Tâches nécessitant un appui')"
            icon="fas fa-exclamation-circle"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Accompagnements clôturés')"
            :value="($detail['total_resolus'] ?? 0) . ' / ' . ($detail['total_remedies'] ?? 0)"
            :hint="__('Apprenants accompagnés')"
            icon="fas fa-check-double"
            tone="brand"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <x-ui.card :title="__('Benchmark par session')" :subtitle="__('Cohorte (Groupe) et Session (Projet)')" icon="fas fa-chart-pie" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>{{ __('Groupe') }}</th>
                                <th>{{ __('Projet') }}</th>
                                <th>{{ __('Accompagnés') }}</th>
                                <th>{{ __('Autonomie') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['benchmark'] ?? []) as $row)
                                @php
                                    $tx = (float) ($row['taux_autonomie'] ?? 0);
                                    $rowTone = $tx >= 80 ? 'success' : ($tx >= 60 ? 'warning' : 'danger');
                                @endphp
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $row['groupe_code'] }}</span></td>
                                    <td class="max-w-[160px] truncate" title="{{ $row['projet_titre'] }}">{{ $row['projet_titre'] }}</td>
                                    <td class="aui-tabular">{{ $row['total_remedies'] }} / {{ $row['total_apprenants'] }}</td>
                                    <td><span class="aui-badge aui-badge-{{ $rowTone }} aui-tabular">{{ $row['taux_autonomie_formate'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune session.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <div class="lg:col-span-7">
            <x-ui.card :title="__('Journal des remédiations')" icon="fas fa-notes-medical" :padded="false">
                <div class="aui-table-wrap overflow-y-auto rounded-none border-0" style="max-height: 360px;">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                                <th>{{ __('Tâche') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Constat') }}</th>
                                <th>{{ __('État') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['remediations_list'] ?? []) as $rem)
                                <tr>
                                    <td class="font-medium">{{ $rem['apprenant_nom'] }}</td>
                                    <td class="max-w-[160px] truncate" title="{{ $rem['tache_titre'] }}">{{ $rem['tache_titre'] }}</td>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $rem['type_remediation'] }}</span></td>
                                    <td class="max-w-[200px] truncate text-xs" title="{{ $rem['diagnostic'] ?? '--' }}">{{ $rem['diagnostic'] ?? '--' }}</td>
                                    <td>
                                        @if(!empty($rem['est_traite']) || !empty($rem['est_resolu']))
                                            <span class="aui-badge aui-badge-success">{{ __('Clôturée') }}</span>
                                            @if(!empty($rem['traite_le_label']))
                                                <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);">{{ $rem['traite_le_label'] }}</div>
                                            @endif
                                        @else
                                            <span class="aui-badge aui-badge-warning">{{ __('À accompagner') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune remédiation enregistrée.') }}</td>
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
