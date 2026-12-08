{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'formateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'formateur',
        'channel' => $channel,
        'titlePrefix' => __('PkgFormation::formateur.singular'),
        'urls' => [
            'show' => route('formateurs.show', ['formateur' => ':id']),
            'destroy' => route('formateurs.destroy', ['formateur' => ':id']),
        ],
    ];
@endphp

@section('formateur-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.matricule')) }}</small>
                        <span x-text="item.matricule || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.nom')) }}</small>
                        <strong x-text="item.nom || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.prenom')) }}</small>
                        <span x-text="item.prenom || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.prenom_arab')) }}</small>
                        <span x-text="item.prenom_arab || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgFormation::specialite.plural')) }}</small>
                        <template x-if="(item.specialites_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.specialites_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.nom"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.nom_arab')) }}</small>
                        <span x-text="item.nom_arab || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgApprenants::groupe.plural')) }}</small>
                        <template x-if="(item.groupes_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.groupes_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.code"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.email')) }}</small>
                        <span x-text="item.email || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.tele_num')) }}</small>
                        <span x-text="item.tele_num || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.adresse')) }}</small>
                        <span x-text="item.adresse || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.diplome')) }}</small>
                        <span x-text="item.diplome || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.echelle')) }}</small>
                        <strong x-text="item.echelle ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.echelon')) }}</small>
                        <strong x-text="item.echelon ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.profile_image')) }}</small>
                        <span x-text="item.profile_image || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAutorisation::user.singular')) }}</small>
                        <span x-text="item.user_name || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCompetences::chapitre.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.chapitres_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.chapitres_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCompetences::chapitre.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="chapitre in relations.chapitres_preview" :key="chapitre.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="chapitre.code || ('#' + chapitre.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="chapitre.isOfficiel ? 'badge-success' : 'badge-secondary'"
                                              x-text="chapitre.isOfficiel ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::commentaireRealisationTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.commentaireRealisationTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.commentaireRealisationTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::commentaireRealisationTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="commentaireRealisationTache in relations.commentaireRealisationTaches_preview" :key="commentaireRealisationTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="commentaireRealisationTache.id || ('#' + commentaireRealisationTache.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationTache in relations.etatRealisationTaches_preview" :key="etatRealisationTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationTache.nom || ('#' + etatRealisationTache.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="etatRealisationTache.is_editable_only_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="etatRealisationTache.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.emploiTemps_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.emploiTemps_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgAbsences::emploiTemp.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="emploiTemp in relations.emploiTemps_preview" :key="emploiTemp.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="emploiTemp.titre || ('#' + emploiTemp.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="emploiTemp.est_actif ? 'badge-success' : 'badge-secondary'"
                                              x-text="emploiTemp.est_actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.projets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.projets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationProjet::projet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="projet in relations.projets_preview" :key="projet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="projet.titre || ('#' + projet.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="projet.is_auto_insert_chapitres ? 'badge-success' : 'badge-secondary'"
                                              x-text="projet.is_auto_insert_chapitres ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::logActiviteFormateur.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.logActiviteFormateurs_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.logActiviteFormateurs_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgTableauBord::logActiviteFormateur.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="logActiviteFormateur in relations.logActiviteFormateurs_preview" :key="logActiviteFormateur.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="logActiviteFormateur.id || ('#' + logActiviteFormateur.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgQcm::qcm.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.qcms_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.qcms_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgQcm::qcm.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="qcm in relations.qcms_preview" :key="qcm.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="qcm.titre || ('#' + qcm.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="qcm.is_duree_limitee ? 'badge-success' : 'badge-secondary'"
                                              x-text="qcm.is_duree_limitee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgTableauBord::remediation.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.remediations_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.remediations_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgTableauBord::remediation.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="remediation in relations.remediations_preview" :key="remediation.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="remediation.id || ('#' + remediation.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="remediation.est_resolu ? 'badge-success' : 'badge-secondary'"
                                              x-text="remediation.est_resolu ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
