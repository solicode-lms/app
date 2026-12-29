@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'hideCodeBadge' => true,
    'pageTitle' => __("Attente avant passage Live Coding"),
    'pageSubtitle' => __('Suivi des passages en cours, file d\'attente active par ordre d\'arrivée et soutenances récentes.'),
])

@section('indicateur-content')
@php
    $delaiMin = $detail['delai_moyen_minutes'] ?? null;
    $fluide = (int) ($detail['seuil_fluide_minutes'] ?? 30);
    $vigilance = (int) ($detail['seuil_vigilance_minutes'] ?? 60);
    $seuilDefinition = __('Seuils d\'attente : Fluide (<= :fl min), Vigilance (:fl - :vg min), Saturée (> :vg min).', [
        'fl' => $fluide,
        'vg' => $vigilance,
    ]);
    $fileBadge = $delaiMin === null
        ? ['label' => null, 'tone' => 'neutral']
        : ((int) $delaiMin <= $fluide
            ? ['label' => __('Fluide'), 'tone' => 'success']
            : ((int) $delaiMin <= $vigilance ? ['label' => __('Vigilance'), 'tone' => 'warning'] : ['label' => __('Saturée'), 'tone' => 'danger']));
    $enCoursItems = $detail['en_cours_list'] ?? (!empty($detail['en_cours']) ? [$detail['en_cours']] : []);
@endphp

<div class="space-y-4">
    @if(!empty($isAnonymized))
        <x-ui.alert tone="info" icon="fas fa-user-shield" :title="__('Pourquoi le nom des apprenants ne figure pas')">
            {{ __("En mode Chercheur Anonymisé, les apprenants sont désignés par un numéro d'ordre anonyme afin d'observer la fluidité de la file sans donnée nominative.") }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Délai moyen en file')"
            :value="$detail['delai_moyen_formate'] ?? '--'"
            :trend="$fileBadge['label']"
            :hint="__('Cible fluide : <= :fl min', ['fl' => $fluide])"
            icon="fas fa-hourglass-half"
            :tone="$fileBadge['tone']"
            :title="$seuilDefinition"
        />
        <x-ui.stat-card
            :label="__('En attente de passage')"
            :value="$detail['total_en_attente'] ?? 0"
            :hint="__('Ordre d\'arrivée (premier arrivé, premier servi)')"
            icon="fas fa-users"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('Passages en cours')"
            :value="$detail['total_en_cours'] ?? 0"
            :hint="__('Soutenances Live Coding actives')"
            icon="fas fa-laptop-code"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Estimation individuelle')"
            :value="$detail['temps_estime_solo_formate'] ?? '--'"
            :hint="__('Ou :g en groupe de 4', ['g' => $detail['temps_estime_groupe_formate'] ?? '--'])"
            icon="fas fa-clock"
            tone="neutral"
        />
    </div>

    @if(!empty($enCoursItems))
        <x-ui.alert tone="info" icon="fas fa-play-circle" :title="__(':n passage(s) Live Coding en cours', ['n' => count($enCoursItems)])">
            <ul class="mt-1 space-y-0.5 text-xs">
                @foreach($enCoursItems as $enc)
                    <li>
                        <strong>{{ $enc['apprenant_nom'] }}</strong>
                        @if(!empty($enc['groupe_code'])) ({{ $enc['groupe_code'] }}) @endif
                        — {{ $enc['tache_titre'] }} · {{ __('Durée : :d', ['d' => $enc['duree_en_cours_formate']]) }}
                    </li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <x-ui.card :title="__('File d\'attente active')" icon="fas fa-list-ol" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                                <th>{{ __('Groupe') }}</th>
                                <th>{{ __('Prototype') }}</th>
                                <th>{{ __('Attente') }}</th>
                                @if(!empty($canPerformActions) && empty($isAnonymized))
                                    <th>{{ __('Action') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['file_active'] ?? []) as $item)
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral aui-tabular">{{ $item['rang'] }}</span></td>
                                    <td class="font-medium">{{ $item['apprenant_nom'] }}</td>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $item['groupe_code'] }}</span></td>
                                    <td class="max-w-[180px] truncate" title="{{ $item['tache_titre'] }}">{{ $item['tache_titre'] }}</td>
                                    <td class="aui-tabular font-semibold">{{ $item['temps_attente_formate'] }}</td>
                                    @if(!empty($canPerformActions) && empty($isAnonymized) && !empty($item['id']))
                                        <td>
                                            <form method="POST" action="{{ route('admin.PkgTableauBord.indicateurs.file-attente.appeler', ['id' => $item['id']]) }}">
                                                @csrf
                                                <button type="submit" class="aui-btn aui-btn-primary aui-btn-xs">
                                                    <i class="fas fa-play"></i><span>{{ __('Appeler') }}</span>
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ (!empty($canPerformActions) && empty($isAnonymized)) ? 6 : 5 }}" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant en attente.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <div class="lg:col-span-5">
            <x-ui.card :title="__('Soutenances récentes')" icon="fas fa-history" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>{{ !empty($isAnonymized) ? __('Identifiant') : __('Apprenant') }}</th>
                                <th>{{ __('Délai') }}</th>
                                <th>{{ __('Décision') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['soutenances_recentes'] ?? []) as $s)
                                <tr>
                                    <td class="font-medium">{{ $s['apprenant_nom'] }}</td>
                                    <td class="aui-tabular">{{ $s['delai_formate'] }}</td>
                                    <td><span class="aui-badge aui-badge-info">{{ $s['decision'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune soutenance mesurée.') }}</td>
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
