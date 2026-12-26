{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'anneeFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'anneeFormation',
        'channel' => $channel,
        'titlePrefix' => __('PkgFormation::anneeFormation.singular'),
        'urls' => [
            'show' => route('anneeFormations.show', ['anneeFormation' => ':id']),
            'destroy' => route('anneeFormations.destroy', ['anneeFormation' => ':id']),
        ],
    ];
@endphp

@section('anneeFormation-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgFormation::anneeFormation.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::anneeFormation.titre')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::anneeFormation.date_debut')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_debut || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::anneeFormation.date_fin')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_fin || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::anneeFormation.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.affectationProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.affectationProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationProjets::affectationProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="affectationProjet in relations.affectationProjets_preview" :key="affectationProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="affectationProjet.id || ('#' + affectationProjet.id)"></strong>
                                        <template x-for="relLabel in (affectationProjet.evaluateurs || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="affectationProjet.is_formateur_evaluateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="affectationProjet.is_formateur_evaluateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.bordereauxOfficiels_count ?? 0"></span>
                </div>

                <template x-if="(relations.bordereauxOfficiels_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="bordereauxOfficiel in relations.bordereauxOfficiels_preview" :key="bordereauxOfficiel.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="bordereauxOfficiel.id || ('#' + bordereauxOfficiel.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::groupe.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.groupes_count ?? 0"></span>
                </div>

                <template x-if="(relations.groupes_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprenants::groupe.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="groupe in relations.groupes_preview" :key="groupe.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="groupe.code || ('#' + groupe.id)"></strong>
                                        <template x-for="relLabel in (groupe.apprenants || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.emploiTemps_count ?? 0"></span>
                </div>

                <template x-if="(relations.emploiTemps_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgAbsences::emploiTemp.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="emploiTemp in relations.emploiTemps_preview" :key="emploiTemp.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="emploiTemp.titre || ('#' + emploiTemp.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="emploiTemp.est_actif ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="emploiTemp.est_actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::sessionFormation.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.sessionFormations_count ?? 0"></span>
                </div>

                <template x-if="(relations.sessionFormations_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgSessions::sessionFormation.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="sessionFormation in relations.sessionFormations_preview" :key="sessionFormation.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="sessionFormation.code || ('#' + sessionFormation.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <button type="button"
                        class="aui-btn aui-btn-danger-soft"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash-alt"></i>
                    <span>{{ __('Core::msg.delete') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen"></i>
                    <span>{{ __('Core::msg.edit') }}</span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['anneeFormation-show']);
        }, $__env, $__env))();
    }
@endphp
