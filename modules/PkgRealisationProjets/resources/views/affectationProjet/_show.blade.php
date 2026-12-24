{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'affectationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'affectationProjet',
        'channel' => $channel,
        'titlePrefix' => __('PkgRealisationProjets::affectationProjet.singular'),
        'urls' => [
            'show' => route('affectationProjets.show', ['affectationProjet' => ':id']),
            'destroy' => route('affectationProjets.destroy', ['affectationProjet' => ':id']),
        ],
    ];
@endphp

@section('affectationProjet-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</small>
                        <span x-text="item.projet_titre || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</small>
                        <span x-text="item.groupe_code || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::sousGroupe.singular')) }}</small>
                        <span x-text="item.sousGroupe_nom || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.cache_date_lancement')) }}</small>
                        <span x-text="item.cache_date_lancement || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</small>
                        <span x-text="item.anneeFormation_titre || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_debut')) }}</small>
                        <span x-text="item.date_debut || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_fin_live_coding_collectif')) }}</small>
                        <span x-text="item.date_fin_live_coding_collectif || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.date_fin')) }}</small>
                        <span x-text="item.date_fin || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.seuil_blocage_minutes')) }}</small>
                        <strong x-text="item.seuil_blocage_minutes ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.seuil_live_coding')) }}</small>
                        <strong x-text="item.seuil_live_coding ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.echelle_note_cible')) }}</small>
                        <strong x-text="item.echelle_note_cible ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgEvaluateurs::evaluateur.plural')) }}</small>
                        <template x-if="(item.evaluateurs_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.evaluateurs_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.nom"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::realisationProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.realisationProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.realisationProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationProjets::realisationProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="realisationProjet in relations.realisationProjets_preview" :key="realisationProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="realisationProjet.id || ('#' + realisationProjet.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="realisationProjet.cache_est_valide_prototype_premier_essai ? 'badge-success' : 'badge-secondary'"
                                              x-text="realisationProjet.cache_est_valide_prototype_premier_essai ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgQcm::affectationQcmProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.affectationQcmProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.affectationQcmProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgQcm::affectationQcmProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="affectationQcmProjet in relations.affectationQcmProjets_preview" :key="affectationQcmProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="affectationQcmProjet.id || ('#' + affectationQcmProjet.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="affectationQcmProjet.saise_automatique_note_qcm ? 'badge-success' : 'badge-secondary'"
                                              x-text="affectationQcmProjet.saise_automatique_note_qcm ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.tacheAffectations_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.tacheAffectations_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::tacheAffectation.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="tacheAffectation in relations.tacheAffectations_preview" :key="tacheAffectation.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="tacheAffectation.id || ('#' + tacheAffectation.id)"></strong>
                                        </div>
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
            unset($this->sections['affectationProjet-show']);
        }, $__env, $__env))();
    }
@endphp
