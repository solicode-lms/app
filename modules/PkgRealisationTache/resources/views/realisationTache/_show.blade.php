{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'titlePrefix' => __('PkgRealisationTache::realisationTache.singular'),
        'urls' => [
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'destroy' => route('realisationTaches.destroy', ['realisationTache' => ':id']),
        ],
    ];
@endphp

@section('realisationTache-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Informations générales') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.singular')) }}</small>
                        <span x-text="item.tache_titre || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgRealisationTache::realisationTache.travail_a_faire')) }}</small>
                        <div class="richtext-preview" x-html="item.travail_a_faire ? item.travail_a_faire : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Dates de réalisation') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.dateDebut')) }}</small>
                        <span x-text="item.dateDebut || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.dateFin')) }}</small>
                        <span x-text="item.dateFin || '—'"></span>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('État') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}</small>
                        <span :style="item.etatRealisationTache_color ? ('border-left: 4px solid ' + item.etatRealisationTache_color + '; padding-left: 8px; display: inline-block;') : ''"
                              x-text="item.etatRealisationTache_nom || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.is_live_coding')) }}</small>
                        <span class="badge"
                              :class="item.is_live_coding ? 'badge-success' : 'badge-secondary'"
                              x-text="item.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Remarques') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_formateur')) }}</small>
                        <div class="richtext-preview" x-html="item.remarques_formateur ? item.remarques_formateur : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgRealisationTache::realisationTache.remarques_apprenant')) }}</small>
                        <div class="richtext-preview" x-html="item.remarques_apprenant ? item.remarques_apprenant : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.evaluationRealisationTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.evaluationRealisationTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgEvaluateurs::evaluationRealisationTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="evaluationRealisationTache in relations.evaluationRealisationTaches_preview" :key="evaluationRealisationTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="evaluationRealisationTache.id || ('#' + evaluationRealisationTache.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.historiqueRealisationTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.historiqueRealisationTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::historiqueRealisationTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="historiqueRealisationTache in relations.historiqueRealisationTaches_preview" :key="historiqueRealisationTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="historiqueRealisationTache.id || ('#' + historiqueRealisationTache.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="historiqueRealisationTache.isFeedback ? 'badge-success' : 'badge-secondary'"
                                              x-text="historiqueRealisationTache.isFeedback ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::realisationChapitre.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.realisationChapitres_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.realisationChapitres_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::realisationChapitre.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="realisationChapitre in relations.realisationChapitres_preview" :key="realisationChapitre.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="realisationChapitre.id || ('#' + realisationChapitre.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.realisationUaProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.realisationUaProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::realisationUaProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="realisationUaProjet in relations.realisationUaProjets_preview" :key="realisationUaProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="realisationUaProjet.id || ('#' + realisationUaProjet.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::realisationUaPrototype.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.realisationUaPrototypes_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.realisationUaPrototypes_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::realisationUaPrototype.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="realisationUaPrototype in relations.realisationUaPrototypes_preview" :key="realisationUaPrototype.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="realisationUaPrototype.id || ('#' + realisationUaPrototype.id)"></strong>
                                            <template x-for="relLabel in (realisationUaPrototype.reponseQcms || [])" :key="relLabel">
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
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::liveCoding.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.liveCodings_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.liveCodings_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::liveCoding.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="liveCoding in relations.liveCodings_preview" :key="liveCoding.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="liveCoding.id || ('#' + liveCoding.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="liveCoding.est_valide ? 'badge-success' : 'badge-secondary'"
                                              x-text="liveCoding.est_valide ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::presenceTacheAbsence.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.presenceTacheAbsences_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.presenceTacheAbsences_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgAbsences::presenceTacheAbsence.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="presenceTacheAbsence in relations.presenceTacheAbsences_preview" :key="presenceTacheAbsence.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="presenceTacheAbsence.id || ('#' + presenceTacheAbsence.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::revisionTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.revisionTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.revisionTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::revisionTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="revisionTache in relations.revisionTaches_preview" :key="revisionTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="revisionTache.id || ('#' + revisionTache.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="revisionTache.est_valide ? 'badge-success' : 'badge-secondary'"
                                              x-text="revisionTache.est_valide ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.suiviAccompagnements_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.suiviAccompagnements_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="suiviAccompagnement in relations.suiviAccompagnements_preview" :key="suiviAccompagnement.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="suiviAccompagnement.id || ('#' + suiviAccompagnement.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="suiviAccompagnement.est_traite ? 'badge-success' : 'badge-secondary'"
                                              x-text="suiviAccompagnement.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
            unset($this->sections['realisationTache-show']);
        }, $__env, $__env))();
    }
@endphp
