{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'suiviAccompagnement';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'suiviAccompagnement',
        'channel' => $channel,
        'titlePrefix' => __('PkgTableauBord::suiviAccompagnement.singular'),
        'urls' => [
            'show' => route('suiviAccompagnements.show', ['suiviAccompagnement' => ':id']),
            'destroy' => route('suiviAccompagnements.destroy', ['suiviAccompagnement' => ':id']),
        ],
    ];
@endphp

@section('suiviAccompagnement-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgTableauBord::suiviAccompagnement.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Cible') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.realisationTache_id || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgFormation::formateur.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.formateur_nom || '—'"></span>
                </div>


            </div>
            <h5 class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Accompagnement') }}</span>
            </h5>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.type_remediation || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.est_traite ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.traite_le')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.traite_le || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.diagnostic')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.diagnostic ? item.diagnostic : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.constat_accompagnement')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.constat_accompagnement ? item.constat_accompagnement : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_resolu')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.est_resolu ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.est_resolu ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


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
            unset($this->sections['suiviAccompagnement-show']);
        }, $__env, $__env))();
    }
@endphp
