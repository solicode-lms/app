@extends('PkgQcm::realisationQcm._show')

@section('realisationQcm-show')
@php
    $channel = $channel ?? 'realisationQcm';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'realisationQcm',
        'channel' => $channel,
        'titlePrefix' => __('PkgQcm::realisationQcm.singular'),
        'urls' => [
            'show' => route('realisationQcms.show', ['realisationQcm' => ':id']),
            'destroy' => route('realisationQcms.destroy', ['realisationQcm' => ':id']),
        ],
    ];
@endphp

<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgQcm::realisationQcm.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::realisationQcm.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::affectationQcmProjet.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.affectation_label || item.affectationQcmProjet_id || '—'"></span>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::qcm.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.qcm_titre || '—'"></span>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::apprenant.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.apprenant_nom_complet || item.apprenant_nom || '—'"></span>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::etatRealisationQcm.singular')) }}</span>
                    <span class="inline-flex items-center text-sm font-medium"
                          style="color: var(--aui-text);"
                          :style="item.etatRealisationQcm_color ? { borderLeft: '3px solid ' + item.etatRealisationQcm_color, paddingLeft: '0.5rem' } : {}"
                          x-text="item.etatRealisationQcm_titre || '—'"></span>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::realisationQcm.note_obtenu')) }}</span>
                    <div class="flex flex-wrap items-baseline gap-1.5 aui-tabular">
                        <strong class="text-sm"
                                style="color: var(--aui-text);"
                                x-text="item.note_obtenu !== null && item.note_obtenu !== undefined && item.note_obtenu !== '' ? Number(item.note_obtenu).toFixed(2) : '—'"></strong>
                        <template x-if="item.note_obtenu !== null && item.note_obtenu !== undefined && item.note_obtenu !== '' && Number(item.note_bareme || 0) > 0">
                            <span class="text-xs" style="color: var(--aui-text-muted);" x-text="'/ ' + Number(item.note_bareme).toFixed(0)"></span>
                        </template>
                        <template x-if="item.note_obtenu !== null && item.note_obtenu !== undefined && item.note_obtenu !== '' && Number(item.note_bareme || 0) <= 0">
                            <span class="aui-badge aui-badge-neutral text-[10px]">{{ __('Historique') }}</span>
                        </template>
                    </div>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::realisationQcm.date_debut')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_debut || '—'"></span>
                </div>

                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::realisationQcm.date_soumission')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_soumission || '—'"></span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgQcm::reponseQcm.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.reponseQcms_count ?? 0"></span>
                </div>

                <template x-if="(relations.reponseQcms_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgQcm::reponseQcm.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="reponseQcm in relations.reponseQcms_preview" :key="reponseQcm.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="reponseQcm.id || ('#' + reponseQcm.id)"></strong>
                                        <template x-for="relLabel in (reponseQcm.propositionReponses || [])" :key="relLabel">
                                            <span class="aui-badge aui-badge-neutral" x-text="relLabel"></span>
                                        </template>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <button type="button"
                        class="aui-btn aui-btn-danger-soft"
                        x-show="permissionsByItem.delete"
                        @click="deleteCurrent()">
                    <i class="fas fa-trash-alt"></i>
                    <span>{{ __('Core::msg.delete') }}</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="aui-btn aui-btn-secondary" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Core::msg.cancel') }}</span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary"
                        x-show="permissionsByItem.update"
                        @click="editCurrent()">
                    <i class="fas fa-pen"></i>
                    <span>{{ __('Core::msg.edit') }}</span>
                </button>
            </div>
        </div>
    </div>
</x-ui.modal>
@endsection
