{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'user';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 5;
@endphp

@section('user-table')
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
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgAutorisation::user.name')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'name' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('email')" @click="toggleSort('email')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgAutorisation::user.email')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'email' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>
                        {{ ucfirst(__('PkgAutorisation::role.plural')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('user-table-tbody')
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
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'name') }"
                            data-gapp-inline-field="name"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'name')">
                            <template x-if="isInlineEditing(item.id, 'name')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-name'"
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
                            <template x-if="!isInlineEditing(item.id, 'name')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.name || '—'"></span>
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'email') }"
                            data-gapp-inline-field="email"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'email')">
                            <template x-if="isInlineEditing(item.id, 'email')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-email'"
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
                            <template x-if="!isInlineEditing(item.id, 'email')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.email || '—'"></span>
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                <template x-if="(item.roles_items || []).length === 0">
                                    <span style="color: var(--aui-text-muted);">—</span>
                                </template>
                                <div class="flex flex-wrap gap-1" x-show="(item.roles_items || []).length > 0">
                                    <template x-for="sub in (item.roles_items || [])" :key="sub.id">
                                        <span class="aui-badge aui-badge-brand" x-text="sub.name"></span>
                                    </template>
                                </div>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('user-actions-secondary')
                                    <template x-if="permissions.initPassword">
                                        <button type="button"
                                                title="Initialiser le mot de passe"
                                                class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary"
                                                @click.prevent="window.dispatchEvent(new CustomEvent('user:init-password', { detail: { user: item, channel: '{{ $channel ?? $channelSlug ?? 'user' }}' } }))">
                                            <i class="fas fa-unlock-alt"></i>
                                        </button>
                                    </template>
                                    @if(auth()->user()?->hasAnyRole(['root']))
                                    <template x-if="permissions.impersonate && !item.is_root && Number(item.id) !== {{ (int) (auth()->id() ?? 0) }}">
                                        <button type="button"
                                                title="Lien temporaire (20 s)"
                                                class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary"
                                                style="color: var(--aui-status-warning-text);"
                                                @click.prevent="window.dispatchEvent(new CustomEvent('user:open-impersonation', { detail: { user: item } }))">
                                            <i class="fas fa-user-secret"></i>
                                        </button>
                                    </template>
                                    @endif
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['user-actions-secondary']);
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
                            unset($this->sections['user-table-tbody']);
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
            unset($this->sections['user-actions-secondary'], $this->sections['user-table-tbody'], $this->sections['user-table']);
        }, $__env, $__env))();
    }
@endphp
