{{-- Gapp v3 --}}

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
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.table_name')) }}</small>
                        <span x-text="item.table_name || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.icon')) }}</small>
                        <i :class="item.icon"></i>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.is_pivot_table')) }}</small>
                        <span class="badge"
                              :class="item.is_pivot_table ? 'badge-success' : 'badge-secondary'"
                              x-text="item.is_pivot_table ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eModel.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::ePackage.singular')) }}</small>
                        <span x-text="item.ePackage_name || '—'"></span>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.eDataFields_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.eDataFields_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgGapp::eDataField.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="eDataField in relations.eDataFields_preview" :key="eDataField.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="eDataField.name || ('#' + eDataField.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="eDataField.db_primaryKey ? 'badge-success' : 'badge-secondary'"
                                              x-text="eDataField.db_primaryKey ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eMetadatum.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.eMetadata_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.eMetadata_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgGapp::eMetadatum.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="eMetadatum in relations.eMetadata_preview" :key="eMetadatum.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="eMetadatum.id || ('#' + eMetadatum.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="eMetadatum.value_boolean ? 'badge-success' : 'badge-secondary'"
                                              x-text="eMetadatum.value_boolean ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eRelationship.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.sourceERelationships_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.sourceERelationships_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgGapp::eRelationship.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="eRelationship in relations.sourceERelationships_preview" :key="eRelationship.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="eRelationship.name || ('#' + eRelationship.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="eRelationship.cascade_on_delete ? 'badge-success' : 'badge-secondary'"
                                              x-text="eRelationship.cascade_on_delete ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </template>
                <div class="show_group col-12 col-md-4 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eRelationship.plural')) }}</small>
                        <span class="badge badge-info" x-text="relations.targetERelationships_count ?? 0"></span>
                    </div>
                </div>

                <template x-if="(relations.targetERelationships_preview || []).length > 0">
                    <div class="col-12 mb-2 px-2">
                        <div class="border rounded p-2">
                            <small class="text-muted d-block mb-2">
                                {{ ucfirst(__('PkgGapp::eRelationship.plural')) }} ({{ __('aperçu') }})
                            </small>
                            <ul class="list-unstyled mb-0">
                                <template x-for="eRelationship in relations.targetERelationships_preview" :key="eRelationship.id">
                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center small">
                                        <div>
                                            <strong x-text="eRelationship.name || ('#' + eRelationship.id)"></strong>
                                        </div>
                                        <span class="badge"
                                              :class="eRelationship.cascade_on_delete ? 'badge-success' : 'badge-secondary'"
                                              x-text="eRelationship.cascade_on_delete ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
