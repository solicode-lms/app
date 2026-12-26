{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'emploiTemp';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'emploiTemp',
        'channel' => $channel,
        'titlePrefix' => __('PkgAbsences::emploiTemp.singular'),
        'urls' => [
            'show' => route('emploiTemps.show', ['emploiTemp' => ':id']),
            'destroy' => route('emploiTemps.destroy', ['emploiTemp' => ':id']),
        ],
    ];
@endphp

@section('emploiTemp-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgAbsences::emploiTemp.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.titre')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.date_debut')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_debut || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.date_fin')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_fin || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::formateur.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.formateur_nom || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.anneeFormation_titre || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.remarque')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.remarque ? item.remarque : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.est_actif')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.est_actif ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.est_actif ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.gestion_automatique_absence')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.gestion_automatique_absence ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.gestion_automatique_absence ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seancePlanning.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.emploiTempsIdSeancePlannings_count ?? 0"></span>
                </div>

                <template x-if="(relations.emploiTempsIdSeancePlannings_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgAbsences::seancePlanning.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="seancePlanning in relations.emploiTempsIdSeancePlannings_preview" :key="seancePlanning.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="seancePlanning.id || ('#' + seancePlanning.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="seancePlanning.jour_semaine ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="seancePlanning.jour_semaine ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
            unset($this->sections['emploiTemp-show']);
        }, $__env, $__env))();
    }
@endphp
