{{-- Gapp v3 --}}

@php
    $channel = $channel ?? 'article';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $detailModalConfig = [
        'entity' => 'article',
        'channel' => $channel,
        'titlePrefix' => __('PkgBlog::article.singular'),
        'urls' => [
            'show' => route('articles.show', ['article' => ':id']),
            'destroy' => route('articles.destroy', ['article' => ':id']),
        ],
    ];
@endphp

@section('article-show')
<x-ui.modal
    id="{{ $modalIdPrefix }}-show-modal"
    name="{{ $modalIdPrefix }}-show"
    :title="__('PkgBlog::article.singular')"
    size="lg"
    :flush="true"
>
    <div id="{{ $modalIdPrefix }}-crud-show" x-data='entityDetailModal(@json($detailModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 flex items-center justify-between gap-2">
                        <span class="block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::article.titre')) }}</span>
                        @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
                            <button type="button"
                                    x-show="item.id"
                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                    title="{{ __('Discuter de cet élément') }}"
                                    @click.prevent="window.dispatchEvent(new CustomEvent('gapp:open-discussions', { detail: { channel: channel, context_type: 'Modules\\PkgBlog\\Models\\Article', context_id: item.id, discussable_type: 'Modules\\PkgBlog\\Models\\Article', discussable_id: item.id, aspect: 'titre', title: (item.titre || ('#' + item.id)), open_create: true } }))">
                                <i class="fas fa-comments text-xs"></i>
                            </button>
                        @endif
                    </div>
                    <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                </div>


                <div class="md:col-span-12 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::article.contenu')) }}</span>
                    <div class="text-sm leading-relaxed"
                         style="color: var(--aui-text);"
                         x-html="item.contenu ? item.contenu : '<span style=&quot;color: var(--aui-text-muted)&quot;>—</span>'"></div>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::article.est_publie')) }}</span>
                    <span class="aui-badge aui-badge-dot"
                          :class="item.est_publie ? 'aui-badge-success' : 'aui-badge-neutral'"
                          x-text="item.est_publie ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::article.date_publication')) }}</span>
                    <span class="text-sm" style="color: var(--aui-text);" x-text="item.date_publication || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::categorie.singular')) }}</span>
                    <span class="text-sm font-medium" style="color: var(--aui-text);" x-text="item.categorie_nom || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::article.reference')) }}</span>
                    <span class="aui-badge aui-badge-neutral aui-tabular" x-text="item.reference || '—'"></span>
                </div>


                <div class="md:col-span-6 rounded-lg border p-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <span class="mb-1.5 block text-xs" style="color: var(--aui-text-muted);">{{ ucfirst(__('PkgBlog::tag.plural')) }}</span>
                    <template x-if="(item.tags_items || []).length === 0">
                        <span class="text-sm" style="color: var(--aui-text-muted);">—</span>
                    </template>
                    <div class="flex flex-wrap gap-1.5" x-show="(item.tags_items || []).length > 0">
                        <template x-for="relItem in (item.tags_items || [])" :key="relItem.id">
                            <span class="aui-badge aui-badge-brand" x-text="relItem.nom"></span>
                        </template>
                    </div>
                </div>


            </div>
            @includeIf('PkgBlog::article.custom.slots.show_bottom')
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
                @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
                    <button type="button"
                            class="aui-btn aui-btn-soft"
                            x-show="item.id"
                            @click="window.dispatchEvent(new CustomEvent('gapp:open-discussions', { detail: { channel: channel, context_type: 'Modules\\PkgBlog\\Models\\Article', context_id: item.id, discussable_type: 'Modules\\PkgBlog\\Models\\Article', discussable_id: item.id, title: (item.titre || ('#' + item.id)) } }))">
                        <i class="fas fa-comments"></i>
                        <span>{{ __('Discussions') }}</span>
                    </button>
                @endif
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
            unset($this->sections['article-show']);
        }, $__env, $__env))();
    }
@endphp
