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
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgGapp::eMetadataDefinition.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadataDefinition.reference')) }}</div>
                    <span class="aui-badge aui-badge-neutral font-mono" x-text="item.reference || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadataDefinition.name')) }}</div>
                    <strong class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.name || '—'"></strong>
                </div>

                <div class="flex flex-wrap items-center gap-2 rounded-lg border p-3 md:col-span-12" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <span class="aui-badge aui-badge-neutral" x-text="item.groupe || '—'"></span>
                    <span class="aui-badge aui-badge-brand" x-text="item.type || '—'"></span>
                    <span class="aui-badge aui-badge-info" x-text="item.scope || '—'"></span>
                    <span class="aui-badge" :class="item.supported_v3 ? 'aui-badge-success' : 'aui-badge-warning'" x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-12" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadataDefinition.description')) }}</div>
                    <div class="richtext-preview text-sm" style="color: var(--aui-text);" x-html="item.description ? item.description : '<span>—</span>'"></div>
                </div>

                <div class="rounded-lg border p-3 md:col-span-12"
                     style="border-color: var(--aui-status-warning-border); background-color: var(--aui-status-warning-soft);"
                     x-show="item.aide_saisie">
                    <div class="mb-1 flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-status-warning-text);">
                        <i class="fas fa-lightbulb"></i>
                        <span>{{ ucfirst(__('PkgGapp::eMetadataDefinition.aide_saisie')) }}</span>
                    </div>
                    <div class="text-xs" style="color: var(--aui-text);" x-text="item.aide_saisie"></div>
                </div>

                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1.5 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadataDefinition.example_value')) }}</div>
                    <pre class="max-h-44 overflow-auto rounded-md border p-2.5 text-xs font-mono"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                         x-text="item.example_value || '—'"></pre>
                </div>

                <div class="rounded-lg border p-3 md:col-span-6" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1.5 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadataDefinition.default_value')) }}</div>
                    <div class="richtext-preview text-sm" style="color: var(--aui-text);" x-html="item.default_value ? item.default_value : '<span>—</span>'"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadatum.plural')) }}</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.eMetadata_count ?? 0"></span>
                </div>

                <template x-if="(relations.eMetadata_preview || []).length > 0">
                    <div class="rounded-lg border p-3 md:col-span-12" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                        <div class="mb-2 text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgGapp::eMetadatum.plural')) }} ({{ __('aperçu') }})
                        </div>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="eMetadatum in relations.eMetadata_preview" :key="eMetadatum.id">
                                <li class="flex items-center justify-between gap-2 py-1.5 text-xs">
                                    <strong style="color: var(--aui-text);" x-text="eMetadatum.reference || ('#' + eMetadatum.id)"></strong>
                                    <span class="aui-badge aui-badge-neutral" x-text="eMetadatum.value_string ?? eMetadatum.value_integer ?? (eMetadatum.value_json ? 'JSON' : (eMetadatum.value_boolean ? '{{ __('Oui') }}' : '{{ __('Non') }}'))"></span>
                                </li>
                            </template>
                        </ul>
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
