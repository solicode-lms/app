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
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgGapp::eModel.singular')"
    size="xl"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.reference')) }}</div>
                    <span class="aui-badge aui-badge-neutral font-mono" x-text="item.reference || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.name')) }}</div>
                    <strong class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.name || '—'"></strong>
                </div>

                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.table_name')) }}</div>
                    <span class="font-mono text-xs" style="color: var(--aui-text);" x-text="item.table_name || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::ePackage.singular')) }}</div>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.ePackage_name || '—'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.gapp_version')) }}</div>
                    <span class="aui-badge"
                          :class="item.gapp_mode === 'V3' ? 'aui-badge-success' : (item.gapp_mode === 'V1' ? 'aui-badge-warning' : 'aui-badge-neutral')"
                          x-text="item.gapp_mode === 'V3' ? ('V3' + (item.gapp_version ? ' · ' + item.gapp_version : '')) : (item.gapp_mode || 'NONE')"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-4" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.is_pivot_table')) }}</div>
                    <span class="aui-badge" :class="item.is_pivot_table ? 'aui-badge-success' : 'aui-badge-neutral'" x-text="item.is_pivot_table ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>

                <div class="rounded-lg border p-3 md:col-span-12" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eModel.description')) }}</div>
                    <div class="richtext-preview text-sm" style="color: var(--aui-text);" x-html="item.description ? item.description : '<span>—</span>'"></div>
                </div>
            </div>

            <div class="aui-card">
                <div class="aui-card-header">
                    <strong class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-brand);">
                        <i class="fas fa-sliders-h"></i>
                        <span>{{ __('Analyse Gapp & Personnalisations') }}</span>
                    </strong>
                </div>
                <div class="aui-card-body p-4 text-xs">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-1.5 font-semibold" style="color: var(--aui-text);">
                                <span>Custom View (Blade)</span>
                                <span class="aui-badge aui-badge-brand aui-tabular" x-text="item.custom_view_count ?? item.affichage_count ?? 0"></span>
                                <template x-if="item.affichage_all_validated">
                                    <span class="aui-badge aui-badge-success text-[10px]">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span>{{ __('Validé Concepteur') }}</span>
                                    </span>
                                </template>
                            </div>
                            <template x-if="(item.custom_view_files || item.affichage_files || []).length === 0">
                                <span style="color: var(--aui-text-muted);">{{ __('Natif (aucune vue personnalisée)') }}</span>
                            </template>
                            <ul class="space-y-1" x-show="(item.custom_view_files || item.affichage_files || []).length > 0">
                                <template x-for="file in (item.custom_view_files || item.affichage_files || [])" :key="file">
                                    <li class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <code class="text-[11px] font-mono" style="color: var(--aui-text-secondary);" x-text="file"></code>
                                            <template x-if="item.file_audit_meta && item.file_audit_meta[file]">
                                                <span class="aui-badge text-[10px]"
                                                      :class="item.file_audit_meta[file].execution_status === 'executed_with_parent' ? 'aui-badge-success' : (item.file_audit_meta[file].execution_status === 'orphan_not_executed' ? 'aui-badge-neutral' : 'aui-badge-warning')"
                                                      :title="item.file_audit_meta[file].summary_fr"
                                                      x-text="item.file_audit_meta[file].badge_label"></span>
                                            </template>
                                            <template x-if="item.validated_files_meta && item.validated_files_meta[file]">
                                                <span class="aui-badge aui-badge-success text-[10px]"
                                                      :title="[item.validated_files_meta[file].date, item.validated_files_meta[file].reason].filter(Boolean).join(' · ') || '{{ __('Validé Concepteur') }}'">
                                                    {{ __('Validé Concepteur') }}
                                                </span>
                                            </template>
                                        </div>
                                        <template x-if="item.validated_files_meta && item.validated_files_meta[file] && (item.validated_files_meta[file].date || item.validated_files_meta[file].reason)">
                                            <div class="text-[10px]" style="color: var(--aui-status-success-text);"
                                                 x-text="[item.validated_files_meta[file].date, item.validated_files_meta[file].reason].filter(Boolean).join(' · ')"></div>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-1.5 font-semibold" style="color: var(--aui-text);">
                                <span>Custom Code (Override PHP)</span>
                                <span class="aui-badge aui-badge-info aui-tabular" x-text="item.custom_code_count ?? item.traitement_count ?? 0"></span>
                                <template x-if="item.traitement_all_validated">
                                    <span class="aui-badge aui-badge-success text-[10px]">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <span>{{ __('Validé Concepteur') }}</span>
                                    </span>
                                </template>
                            </div>
                            <template x-if="(item.custom_code_files || item.traitement_files || []).length === 0">
                                <span style="color: var(--aui-text-muted);">{{ __('Natif (aucun override développeur)') }}</span>
                            </template>
                            <ul class="space-y-1" x-show="(item.custom_code_files || item.traitement_files || []).length > 0">
                                <template x-for="file in (item.custom_code_files || item.traitement_files || [])" :key="file">
                                    <li class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <code class="text-[11px] font-mono" style="color: var(--aui-text-secondary);" x-text="file"></code>
                                            <template x-if="item.file_audit_meta && item.file_audit_meta[file]">
                                                <span class="aui-badge text-[10px]"
                                                      :class="item.file_audit_meta[file].execution_status === 'executed_with_parent' ? 'aui-badge-success' : 'aui-badge-warning'"
                                                      :title="item.file_audit_meta[file].summary_fr"
                                                      x-text="item.file_audit_meta[file].badge_label"></span>
                                            </template>
                                            <template x-if="item.validated_files_meta && item.validated_files_meta[file]">
                                                <span class="aui-badge aui-badge-success text-[10px]"
                                                      :title="[item.validated_files_meta[file].date, item.validated_files_meta[file].reason].filter(Boolean).join(' · ') || '{{ __('Validé Concepteur') }}'">
                                                    {{ __('Validé Concepteur') }}
                                                </span>
                                            </template>
                                        </div>
                                        <template x-if="item.validated_files_meta && item.validated_files_meta[file] && (item.validated_files_meta[file].date || item.validated_files_meta[file].reason)">
                                            <div class="text-[10px]" style="color: var(--aui-status-success-text);"
                                                 x-text="[item.validated_files_meta[file].date, item.validated_files_meta[file].reason].filter(Boolean).join(' · ')"></div>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center gap-1.5 font-semibold" style="color: var(--aui-text);">
                                <span>{{ __('Verrous Base retirés') }}</span>
                                <span class="aui-badge aui-tabular" :class="(item.unlocked_base_files || []).length > 0 ? 'aui-badge-danger' : 'aui-badge-success'" x-text="(item.unlocked_base_files || []).length"></span>
                            </div>
                            <template x-if="(item.unlocked_base_files || []).length === 0">
                                <span style="color: var(--aui-status-success-text);">{{ __('Tous les verrous Base sont intacts') }}</span>
                            </template>
                            <ul class="space-y-1" x-show="(item.unlocked_base_files || []).length > 0">
                                <template x-for="file in (item.unlocked_base_files || [])" :key="file">
                                    <li><code class="text-[11px] font-mono" style="color: var(--aui-status-danger-text);" x-text="file"></code></li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eDataField.plural')) }}</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.eDataFields_count ?? 0"></span>
                </div>
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eMetadatum.plural')) }}</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.eMetadata_count ?? 0"></span>
                </div>
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eRelationship.plural')) }} (Source)</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.sourceERelationships_count ?? 0"></span>
                </div>
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-xs font-medium" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::eRelationship.plural')) }} (Cible)</div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="relations.targetERelationships_count ?? 0"></span>
                </div>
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
