{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sysColor';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'sysColor',
        'channel' => $channel,
        'titlePrefix' => __('Core::sysColor.singular'),
        'urls' => [
            'show' => route('sysColors.show', ['sysColor' => ':id']),
            'destroy' => route('sysColors.destroy', ['sysColor' => ':id']),
        ],
    ];
@endphp

@section('sysColor-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::sysColor.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::sysColor.hex')) }}</small>
                        <span x-text="item.hex || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::sysColor.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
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
                        <small class="text-muted d-block">{{ ucfirst(__('Core::sysModel.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.sysModels_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.sysModels_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('Core::sysModel.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="sysModel in relations.sysModels_preview" :key="sysModel.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="sysModel.name || ('#' + sysModel.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgEvaluateurs::etatEvaluationProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatEvaluationProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatEvaluationProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgEvaluateurs::etatEvaluationProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatEvaluationProjet in relations.etatEvaluationProjets_preview" :key="etatEvaluationProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatEvaluationProjet.code || ('#' + etatEvaluationProjet.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::etatRealisationChapitre.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationChapitres_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationChapitres_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::etatRealisationChapitre.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationChapitre in relations.etatRealisationChapitres_preview" :key="etatRealisationChapitre.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationChapitre.nom || ('#' + etatRealisationChapitre.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="etatRealisationChapitre.is_editable_only_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="etatRealisationChapitre.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::sysModule.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.sysModules_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.sysModules_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('Core::sysModule.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="sysModule in relations.sysModules_preview" :key="sysModule.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="sysModule.name || ('#' + sysModule.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::etatRealisationCompetence.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationCompetences_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationCompetences_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::etatRealisationCompetence.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationCompetence in relations.etatRealisationCompetences_preview" :key="etatRealisationCompetence.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationCompetence.code || ('#' + etatRealisationCompetence.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::etatRealisationMicroCompetence.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationMicroCompetences_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationMicroCompetences_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::etatRealisationMicroCompetence.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationMicroCompetence in relations.etatRealisationMicroCompetences_preview" :key="etatRealisationMicroCompetence.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationMicroCompetence.nom || ('#' + etatRealisationMicroCompetence.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="etatRealisationMicroCompetence.is_editable_only_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="etatRealisationMicroCompetence.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatsRealisationProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatsRealisationProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatsRealisationProjet in relations.etatsRealisationProjets_preview" :key="etatsRealisationProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatsRealisationProjet.code || ('#' + etatsRealisationProjet.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="etatsRealisationProjet.is_editable_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="etatsRealisationProjet.is_editable_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::etatRealisationModule.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationModules_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationModules_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::etatRealisationModule.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationModule in relations.etatRealisationModules_preview" :key="etatRealisationModule.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationModule.code || ('#' + etatRealisationModule.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgApprentissage::etatRealisationUa.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationUas_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationUas_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgApprentissage::etatRealisationUa.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationUa in relations.etatRealisationUas_preview" :key="etatRealisationUa.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationUa.nom || ('#' + etatRealisationUa.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="etatRealisationUa.is_editable_only_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="etatRealisationUa.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgWidgets::sectionWidget.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.sectionWidgets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.sectionWidgets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgWidgets::sectionWidget.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="sectionWidget in relations.sectionWidgets_preview" :key="sectionWidget.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="sectionWidget.titre || ('#' + sectionWidget.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgQcm::etatRealisationQcm.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.etatRealisationQcms_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.etatRealisationQcms_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgQcm::etatRealisationQcm.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="etatRealisationQcm in relations.etatRealisationQcms_preview" :key="etatRealisationQcm.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="etatRealisationQcm.titre || ('#' + etatRealisationQcm.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="etatRealisationQcm.is_editable_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="etatRealisationQcm.is_editable_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgWidgets::widget.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.widgets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.widgets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgWidgets::widget.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="widget in relations.widgets_preview" :key="widget.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="widget.name || ('#' + widget.id)"></strong>
                                            <template x-for="relLabel in (widget.roles || [])" :key="relLabel">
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
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::labelProjet.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.labelProjets_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.labelProjets_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgCreationProjet::labelProjet.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="labelProjet in relations.labelProjets_preview" :key="labelProjet.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="labelProjet.nom || ('#' + labelProjet.id)"></strong>
                                            <template x-for="relLabel in (labelProjet.realisationTaches || [])" :key="relLabel">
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
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::workflowTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.workflowTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.workflowTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::workflowTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="workflowTache in relations.workflowTaches_preview" :key="workflowTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="workflowTache.code || ('#' + workflowTache.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="workflowTache.is_editable_only_by_formateur ? 'badge-success' : 'badge-secondary'"
                                              x-text="workflowTache.is_editable_only_by_formateur ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
