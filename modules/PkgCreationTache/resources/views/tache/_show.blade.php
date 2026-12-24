{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'tache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'tache',
        'channel' => $channel,
        'titlePrefix' => __('PkgCreationTache::tache.singular'),
        'urls' => [
            'show' => route('taches.show', ['tache' => ':id']),
            'destroy' => route('taches.destroy', ['tache' => ':id']),
        ],
    ];
@endphp

@section('tache-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Informations Principales') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.titre')) }}</small>
                        <strong x-text="item.titre || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgCreationTache::tache.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-graduation-cap mr-1"></i>{{ __('Pédagogie') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::phaseProjet.singular')) }}</small>
                        <span x-text="item.phaseProjet_nom || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.is_live_coding_task')) }}</small>
                        <span class="badge"
                              :class="item.is_live_coding_task ? 'badge-success' : 'badge-secondary'"
                              x-text="item.is_live_coding_task ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-graduation-cap mr-1"></i>{{ __('Évaluation') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}</small>
                        <template x-if="(item.livrables_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.livrables_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.titre"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::mobilisationUa.singular')) }}</small>
                        <span x-text="item.mobilisationUa_id || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</small>
                        <span x-text="item.projetOrigineNote_titre || '—'"></span>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-calendar-alt mr-1"></i>{{ __('Planification') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::equipeProjet.singular')) }}</small>
                        <span :style="item.equipeProjet_color ? ('border-left: 4px solid ' + item.equipeProjet_color + '; padding-left: 8px; display: inline-block;') : ''"
                              x-text="item.equipeProjet_nom || '—'"></span>
                    </div>
                </div>


            </div>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.seuil_live_coding')) }}</small>
                        <strong x-text="item.seuil_live_coding ?? '—'"></strong>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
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
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.realisationTaches_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.realisationTaches_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgRealisationTache::realisationTache.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="realisationTache in relations.realisationTaches_preview" :key="realisationTache.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="realisationTache.id || ('#' + realisationTache.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="realisationTache.is_live_coding ? 'badge-success' : 'badge-secondary'"
                                              x-text="realisationTache.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
            unset($this->sections['tache-show']);
        }, $__env, $__env))();
    }
@endphp
