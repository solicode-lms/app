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
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.ordre')) }}</small>
                        <strong x-text="item.ordre ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</small>
                        <span x-text="item.groupe_code || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.titre')) }}</small>
                        <strong x-text="item.titre || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgCreationProjet::projet.travail_a_faire')) }}</small>
                        <div class="richtext-preview" x-html="item.travail_a_faire ? item.travail_a_faire : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgCreationProjet::projet.critere_de_travail')) }}</small>
                        <div class="richtext-preview" x-html="item.critere_de_travail ? item.critere_de_travail : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.is_auto_insert_chapitres')) }}</small>
                        <span class="badge"
                              :class="item.is_auto_insert_chapitres ? 'badge-success' : 'badge-secondary'"
                              x-text="item.is_auto_insert_chapitres ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.is_auto_calcule_note_realisation')) }}</small>
                        <span class="badge"
                              :class="item.is_auto_calcule_note_realisation ? 'badge-success' : 'badge-secondary'"
                              x-text="item.is_auto_calcule_note_realisation ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::mobilisationUa.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.mobilisationUas_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.mobilisationUas_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationProjet::mobilisationUa.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="mobilisationUa in relations.mobilisationUas_preview" :key="mobilisationUa.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="mobilisationUa.id || ('#' + mobilisationUa.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.equipeProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.equipeProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationProjet::equipeProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="equipeProjet in relations.equipeProjets_preview" :key="equipeProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="equipeProjet.nom || ('#' + equipeProjet.id)"></strong>
                                            <template x-for="relLabel in (equipeProjet.apprenants || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.taches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.taches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationTache::tache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="tache in relations.taches_preview" :key="tache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="tache.titre || ('#' + tache.id)"></strong>
                                            <template x-for="relLabel in (tache.livrables || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                        <span class="badge"
                                              :class="tache.is_live_coding_task ? 'badge-success' : 'badge-secondary'"
                                              x-text="tache.is_live_coding_task ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgWidgets::groupeDashboardConfig.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.projetActifIdGroupeDashboardConfigs_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.projetActifIdGroupeDashboardConfigs_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgWidgets::groupeDashboardConfig.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="groupeDashboardConfig in relations.projetActifIdGroupeDashboardConfigs_preview" :key="groupeDashboardConfig.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="groupeDashboardConfig.id || ('#' + groupeDashboardConfig.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.livrables_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.livrables_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationProjet::livrable.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="livrable in relations.livrables_preview" :key="livrable.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="livrable.titre || ('#' + livrable.id)"></strong>
                                            <template x-for="relLabel in (livrable.taches || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                        <span class="badge"
                                              :class="livrable.is_affichable_seulement_par_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="livrable.is_affichable_seulement_par_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::resource.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.resources_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.resources_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationProjet::resource.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="resource in relations.resources_preview" :key="resource.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="resource.nom || ('#' + resource.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.affectationProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.affectationProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationProjets::affectationProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="affectationProjet in relations.affectationProjets_preview" :key="affectationProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="affectationProjet.id || ('#' + affectationProjet.id)"></strong>
                                            <template x-for="relLabel in (affectationProjet.evaluateurs || [])" :key="relLabel">
                                                <span class="badge badge-light border ml-1" x-text="relLabel"></span>
                                            </template>
                                        </div>
                                        <span class="badge"
                                              :class="affectationProjet.is_formateur_evaluateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="affectationProjet.is_formateur_evaluateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="modal-footer px-0 pb-0 pt-3 mt-2 border-top d-flex justify-content-between align-items-center">
            <div>
                <button type="button"
                        class="btn btn-outline-danger"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash mr-1"></i> {{ __('Core::msg.delete') }}
                </button>
            </div>
            <div>
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="button"
                        class="btn btn-info ml-2"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen-square mr-1"></i> {{ __('Core::msg.edit') }}
                </button>
            </div>
        </div>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['projet-show']);
        }, $__env, $__env))();
    }
@endphp
