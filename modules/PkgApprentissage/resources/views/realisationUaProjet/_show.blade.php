{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'realisationUaProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'realisationUaProjet',
        'channel' => $channel,
        'titlePrefix' => __('PkgApprentissage::realisationUaProjet.singular'),
        'urls' => [
            'show' => route('realisationUaProjets.show', ['realisationUaProjet' => ':id']),
            'destroy' => route('realisationUaProjets.destroy', ['realisationUaProjet' => ':id']),
        ],
    ];
@endphp

@section('realisationUaProjet-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgApprentissage::realisationUaProjet.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.realisationTache_id || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUa.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.realisationUa_id || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.note')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.note ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.bareme')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.bareme ?? '—'"></strong>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.remarque_formateur')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.remarque_formateur ? item.remarque_formateur : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.date_debut')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_debut || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.date_fin')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_fin || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgApprentissage::realisationUaProjet.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


            </div>
            @includeIf('PkgApprentissage::realisationUaProjet.custom.slots.show_bottom')
        </div>

        <div class="aui-modal-footer justify-between">
            <div class="flex items-center gap-2">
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
            unset($this->sections['realisationUaProjet-show']);
        }, $__env, $__env))();
    }
@endphp
