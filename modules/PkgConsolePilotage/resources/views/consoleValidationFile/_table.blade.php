{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'consoleValidationFile';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 7;
@endphp

@section('consoleValidationFile-table')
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
                    <th :class="sortClass('apprenant_nom')" @click="toggleSort('apprenant_nom')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleValidationFile.apprenant_nom')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'apprenant_nom' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>
                        {{ ucfirst(__('PkgConsolePilotage::consoleValidationFile.tache_titre')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgConsolePilotage::consoleValidationFile.priorite')) }}
                    </th>
                    <th :class="sortClass('pairs_eligibles_count')" @click="toggleSort('pairs_eligibles_count')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgConsolePilotage::consoleValidationFile.pairs_eligibles_count')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'pairs_eligibles_count' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-center">
                        {{ ucfirst(__('PkgConsolePilotage::consoleValidationFile.is_over_48h')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('consoleValidationFile-table-tbody')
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
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'apprenant_nom') }"
                            data-gapp-inline-field="apprenant_nom"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'apprenant_nom')">
                            <template x-if="isInlineEditing(item.id, 'apprenant_nom')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-apprenant_nom'"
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
                            <template x-if="!isInlineEditing(item.id, 'apprenant_nom')">
                                @if(view()->exists('PkgConsolePilotage::consoleValidationFile.custom.columns.apprenant_nom'))
                                    @include('PkgConsolePilotage::consoleValidationFile.custom.columns.apprenant_nom')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.apprenant_nom || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'tache_titre') }"
                            data-gapp-inline-field="tache_titre"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'tache_titre')">
                            <template x-if="isInlineEditing(item.id, 'tache_titre')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-tache_titre'"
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
                            <template x-if="!isInlineEditing(item.id, 'tache_titre')">
                                @if(view()->exists('PkgConsolePilotage::consoleValidationFile.custom.columns.tache_titre'))
                                    @include('PkgConsolePilotage::consoleValidationFile.custom.columns.tache_titre')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.tache_titre || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'priorite') }"
                            data-gapp-inline-field="priorite"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'priorite')">
                            <template x-if="isInlineEditing(item.id, 'priorite')">
                                <div class="flex items-center gap-1">
                                    <input type="number"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-priorite'"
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
                            <template x-if="!isInlineEditing(item.id, 'priorite')">
                                @if(view()->exists('PkgConsolePilotage::consoleValidationFile.custom.columns.priorite'))
                                    @include('PkgConsolePilotage::consoleValidationFile.custom.columns.priorite')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.priorite || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'pairs_eligibles_count') }"
                            data-gapp-inline-field="pairs_eligibles_count"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'pairs_eligibles_count')">
                            <template x-if="isInlineEditing(item.id, 'pairs_eligibles_count')">
                                <div class="flex items-center gap-1">
                                    <input type="number"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-pairs_eligibles_count'"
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
                            <template x-if="!isInlineEditing(item.id, 'pairs_eligibles_count')">
                                @if(view()->exists('PkgConsolePilotage::consoleValidationFile.custom.columns.pairs_eligibles_count'))
                                    @include('PkgConsolePilotage::consoleValidationFile.custom.columns.pairs_eligibles_count')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.pairs_eligibles_count || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'is_over_48h') }"
                            data-gapp-inline-field="is_over_48h"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'is_over_48h')">
                            <template x-if="isInlineEditing(item.id, 'is_over_48h')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-is_over_48h'"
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
                            <template x-if="!isInlineEditing(item.id, 'is_over_48h')">
                                @if(view()->exists('PkgConsolePilotage::consoleValidationFile.custom.columns.is_over_48h'))
                                    @include('PkgConsolePilotage::consoleValidationFile.custom.columns.is_over_48h')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.is_over_48h ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.is_over_48h ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('consoleValidationFile-actions-secondary')
                                    @show
                                    @includeIf('PkgConsolePilotage::consoleValidationFile.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['consoleValidationFile-actions-secondary']);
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
                            unset($this->sections['consoleValidationFile-table-tbody']);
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
            unset($this->sections['consoleValidationFile-actions-secondary'], $this->sections['consoleValidationFile-table-tbody'], $this->sections['consoleValidationFile-table']);
        }, $__env, $__env))();
    }
@endphp
