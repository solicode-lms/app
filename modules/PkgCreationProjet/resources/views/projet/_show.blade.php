{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'projet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'projet',
        'channel' => $channel,
        'titlePrefix' => __('PkgCreationProjet::projet.singular'),
        'urls' => [
            'show' => route('projets.show', ['projet' => ':id']),
            'destroy' => route('projets.destroy', ['projet' => ':id']),
        ],
    ];
@endphp

@section('projet-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgCreationProjet::projet.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.ordre')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.ordre ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.groupe_code || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.titre')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.travail_a_faire')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.travail_a_faire ? item.travail_a_faire : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.critere_de_travail')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.critere_de_travail ? item.critere_de_travail : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.is_auto_insert_chapitres')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_auto_insert_chapitres ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_auto_insert_chapitres ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.is_auto_calcule_note_realisation')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_auto_calcule_note_realisation ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_auto_calcule_note_realisation ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::mobilisationUa.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.mobilisationUas_count ?? 0"></span>
                </div>

                <template x-if="(relations.mobilisationUas_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgCreationProjet::mobilisationUa.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="mobilisationUa in relations.mobilisationUas_preview" :key="mobilisationUa.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="mobilisationUa.id || ('#' + mobilisationUa.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.equipeProjets_count ?? 0"></span>
                </div>

                <template x-if="(relations.equipeProjets_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="equipeProjet in relations.equipeProjets_preview" :key="equipeProjet.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="equipeProjet.nom || ('#' + equipeProjet.id)"></strong>
                                        <template x-for="relLabel in (equipeProjet.apprenants || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.taches_count ?? 0"></span>
                </div>

                <template x-if="(relations.taches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgCreationTache::tache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="tache in relations.taches_preview" :key="tache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="tache.titre || ('#' + tache.id)"></strong>
                                        <template x-for="relLabel in (tache.livrables || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="tache.is_live_coding_task ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="tache.is_live_coding_task ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgWidgets::groupeDashboardConfig.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.projetActifIdGroupeDashboardConfigs_count ?? 0"></span>
                </div>

                <template x-if="(relations.projetActifIdGroupeDashboardConfigs_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgWidgets::groupeDashboardConfig.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="groupeDashboardConfig in relations.projetActifIdGroupeDashboardConfigs_preview" :key="groupeDashboardConfig.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="groupeDashboardConfig.id || ('#' + groupeDashboardConfig.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.livrables_count ?? 0"></span>
                </div>

                <template x-if="(relations.livrables_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgCreationProjet::livrable.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="livrable in relations.livrables_preview" :key="livrable.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="livrable.titre || ('#' + livrable.id)"></strong>
                                        <template x-for="relLabel in (livrable.taches || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="livrable.is_affichable_seulement_par_formateur ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="livrable.is_affichable_seulement_par_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::resource.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.resources_count ?? 0"></span>
                </div>

                <template x-if="(relations.resources_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgCreationProjet::resource.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="resource in relations.resources_preview" :key="resource.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="resource.nom || ('#' + resource.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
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
            unset($this->sections['projet-show']);
        }, $__env, $__env))();
    }
@endphp
