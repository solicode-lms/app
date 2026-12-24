@extends('PkgGapp::eModel._show')

@php
    $channel = $channel ?? 'eModel';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'eModel',
        'channel' => $channel,
        'titlePrefix' => __('PkgGapp::eModel.singular'),
        'urls' => [
            'show' => route('eModels.show', ['eModel' => ':id']),
            'destroy' => route('eModels.destroy', ['eModel' => ':id']),
        ],
    ];
@endphp

@section('eModel-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.table_name')) }}</small>
                        <span x-text="item.table_name || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::ePackage.singular')) }}</small>
                        <span x-text="item.ePackage_name || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.gapp_version')) }}</small>
                        <span class="badge"
                              :class="item.gapp_mode === 'V3' ? 'badge-success' : (item.gapp_mode === 'V1' ? 'badge-warning' : 'badge-secondary')"
                              x-text="item.gapp_mode === 'V3' ? ('V3' + (item.gapp_version ? ' · ' + item.gapp_version : '')) : (item.gapp_mode || 'NONE')"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.is_pivot_table')) }}</small>
                        <span class="badge" :class="item.is_pivot_table ? 'badge-success' : 'badge-secondary'" x-text="item.is_pivot_table ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eModel.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>
            </div>

            <div class="card card-outline card-info mb-3 mx-2">
                <div class="card-header py-2 px-3">
                    <strong class="small text-info">
                        <i class="fas fa-sliders-h mr-1"></i>{{ __('Analyse Gapp & Personnalisations') }}
                    </strong>
                </div>
                <div class="card-body py-2 px-3 small">
                    <div class="row">
                        <div class="col-12 col-md-4 mb-2">
                            <div class="font-weight-bold mb-1">
                                {{ __('PkgGapp::eModel.affichage_custom') }}
                                <span class="badge badge-info ml-1" x-text="item.affichage_count ?? 0"></span>
                            </div>
                            <template x-if="(item.affichage_files || []).length === 0">
                                <span class="text-muted">{{ __('Natif (aucune vue personnalisée)') }}</span>
                            </template>
                            <ul class="list-unstyled mb-0" x-show="(item.affichage_files || []).length > 0">
                                <template x-for="file in (item.affichage_files || [])" :key="file">
                                    <li><code x-text="file"></code></li>
                                </template>
                            </ul>
                        </div>

                        <div class="col-12 col-md-4 mb-2">
                            <div class="font-weight-bold mb-1">
                                {{ __('PkgGapp::eModel.traitement_custom') }}
                                <span class="badge badge-primary ml-1" x-text="item.traitement_count ?? 0"></span>
                            </div>
                            <template x-if="(item.traitement_files || []).length === 0">
                                <span class="text-muted">{{ __('Natif (aucun traitement personnalisé)') }}</span>
                            </template>
                            <ul class="list-unstyled mb-0" x-show="(item.traitement_files || []).length > 0">
                                <template x-for="file in (item.traitement_files || [])" :key="file">
                                    <li><code x-text="file"></code></li>
                                </template>
                            </ul>
                        </div>

                        <div class="col-12 col-md-4 mb-2">
                            <div class="font-weight-bold mb-1">
                                {{ __('Verrous Base retirés') }}
                                <span class="badge ml-1" :class="(item.unlocked_base_files || []).length > 0 ? 'badge-danger' : 'badge-success'" x-text="(item.unlocked_base_files || []).length"></span>
                            </div>
                            <template x-if="(item.unlocked_base_files || []).length === 0">
                                <span class="text-success">{{ __('Tous les verrous Base sont intacts') }}</span>
                            </template>
                            <ul class="list-unstyled mb-0" x-show="(item.unlocked_base_files || []).length > 0">
                                <template x-for="file in (item.unlocked_base_files || [])" :key="file">
                                    <li><code class="text-danger" x-text="file"></code></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.eDataFields_count ?? 0"></span>
                    </div>
                </div>
                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eMetadatum.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.eMetadata_count ?? 0"></span>
                    </div>
                </div>
                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eRelationship.plural')) }} (Source)</small>
                        <span class="badge badge-info" x-text="relations.sourceERelationships_count ?? 0"></span>
                    </div>
                </div>
                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eRelationship.plural')) }} (Cible)</small>
                        <span class="badge badge-info" x-text="relations.targetERelationships_count ?? 0"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer px-0 pb-0 pt-3 mt-2 border-top d-flex justify-content-between align-items-center">
            <div>
                <button type="button" class="btn btn-outline-danger" x-show="permissionsByItem.delete" @click="deleteCurrent()">
                    <i class="fas fa-trash mr-1"></i> {{ __('Core::msg.delete') }}
                </button>
            </div>
            <div>
                <button type="button" class="btn btn-default" @click="close()">
                    <i class="fas fa-times mr-1"></i> {{ __('Core::msg.cancel') }}
                </button>
                <button type="button" class="btn btn-info ml-2" x-show="permissionsByItem.update" @click="editCurrent()">
                    <i class="fas fa-pen-square mr-1"></i> {{ __('Core::msg.edit') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
