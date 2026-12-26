{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'seancePlanning';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'seancePlanning',
        'channel' => $channel,
        'titlePrefix' => __('PkgAbsences::seancePlanning.singular'),
        'urls' => [
            'show' => route('seancePlannings.show', ['seancePlanning' => ':id']),
            'destroy' => route('seancePlannings.destroy', ['seancePlanning' => ':id']),
        ],
    ];
@endphp

@section('seancePlanning-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgAbsences::seancePlanning.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seancePlanning.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::emploiTemp.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.emploiTemps_titre || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.groupe_code || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seancePlanning.jour_semaine')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.jour_semaine ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.jour_semaine ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seancePlanning.code_seance')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.code_seance || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seancePlanning.est_confirmee')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.est_confirmee ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.est_confirmee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seancePlanning.remarque')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.remarque ? item.remarque : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAbsences::seanceFormation.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.seanceFormations_count ?? 0"></span>
                </div>

                <template x-if="(relations.seanceFormations_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgAbsences::seanceFormation.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="seanceFormation in relations.seanceFormations_preview" :key="seanceFormation.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="seanceFormation.id || ('#' + seanceFormation.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="seanceFormation.est_cloturee ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="seanceFormation.est_cloturee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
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
            unset($this->sections['seancePlanning-show']);
        }, $__env, $__env))();
    }
@endphp
