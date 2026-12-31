{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'consoleActiviteSeance';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'consoleActiviteSeance',
        'channel' => $channel,
        'titlePrefix' => __('PkgConsolePilotage::consoleActiviteSeance.singular'),
        'urls' => [
            'show' => route('consoleActiviteSeances.show', ['consoleActiviteSeance' => ':id']),
            'destroy' => route('consoleActiviteSeances.destroy', ['consoleActiviteSeance' => ':id']),
        ],
    ];
@endphp

@section('consoleActiviteSeance-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgConsolePilotage::consoleActiviteSeance.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.apprenant_nom')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.apprenant_nom || '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.parcours_code')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.parcours_code || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.tache_titre')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.tache_titre || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.statut_code')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.statut_code || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.priority_score')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.priority_score ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleActiviteSeance.is_urgent')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_urgent ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_urgent ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


            </div>
            @includeIf('PkgConsolePilotage::consoleActiviteSeance.custom.slots.show_bottom')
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
            unset($this->sections['consoleActiviteSeance-show']);
        }, $__env, $__env))();
    }
@endphp
