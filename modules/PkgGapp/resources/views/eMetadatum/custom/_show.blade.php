@extends('PkgGapp::eMetadatum._show')

@php
    $channel = $channel ?? 'eMetadatum';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $metadataGuides = $metadataGuides ?? app(\Modules\PkgGapp\Services\MetadataGuideService::class)->getAllGuidesKeyedByDefinitionId();

    $detailModalConfig = [
        'entity' => 'eMetadatum',
        'channel' => $channel,
        'titlePrefix' => __('PkgGapp::eMetadatum.singular'),
        'urls' => [
            'show' => route('eMetadata.show', ['eMetadatum' => ':id']),
            'destroy' => route('eMetadata.destroy', ['eMetadatum' => ':id']),
        ],
    ];
@endphp

@section('eMetadatum-show')
@once
<script>
    window.__gappMetadataGuides = window.__gappMetadataGuides || @json($metadataGuides);
</script>
@endonce
<div id="{{ $modalIdPrefix }}-show-modal" class="iziModal" data-gapp-modal="{{ $modalIdPrefix }}-show">
    <div id="{{ $modalIdPrefix }}-crud-show"
         x-data="{
            ...entityDetailModal(@js($detailModalConfig)),
            metadataGuides: window.__gappMetadataGuides || {},
            get currentGuide() {
                const id = this.item?.e_metadata_definition_id;
                return id ? (this.metadataGuides[String(id)] || null) : null;
            }
         }"
         x-cloak>
        <div class="px-1 pt-1 pb-2">
            <div class="row no-gutters mb-3">
                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eMetadatum.reference')) }}</small>
                        <span class="badge badge-light border" x-text="item.reference || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eMetadataDefinition.singular')) }}</small>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                            <strong x-text="item.eMetadataDefinition_name || '—'"></strong>
                            <span class="badge badge-info" x-show="item.definition_type" x-text="item.definition_type"></span>
                            <span class="badge" :class="item.supported_v3 ? 'badge-success' : 'badge-warning'" x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                        </div>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eModel.singular')) }}</small>
                        <span x-text="item.eModel_name || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-6 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block">{{ ucfirst(__('PkgGapp::eDataField.singular')) }}</small>
                        <span x-text="item.eDataField_name || '—'"></span>
                    </div>
                </div>

                <div class="show_group col-12 col-md-12 mb-3 px-2">
                    <div class="border rounded p-2 h-100">
                        <small class="text-muted d-block mb-1">{{ ucfirst(__('PkgGapp::eMetadatum.value_preview')) }}</small>
                        <template x-if="String(item.definition_type).toLowerCase() === 'json'">
                            <pre class="bg-light border rounded p-2 mb-0 small" style="max-height: 220px; overflow: auto;" x-text="item.value_json || '—'"></pre>
                        </template>
                        <template x-if="String(item.definition_type).toLowerCase() !== 'json'">
                            <div class="font-weight-bold" x-text="item.value_preview ?? item.value_resolved ?? '—'"></div>
                        </template>
                    </div>
                </div>

                <template x-if="currentGuide">
                    <div class="col-12 px-2 mb-2">
                        <div class="card card-outline card-info mb-0">
                            <div class="card-body py-2 px-3 small">
                                <div class="font-weight-bold text-info mb-1">
                                    <i class="fas fa-book-open mr-1"></i>{{ __('PkgGapp::eMetadatum.guide_metadata') }}
                                </div>
                                <p class="mb-1" x-show="currentGuide.description" x-text="currentGuide.description"></p>
                                <p class="mb-1 text-muted" x-show="currentGuide.aide_saisie" x-text="currentGuide.aide_saisie"></p>
                                <pre class="bg-light border rounded p-2 mb-0 small" x-show="currentGuide.example_value" x-text="currentGuide.example_value"></pre>
                            </div>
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
