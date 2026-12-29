@extends('PkgTableauBord::indicateurs.partials._layout_detail', [
    'pageTitle' => __("Délai Moyen de File d'Attente Live Coding (T_file)"),
    'pageSubtitle' => __('Console FIFO Niveau 2 : suivi des passages en cours, file active et soutenances récentes.'),
])

@section('indicateur-content')
<div class="space-y-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            :label="__('Délai moyen en file')"
            :value="$detail['delai_moyen_formate'] ?? '--'"
            icon="fas fa-hourglass-half"
            tone="info"
        />
        <x-ui.stat-card
            :label="__('En attente (FIFO)')"
            :value="$detail['total_en_attente'] ?? 0"
            icon="fas fa-users"
            tone="warning"
        />
        <x-ui.stat-card
            :label="__('En passage Live Coding')"
            :value="$detail['total_en_cours'] ?? 0"
            icon="fas fa-laptop-code"
            tone="brand"
        />
        <x-ui.stat-card
            :label="__('Projection Solo (4x4 : :g)', ['g' => $detail['temps_estime_groupe_formate'] ?? '--'])"
            :value="$detail['temps_estime_solo_formate'] ?? '--'"
            icon="fas fa-clock"
            tone="neutral"
        />
    </div>

    @if(!empty($detail['en_cours']))
        <x-ui.alert tone="info" icon="fas fa-play-circle" :title="__('Passage en cours : :nom', ['nom' => $detail['en_cours']['apprenant_nom']])">
            {{ $detail['en_cours']['tache_titre'] }} — {{ __('Durée : :d', ['d' => $detail['en_cours']['duree_en_cours_formate']]) }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <x-ui.card :title="__('File active FIFO')" icon="fas fa-list-ol" :padded="false">
                <div class="aui-table-wrap rounded-none border-0">
                    <table class="aui-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Apprenant') }}</th>
                                <th>{{ __('Groupe') }}</th>
                                <th>{{ __('Prototype') }}</th>
                                <th>{{ __('Attente') }}</th>
                                @if(empty($isAnonymized))
                                    <th>{{ __('Action') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['file_active'] ?? []) as $item)
                                <tr>
                                    <td><span class="aui-badge aui-badge-neutral aui-tabular">{{ $item['rang'] }}</span></td>
                                    <td>{{ $item['apprenant_nom'] }}</td>
                                    <td><span class="aui-badge aui-badge-neutral">{{ $item['groupe_code'] }}</span></td>
                                    <td>{{ $item['tache_titre'] }}</td>
                                    <td class="aui-tabular font-semibold">{{ $item['temps_attente_formate'] }}</td>
                                    @if(empty($isAnonymized))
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
                                    <td colspan="{{ empty($isAnonymized) ? 6 : 5 }}" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant en attente.') }}</td>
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
                                <th>{{ __('Apprenant') }}</th>
                                <th>{{ __('Délai') }}</th>
                                <th>{{ __('Décision') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($detail['soutenances_recentes'] ?? []) as $s)
                                <tr>
                                    <td>{{ $s['apprenant_nom'] }}</td>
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
