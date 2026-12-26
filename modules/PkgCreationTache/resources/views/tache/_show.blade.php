{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'tache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'tache',
        'channel' => $channel,
        'titlePrefix' => __('PkgCreationTache::tache.singular'),
        'urls' => [
            'show' => route('taches.show', ['tache' => ':id']),
            'destroy' => route('taches.destroy', ['tache' => ':id']),
        ],
    ];
@endphp

@section('tache-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgCreationTache::tache.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Informations Principales') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.titre')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.description')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.description ? item.description : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-graduation-cap"></i>
                <span>{{ __('Pédagogie') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::phaseProjet.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.phaseProjet_nom || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.is_live_coding_task')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_live_coding_task ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_live_coding_task ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-graduation-cap"></i>
                <span>{{ __('Évaluation') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}</span>
                    <template x-if="(item.livrables_items || []).length === 0">
                        <span class="text-sm" style="color: var(--aui-text-muted);">—</span>
                    </template>
                    <div class="flex flex-wrap gap-1.5" x-show="(item.livrables_items || []).length > 0">
                        <template x-for="relItem in (item.livrables_items || [])" :key="relItem.id">
                            <span class="aui-badge aui-badge-brand" x-text="relItem.titre"></span>
                        </template>
                    </div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::mobilisationUa.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.mobilisationUa_id || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::projet.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.projetOrigineNote_titre || '—'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-calendar-alt"></i>
                <span>{{ __('Planification') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationProjet::equipeProjet.singular')) }}</span>
                    <span class="inline-flex items-center text-sm font-medium"
                          style="color: var(--aui-text);"
                          :style="item.equipeProjet_color ? { borderLeft: '3px solid ' + item.equipeProjet_color, paddingLeft: '0.5rem' } : {}"
                          x-text="item.equipeProjet_nom || '—'"></span>
                </div>


            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgCreationTache::tache.seuil_live_coding')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.seuil_live_coding ?? '—'"></strong>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::tacheAffectation.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.tacheAffectations_count ?? 0"></span>
                </div>

                <template x-if="(relations.tacheAffectations_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::tacheAffectation.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="tacheAffectation in relations.tacheAffectations_preview" :key="tacheAffectation.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="tacheAffectation.id || ('#' + tacheAffectation.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.realisationTaches_count ?? 0"></span>
                </div>

                <template x-if="(relations.realisationTaches_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgRealisationTache::realisationTache.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="realisationTache in relations.realisationTaches_preview" :key="realisationTache.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="realisationTache.id || ('#' + realisationTache.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="realisationTache.is_live_coding ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="realisationTache.is_live_coding ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
            unset($this->sections['tache-show']);
        }, $__env, $__env))();
    }
@endphp
