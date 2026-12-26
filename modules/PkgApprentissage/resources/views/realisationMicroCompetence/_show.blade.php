{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationMicroCompetence';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'realisationMicroCompetence',
        'channel' => $channel,
        'titlePrefix' => __('PkgApprentissage::realisationMicroCompetence.singular'),
        'urls' => [
            'show' => route('realisationMicroCompetences.show', ['realisationMicroCompetence' => ':id']),
            'destroy' => route('realisationMicroCompetences.destroy', ['realisationMicroCompetence' => ':id']),
        ],
    ];
@endphp

@section('realisationMicroCompetence-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgApprentissage::realisationMicroCompetence.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCompetences::microCompetence.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.microCompetence_titre || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.progression_cache')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.progression_cache ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.note_cache')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.note_cache ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.bareme_non_evalue_cache')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.bareme_non_evalue_cache ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.date_debut')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_debut || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.dernier_update')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.dernier_update || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.lien_livrable')) }}</span>
                    <template x-if="item.lien_livrable">
                        <a :href="item.lien_livrable" target="_blank" class="aui-btn aui-btn-soft aui-btn-xs">
                            <i class="fas fa-external-link-alt"></i>
                            <span>{{ __('Ouvrir le lien') }}</span>
                        </a>
                    </template>
                    <template x-if="!item.lien_livrable">
                        <span class="text-sm" style="color: var(--aui-text-muted);">—</span>
                    </template>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationMicroCompetence.pourcentage_non_valide_cache')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.pourcentage_non_valide_cache ?? '—'"></strong>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUa.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationUas_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationUas_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgApprentissage::realisationUa.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationUa in relations.realisationUas_preview" :key="realisationUa.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationUa.id || ('#' + realisationUa.id)"></strong>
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
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationMicroCompetence-show']);
        }, $__env, $__env))();
    }
@endphp
