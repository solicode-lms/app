{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'sessionFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'sessionFormation',
        'channel' => $channel,
        'titlePrefix' => __('PkgSessions::sessionFormation.singular'),
        'urls' => [
            'show' => route('sessionFormations.show', ['sessionFormation' => ':id']),
            'destroy' => route('sessionFormations.destroy', ['sessionFormation' => ':id']),
        ],
    ];
@endphp

@section('sessionFormation-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Informations générales') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-10 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgSessions::sessionFormation.titre')) }}</small>
                        <span x-text="item.titre || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgSessions::sessionFormation.remarques')) }}</small>
                        <div class="richtext-preview" x-html="item.remarques ? item.remarques : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Prototype') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgSessions::sessionFormation.titre_prototype')) }}</small>
                        <span x-text="item.titre_prototype || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgSessions::sessionFormation.description_prototype')) }}</small>
                        <div class="richtext-preview" x-html="item.description_prototype ? item.description_prototype : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgSessions::sessionFormation.contraintes_prototype')) }}</small>
                        <div class="richtext-preview" x-html="item.contraintes_prototype ? item.contraintes_prototype : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Projet') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgSessions::sessionFormation.titre_projet')) }}</small>
                        <span x-text="item.titre_projet || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgSessions::sessionFormation.description_projet')) }}</small>
                        <div class="richtext-preview" x-html="item.description_projet ? item.description_projet : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgSessions::sessionFormation.contraintes_projet')) }}</small>
                        <div class="richtext-preview" x-html="item.contraintes_projet ? item.contraintes_projet : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <h6 class="text-muted mb-2">
                <i class="fas fa-info-circle mr-1"></i>{{ __('Objectifs pédagogiques') }}
            </h6>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgSessions::sessionFormation.objectifs_pedagogique')) }}</small>
                        <div class="richtext-preview" x-html="item.objectifs_pedagogique ? item.objectifs_pedagogique : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgSessions::sessionFormation.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgSessions::alignementUa.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.alignementUas_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.alignementUas_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgSessions::alignementUa.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="alignementUa in relations.alignementUas_preview" :key="alignementUa.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="alignementUa.id || ('#' + alignementUa.id)"></strong>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgSessions::livrableSession.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.livrableSessions_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.livrableSessions_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgSessions::livrableSession.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="livrableSession in relations.livrableSessions_preview" :key="livrableSession.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="livrableSession.titre || ('#' + livrableSession.id)"></strong>
                                        </div>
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
