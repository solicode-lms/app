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
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgGapp::eMetadatum.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show"
         x-data="{
            ...entityDetailModal(@js($detailModalConfig)),
            metadataGuides: window.__gappMetadataGuides || {},
            get currentGuide() {
                const id = this.item?.e_metadata_definition_id;
                return id ? (this.metadataGuides[String(id)] || null) : null;
            }
         }"
         x-cloak
         class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadatum.reference')) }}</div>
                    <span class="aui-badge aui-badge-neutral font-mono" x-text="item.reference || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadataDefinition.singular')) }}</div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <strong class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.eMetadataDefinition_name || '—'"></strong>
                        <span class="aui-badge aui-badge-brand" x-show="item.definition_type" x-text="item.definition_type"></span>
                        <span class="aui-badge" :class="item.supported_v3 ? 'aui-badge-success' : 'aui-badge-warning'" x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                    </div>
                </div>

                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.singular')) }}</div>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.eModel_name || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eDataField.singular')) }}</div>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.eDataField_name || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-12" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1.5 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadatum.value_preview')) }}</div>
                    <template x-if="String(item.definition_type).toLowerCase() === 'json'">
                        <pre class="max-h-56 overflow-auto rounded-md border p-2.5 text-xs font-mono"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                             x-text="item.value_json || '—'"></pre>
                    </template>
                    <template x-if="String(item.definition_type).toLowerCase() !== 'json'">
                        <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.value_preview ?? item.value_resolved ?? '—'"></div>
                    </template>
                </div>

                <template x-if="currentGuide">
                    <div class="rounded-lg border p-3 text-xs space-y-1.5 md:col-span-12"
                         style="border-color: var(--aui-brand); background-color: var(--aui-surface-subtle);">
                        <div class="flex items-center gap-1.5 font-semibold" style="color: var(--aui-brand);">
                            <i class="fas fa-book-open"></i>
                            <span>{{ __('PkgGapp::eMetadatum.guide_metadata') }}</span>
                        </div>
                        <p style="color: var(--aui-text);" x-show="currentGuide.description" x-text="currentGuide.description"></p>
                        <p style="color: var(--aui-text-secondary);" x-show="currentGuide.aide_saisie" x-text="currentGuide.aide_saisie"></p>
                        <pre class="overflow-auto rounded-md border p-2 text-xs font-mono"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text);"
                             x-show="currentGuide.example_value"
                             x-text="currentGuide.example_value"></pre>
                    </div>
                </template>
            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <button type="button" class="aui-btn aui-btn-danger-soft" x-show="permissionsByItem.delete" @click="deleteCurrent()">
                    <i class="fas fa-trash"></i>
                    <span>{{ __('Core::msg.delete') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="button" class="aui-btn aui-btn-primary" x-show="permissionsByItem.update" @click="editCurrent()">
                    <i class="fas fa-pen-square"></i>
                    <span>{{ __('Core::msg.edit') }}</span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@endsection
