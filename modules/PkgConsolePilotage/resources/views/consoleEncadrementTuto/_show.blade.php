{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'consoleEncadrementTuto';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'consoleEncadrementTuto',
        'channel' => $channel,
        'titlePrefix' => __('PkgConsolePilotage::consoleEncadrementTuto.singular'),
        'urls' => [
            'show' => route('consoleEncadrementTutos.show', ['consoleEncadrementTuto' => ':id']),
            'destroy' => route('consoleEncadrementTutos.destroy', ['consoleEncadrementTuto' => ':id']),
        ],
    ];
@endphp

@section('consoleEncadrementTuto-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgConsolePilotage::consoleEncadrementTuto.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.apprenant_nom')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.apprenant_nom || '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.etat_code')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.etat_code || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.tache_titre')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.tache_titre || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.date_debut_label')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_debut_label || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleEncadrementTuto.priority_score')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.priority_score ?? '—'"></strong>
                </div>


            </div>
            @includeIf('PkgConsolePilotage::consoleEncadrementTuto.custom.slots.show_bottom')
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
            unset($this->sections['consoleEncadrementTuto-show']);
        }, $__env, $__env))();
    }
@endphp
