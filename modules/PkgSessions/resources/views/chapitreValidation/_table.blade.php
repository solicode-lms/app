{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'chapitreValidation';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 3;
    if (!in_array('chapitre_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('workflow_validation_session_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('user_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('formateur_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('chapitreValidation-table')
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
                    @if(!in_array('chapitre_id', $lockedFields ?? [], true))
                    <th :class="sortClass('chapitre_id')" @click="toggleSort('chapitre_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'chapitre_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('workflow_validation_session_id', $lockedFields ?? [], true))
                    <th :class="sortClass('workflow_validation_session_id')" @click="toggleSort('workflow_validation_session_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgSessions::workflowValidationSession.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'workflow_validation_session_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('user_id', $lockedFields ?? [], true))
                    <th :class="sortClass('user_id')" @click="toggleSort('user_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'user_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('formateur_id', $lockedFields ?? [], true))
                    <th>
                        {{ ucfirst(__('PkgFormation::formateur.singular')) }}
                    </th>
                    @endif
                    <th :class="sortClass('validated_at')" @click="toggleSort('validated_at')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgSessions::chapitreValidation.validated_at')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'validated_at' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('chapitreValidation-table-tbody')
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

                        @if(!in_array('chapitre_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'chapitre_id') }"
                            data-gapp-inline-field="chapitre_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'chapitre_id')">
                            <template x-if="isInlineEditing(item.id, 'chapitre_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-chapitre_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'chapitre_id')">
                                @if(view()->exists('PkgSessions::chapitreValidation.custom.columns.chapitre_id'))
                                    @include('PkgSessions::chapitreValidation.custom.columns.chapitre_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.chapitre_toString || item.chapitre_code)" x-text="item.chapitre_toString || item.chapitre_code"></span>
                                <span x-show="!(item.chapitre_toString || item.chapitre_code)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        @if(!in_array('workflow_validation_session_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'workflow_validation_session_id') }"
                            data-gapp-inline-field="workflow_validation_session_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'workflow_validation_session_id')">
                            <template x-if="isInlineEditing(item.id, 'workflow_validation_session_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-workflow_validation_session_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'workflow_validation_session_id')">
                                @if(view()->exists('PkgSessions::chapitreValidation.custom.columns.workflow_validation_session_id'))
                                    @include('PkgSessions::chapitreValidation.custom.columns.workflow_validation_session_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.workflowValidationSession_toString || item.workflowValidationSession_titre)" x-text="item.workflowValidationSession_toString || item.workflowValidationSession_titre"></span>
                                <span x-show="!(item.workflowValidationSession_toString || item.workflowValidationSession_titre)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        @if(!in_array('user_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'user_id') }"
                            data-gapp-inline-field="user_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'user_id')">
                            <template x-if="isInlineEditing(item.id, 'user_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-user_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'user_id')">
                                @if(view()->exists('PkgSessions::chapitreValidation.custom.columns.user_id'))
                                    @include('PkgSessions::chapitreValidation.custom.columns.user_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.user_toString || item.user_name)" x-text="item.user_toString || item.user_name"></span>
                                <span x-show="!(item.user_toString || item.user_name)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        @if(!in_array('formateur_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'formateur_id') }"
                            data-gapp-inline-field="formateur_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'formateur_id')">
                            <template x-if="isInlineEditing(item.id, 'formateur_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-formateur_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'formateur_id')">
                                @if(view()->exists('PkgSessions::chapitreValidation.custom.columns.formateur_id'))
                                    @include('PkgSessions::chapitreValidation.custom.columns.formateur_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.formateur_toString || item.formateur_nom)" x-text="item.formateur_toString || item.formateur_nom"></span>
                                <span x-show="!(item.formateur_toString || item.formateur_nom)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'validated_at') }"
                            data-gapp-inline-field="validated_at"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'validated_at')">
                            <template x-if="isInlineEditing(item.id, 'validated_at')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           placeholder="YYYY-MM-DD"
                                           :data-gapp-inline-input="item.id + '-validated_at'"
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
                            <template x-if="!isInlineEditing(item.id, 'validated_at')">
                                @if(view()->exists('PkgSessions::chapitreValidation.custom.columns.validated_at'))
                                    @include('PkgSessions::chapitreValidation.custom.columns.validated_at')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.validated_at || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('chapitreValidation-actions-secondary')
                                    @show
                                    @includeIf('PkgSessions::chapitreValidation.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['chapitreValidation-actions-secondary']);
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
                            unset($this->sections['chapitreValidation-table-tbody']);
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
            unset($this->sections['chapitreValidation-actions-secondary'], $this->sections['chapitreValidation-table-tbody'], $this->sections['chapitreValidation-table']);
        }, $__env, $__env))();
    }
@endphp
