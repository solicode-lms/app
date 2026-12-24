@extends('PkgGapp::eMetadataDefinition._show')

@php
    $channel = $channel ?? 'eMetadataDefinition';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'eMetadataDefinition',
        'channel' => $channel,
        'titlePrefix' => __('PkgGapp::eMetadataDefinition.singular'),
        'urls' => [
            'show' => route('eMetadataDefinitions.show', ['eMetadataDefinition' => ':id']),
            'destroy' => route('eMetadataDefinitions.destroy', ['eMetadataDefinition' => ':id']),
        ],
    ];
@endphp

@section('eMetadataDefinition-show')
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eMetadataDefinition.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eMetadataDefinition.name')) }}</small>
                        <strong x-text="item.name || '—'"></strong>
                    </div>
                </div>

                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <span class="badge badge-light border" x-text="item.groupe || '—'"></span>
                        <span class="badge badge-info" x-text="item.type || '—'"></span>
                        <span class="badge badge-secondary" x-text="item.scope || '—'"></span>
                        <span class="badge" :class="item.supported_v3 ? 'badge-success' : 'badge-warning'" x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eMetadataDefinition.description')) }}</small>
                        <div class="richtext-preview" x-html="item.description ? item.description : '<span class=&quot;text-muted&quot;>—</span>'"></div>
                    </div>
                </div>

                <div class="show_group col-12 col-md-12 mb-3 px-2" x-show="item.aide_saisie">
                    <div class="border rounded p-2 h-100 bg-light">
                        <small class="text-muted d-block mb-1">
                            <i class="fas fa-lightbulb text-warning mr-1"></i>{{ ucfirst(__('PkgGapp::eMetadataDefinition.aide_saisie')) }}
                        </small>
                        <div x-text="item.aide_saisie"></div>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eMetadataDefinition.example_value')) }}</small>
                        <pre class="bg-light border rounded p-2 mb-0 small" style="max-height: 180px; overflow: auto;" x-text="item.example_value || '—'"></pre>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eMetadataDefinition.default_value')) }}</small>
                        <div class="richtext-preview" x-html="item.default_value ? item.default_value : '<span class=&quot;text-muted&quot;>—</span>'"></div>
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
                                        <div><strong x-text="eMetadatum.reference || ('#' + eMetadatum.id)"></strong></div>
                                        <span class="badge badge-light border" x-text="eMetadatum.value_string ?? eMetadatum.value_integer ?? (eMetadatum.value_json ? 'JSON' : (eMetadatum.value_boolean ? '{{ __('Oui') }}' : '{{ __('Non') }}'))"></span>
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
