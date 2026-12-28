{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'gappEntity';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'gappEntity',
        'channel' => $channel,
        'titlePrefix' => __('PkgGapp::gappEntity.singular'),
        'urls' => [
            'show' => route('gappEntities.show', ['gappEntity' => ':id']),
            'destroy' => route('gappEntities.destroy', ['gappEntity' => ':id']),
        ],
    ];
@endphp

@section('gappEntity-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgGapp::gappEntity.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappPackage.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.gappPackage_name || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.icon')) }}</span>
                    <i :class="item.icon" style="color: var(--aui-brand);"></i>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.name')) }}</span>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.name || '—'"></strong>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.table_name')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.table_name || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.package_name')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.package_name || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.generation')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.generation || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.storage_driver')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.storage_driver || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.gapp_version')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.gapp_version || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.custom_status')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.custom_status || '—'"></span>
                </div>


                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.directives_count')) }}</span>
                    <strong class="aui-tabular text-sm" style="color: var(--aui-text);" x-text="item.directives_count ?? '—'"></strong>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappEntity.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappAttribute.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.gappAttributes_count ?? 0"></span>
                </div>

                <template x-if="(relations.gappAttributes_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgGapp::gappAttribute.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="gappAttribute in relations.gappAttributes_preview" :key="gappAttribute.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="gappAttribute.name || ('#' + gappAttribute.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="gappAttribute.table_visible ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="gappAttribute.table_visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappRelation.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.gappRelations_count ?? 0"></span>
                </div>

                <template x-if="(relations.gappRelations_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgGapp::gappRelation.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="gappRelation in relations.gappRelations_preview" :key="gappRelation.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="gappRelation.key || ('#' + gappRelation.id)"></strong>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div class="md:col-span-4 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgGapp::gappAppliedDirective.plural')) }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="relations.gappAppliedDirectives_count ?? 0"></span>
                </div>

                <template x-if="(relations.gappAppliedDirectives_preview || []).length > 0">
                    <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <span class="mb-2 block text-xs font-medium" style="color: var(--aui-text-muted);">
                            {{ ucfirst(__('PkgGapp::gappAppliedDirective.plural')) }} ({{ __('aperçu') }})
                        </span>
                        <ul class="divide-y" style="border-color: var(--aui-border);">
                            <template x-for="gappAppliedDirective in relations.gappAppliedDirectives_preview" :key="gappAppliedDirective.id">
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong style="color: var(--aui-text);" x-text="gappAppliedDirective.reference || ('#' + gappAppliedDirective.id)"></strong>
                                    </div>
                                    <span class="aui-badge aui-badge-dot shrink-0"
                                          :class="gappAppliedDirective.is_implemented ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="gappAppliedDirective.is_implemented ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
            @includeIf('PkgGapp::gappEntity.custom.slots.show_bottom')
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
            unset($this->sections['gappEntity-show']);
        }, $__env, $__env))();
    }
@endphp
