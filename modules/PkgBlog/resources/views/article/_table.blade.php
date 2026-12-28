{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'article';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 5;
    if (!in_array('categorie_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('article-table')
<div id="{{ $channelSlug }}-data-container" class="data-container relative">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input
                                type="checkbox"
                                class="aui-checkbox check-all"
                                :checked="isAllSelected"
                                @change="toggleAll()"
                                title="{{ __('Tout sélectionner') }}"
                            >
                        </template>
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('Article') }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'titre' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>
                        {{ ucfirst(__('PkgBlog::article.contenu')) }}
                    </th>
                    <th class="text-center" :class="sortClass('est_publie')" @click="toggleSort('est_publie')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgBlog::article.est_publie')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'est_publie' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @if(!in_array('categorie_id', $lockedFields ?? [], true))
                    <th :class="sortClass('categorie_id')" @click="toggleSort('categorie_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgBlog::categorie.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'categorie_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('article-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $visibleColCount }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
                            <i class="fas fa-inbox mb-2 block text-xl opacity-60"></i>
                            <span class="text-sm">{{ __('Aucun enregistrement trouvé.') }}</span>
                            <template x-if="hasActiveFilters">
                                <div class="mt-3">
                                    <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="resetFilters()">
                                        <i class="fas fa-undo"></i>
                                        <span>{{ __('Réinitialiser les filtres') }}</span>
                                    </button>
                                </div>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-for="item in items" :key="item.id">
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
                        <td class="text-center">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input
                                    type="checkbox"
                                    class="aui-checkbox row-checkbox"
                                    :value="item.id"
                                    x-model.number="selectedIds"
                                >
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'titre') }"
                            data-gapp-inline-field="titre"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'titre')">
                            <template x-if="isInlineEditing(item.id, 'titre')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-titre'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-icon-sm"
                                            @click="commitInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.save') }}">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'titre')">
                                @if(view()->exists('PkgBlog::article.custom.columns.article'))
                                    @include('PkgBlog::article.custom.columns.article')
                                @else
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-semibold" style="color: var(--aui-text);" x-text="item.titre || '—'"></span>
                                        <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.date_publication" x-text="item.date_publication || '—'"></span>
                                    </div>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'contenu') }"
                            data-gapp-inline-field="contenu"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'contenu')">
                            <template x-if="isInlineEditing(item.id, 'contenu')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-contenu'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-icon-sm"
                                            @click="commitInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.save') }}">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'contenu')">
                                @if(view()->exists('PkgBlog::article.custom.columns.contenu'))
                                    @include('PkgBlog::article.custom.columns.contenu')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.contenu || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'est_publie') }"
                            data-gapp-inline-field="est_publie"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'est_publie')">
                            <template x-if="isInlineEditing(item.id, 'est_publie')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-est_publie'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="inlineEdit.value ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = true; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Oui') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="!inlineEdit.value ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = false; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Non') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'est_publie')">
                                @if(view()->exists('PkgBlog::article.custom.columns.est_publie'))
                                    @include('PkgBlog::article.custom.columns.est_publie')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.est_publie ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.est_publie ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        @if(!in_array('categorie_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'categorie_id') }"
                            data-gapp-inline-field="categorie_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'categorie_id')">
                            <template x-if="isInlineEditing(item.id, 'categorie_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-categorie_id'"
                                            x-model="inlineEdit.value"
                                            :disabled="inlineEdit.saving"
                                            @change="commitInlineEdit()"
                                            @keydown.escape.prevent="cancelInlineEdit()">
                                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                                        </template>
                                    </select>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'categorie_id')">
                                @if(view()->exists('PkgBlog::article.custom.columns.categorie_id'))
                                    @include('PkgBlog::article.custom.columns.categorie_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.categorie_toString || item.categorie_nom)" x-text="item.categorie_toString || item.categorie_nom"></span>
                                <span x-show="!(item.categorie_toString || item.categorie_nom)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('article-actions-secondary')
                                    @show
                                    @includeIf('PkgBlog::article.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['article-actions-secondary']);
                                            }, $__env, $__env))();
                                        }
                                    @endphp
                                </div>
                                <div class="flex items-center gap-1">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                                           @click.prevent="openEdit(item)"
                                           class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                           title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                    </template>

                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)"
                                           @click.prevent="openShow(item)"
                                           class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                           title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </template>

                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button"
                                                @click="deleteItem(item)"
                                                class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                title="{{ __('Core::msg.delete') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
                @show
                @php
                    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                        (\Closure::bind(function () {
                            unset($this->sections['article-table-tbody']);
                        }, $__env, $__env))();
                    }
                @endphp
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-col sm:flex-row">
        <div class="flex items-center gap-2 text-xs" style="color: var(--aui-text-muted);">
            <span>{{ __('Afficher') }}</span>
            <select class="aui-select aui-select-sm w-auto"
                    :value="perPage"
                    @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span class="aui-tabular">
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span>
                {{ __('sur') }}
                <strong style="color: var(--aui-text);" x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="flex items-center gap-1">
                <li>
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs"
                            :disabled="(meta.current_page || 1) <= 1"
                            @click="goToPage((meta.current_page || 1) - 1)">
                        &laquo;
                    </button>
                </li>

                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li>
                        <button type="button"
                                class="aui-btn aui-btn-xs aui-tabular"
                                :class="p === meta.current_page ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                :disabled="p === '...'"
                                @click="goToPage(p)"
                                x-text="p"></button>
                    </li>
                </template>

                <li>
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs"
                            :disabled="(meta.current_page || 1) >= (meta.last_page || 1)"
                            @click="goToPage((meta.current_page || 1) + 1)">
                        &raquo;
                    </button>
                </li>
            </ul>
        </nav>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['article-actions-secondary'], $this->sections['article-table-tbody'], $this->sections['article-table']);
        }, $__env, $__env))();
    }
@endphp
