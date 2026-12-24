{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'equipeProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'equipeProjet',
        'channel' => $channel,
        'titlePrefix' => __('PkgCreationProjet::equipeProjet.singular'),
        'urls' => [
            'show' => route('equipeProjets.show', ['equipeProjet' => ':id']),
            'destroy' => route('equipeProjets.destroy', ['equipeProjet' => ':id']),
        ],
    ];
@endphp

@section('equipeProjet-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::equipeProjet.nom')) }}</small>
                        <strong x-text="item.nom || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgApprenants::apprenant.plural')) }}</small>
                        <template x-if="(item.apprenants_items || []).length === 0">
                            <span class="text-muted">—</span>
                        </template>
                        <template x-for="relItem in (item.apprenants_items || [])" :key="relItem.id">
                            <span class="badge badge-info mr-1" x-text="relItem.nom"></span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgCreationProjet::equipeProjet.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('Core::sysColor.singular')) }}</small>
                        <template x-if="item.sysColor_name">
                            <span class="badge"
                                  :style="'background-color: ' + (item.sysColor_hex || '#6c757d') + '; color: #fff;'"
                                  x-text="item.sysColor_name"></span>
                        </template>
                        <template x-if="!item.sysColor_name">
                            <span class="text-muted">—</span>
                        </template>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::equipeProjet.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</small>
                        <span x-text="item.projet_titre || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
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
