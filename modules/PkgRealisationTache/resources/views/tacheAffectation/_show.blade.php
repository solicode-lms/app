{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'tacheAffectation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'tacheAffectation',
        'channel' => $channel,
        'titlePrefix' => __('PkgRealisationTache::tacheAffectation.singular'),
        'urls' => [
            'show' => route('tacheAffectations.show', ['tacheAffectation' => ':id']),
            'destroy' => route('tacheAffectations.destroy', ['tacheAffectation' => ':id']),
        ],
    ];
@endphp

@section('tacheAffectation-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationTache::tache.singular')) }}</small>
                        <span x-text="item.tache_titre || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationProjets::affectationProjet.singular')) }}</small>
                        <span x-text="item.affectationProjet_id || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.pourcentage_realisation_cache')) }}</small>
                        <strong x-text="item.pourcentage_realisation_cache ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.seuil_live_coding')) }}</small>
                        <strong x-text="item.seuil_live_coding ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.apprenant_live_coding_cache')) }}</small>
                        <span x-text="item.apprenant_live_coding_cache || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.date_fin_live_coding_collectif')) }}</small>
                        <span x-text="item.date_fin_live_coding_collectif || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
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
            unset($this->sections['tacheAffectation-show']);
        }, $__env, $__env))();
    }
@endphp
