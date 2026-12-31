{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'consoleAbsentsJour';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'consoleAbsentsJour',
        'channel' => $channel,
        'titlePrefix' => __('PkgConsolePilotage::consoleAbsentsJour.singular'),
        'urls' => [
            'show' => route('consoleAbsentsJours.show', ['consoleAbsentsJour' => ':id']),
            'destroy' => route('consoleAbsentsJours.destroy', ['consoleAbsentsJour' => ':id']),
        ],
    ];
@endphp

@section('consoleAbsentsJour-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgConsolePilotage::consoleAbsentsJour.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.code_seance')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.code_seance || '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.groupe_nom')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.groupe_nom || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.est_cloturee')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.est_cloturee ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.est_cloturee ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.absents_count')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.absents_count ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.non_valides_count')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.non_valides_count ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgConsolePilotage::consoleAbsentsJour.priority_score')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.priority_score ?? '—'"></strong>
                </div>


            </div>
            @includeIf('PkgConsolePilotage::consoleAbsentsJour.custom.slots.show_bottom')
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
            unset($this->sections['consoleAbsentsJour-show']);
        }, $__env, $__env))();
    }
@endphp
