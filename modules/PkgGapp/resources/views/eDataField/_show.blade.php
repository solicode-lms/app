{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'eDataField';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'eDataField',
        'channel' => $channel,
        'titlePrefix' => __('PkgGapp::eDataField.singular'),
        'urls' => [
            'show' => route('eDataFields.show', ['eDataField' => ':id']),
            'destroy' => route('eDataFields.destroy', ['eDataField' => ':id']),
        ],
    ];
@endphp

@section('eDataField-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.singular')) }}</small>
                        <span x-text="item.eModel_name || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.data_type')) }}</small>
                        <span x-text="item.data_type || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.default_value')) }}</small>
                        <span x-text="item.default_value || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.column_name')) }}</small>
                        <span x-text="item.column_name || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eRelationship.singular')) }}</small>
                        <span x-text="item.eRelationship_name || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-3 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.field_order')) }}</small>
                        <strong x-text="item.field_order ?? '—'"></strong>
                    </div>
                </div>


                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-2 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.db_primaryKey')) }}</small>
                        <span class="badge"
                              :class="item.db_primaryKey ? 'badge-success' : 'badge-secondary'"
                              x-text="item.db_primaryKey ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-2 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.db_nullable')) }}</small>
                        <span class="badge"
                              :class="item.db_nullable ? 'badge-success' : 'badge-secondary'"
                              x-text="item.db_nullable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-2 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.db_unique')) }}</small>
                        <span class="badge"
                              :class="item.db_unique ? 'badge-success' : 'badge-secondary'"
                              x-text="item.db_unique ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-2 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.calculable')) }}</small>
                        <span class="badge"
                              :class="item.calculable ? 'badge-success' : 'badge-secondary'"
                              x-text="item.calculable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eDataField.calculable_sql')) }}</small>
                        <div class="richtext-preview" x-html="item.calculable_sql ? item.calculable_sql : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eDataField.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>


            </div>

            <div class="row no-gutters mb-3">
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
