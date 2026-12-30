{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'workflowValidationSession';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'workflowValidationSession',
        'channel' => $channel,
        'titlePrefix' => __('PkgSessions::workflowValidationSession.singular'),
        'urls' => [
            'show' => route('workflowValidationSessions.show', ['workflowValidationSession' => ':id']),
            'destroy' => route('workflowValidationSessions.destroy', ['workflowValidationSession' => ':id']),
        ],
    ];
@endphp

@section('workflowValidationSession-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgSessions::workflowValidationSession.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.ordre')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.ordre ?? '—'"></strong>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.code')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.code || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.titre')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.cible')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.cible || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.roles_autorises')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.roles_autorises || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.is_obligatoire_affectation')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_obligatoire_affectation ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_obligatoire_affectation ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.statut_proposition')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.statut_proposition || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.is_active')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.is_active ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.is_active ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.proposeParUser_name || '—'"></span>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.description')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.description ? item.description : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::workflowValidationSession.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::chapitreValidation.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.chapitreValidations_count ?? 0"></span>
                </div>

                <template x-if="(relations.chapitreValidations_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgSessions::chapitreValidation.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="chapitreValidation in relations.chapitreValidations_preview" :key="chapitreValidation.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="chapitreValidation.reference || ('#' + chapitreValidation.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgSessions::sessionValidation.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.sessionValidations_count ?? 0"></span>
                </div>

                <template x-if="(relations.sessionValidations_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgSessions::sessionValidation.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="sessionValidation in relations.sessionValidations_preview" :key="sessionValidation.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="sessionValidation.reference || ('#' + sessionValidation.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
            @includeIf('PkgSessions::workflowValidationSession.custom.slots.show_bottom')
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
            unset($this->sections['workflowValidationSession-show']);
        }, $__env, $__env))();
    }
@endphp
