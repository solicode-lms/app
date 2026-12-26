@extends('PkgApprentissage::realisationModule._table')

@section('realisationModule-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ ($isMany ?? false) ? 4 : 5 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'realisationModule' }}-row-' + item.id"
        :data-id="item.id"
        :style="item.has_missing_evaluations ? 'background-color: var(--aui-status-danger-soft);' : ''">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input type="checkbox"
                       class="aui-checkbox row-checkbox"
                       :value="item.id"
                       x-model.number="selectedIds">
            </template>
        </td>

        @if(!($isMany ?? false))
        <td class="max-w-md whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'module_id') }"
            data-gapp-inline-field="module_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'module_id')">
            <template x-if="isInlineEditing(item.id, 'module_id')">
                <div class="flex items-center gap-1">
                    <select class="aui-select aui-select-sm flex-1"
                            :data-gapp-inline-input="item.id + '-module_id'"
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
            <template x-if="!isInlineEditing(item.id, 'module_id')">
                <div class="space-y-1">
                    <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.module_label || item.module_code || '—'"></div>
                    <p class="text-xs leading-relaxed"
                       style="color: var(--aui-text-secondary);"
                       x-show="item.lecture_pedagogique"
                       x-text="item.lecture_pedagogique"></p>
                    <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
                        <i class="fas fa-user text-[10px]"></i>
                        <span>{{ __('Apprenant') }} :</span>
                        <strong style="color: var(--aui-text-secondary);" x-text="item.apprenant_label || item.apprenant_nom || '—'"></strong>
                    </div>
                </div>
            </template>
        </td>
        @endif

        <td class="min-w-[220px] whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'progression_cache') }"
            data-gapp-inline-field="progression_cache"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'progression_cache')">
            <template x-if="isInlineEditing(item.id, 'progression_cache')">
                <div class="flex items-center gap-1">
                    <input type="number"
                           class="aui-input aui-input-sm flex-1"
                           :data-gapp-inline-input="item.id + '-progression_cache'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'progression_cache')">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="aui-badge"
                              :style="'background-color:' + (item.etat_color || '#6c757d') + '; color: #ffffff;'"
                              x-text="item.etat_nom || '—'"></span>
                        <template x-if="Number(item.bareme_non_evalue_cache || 0) > 0">
                            <span class="aui-badge aui-badge-warning aui-tabular" title="{{ __('En attente d\'évaluation') }}">
                                <i class="fas fa-hourglass-half"></i>
                                <span x-text="'À évaluer : ' + item.bareme_non_evalue_cache + ' Pts'"></span>
                            </span>
                        </template>
                    </div>

                    <x-ui.progression-segments />

                    <div class="flex flex-wrap items-center gap-3 text-[11px]" style="color: var(--aui-text-muted);">
                        <template x-if="item.taux_rythme_cache">
                            <span class="inline-flex items-center gap-1 aui-tabular" :title="item.lecture_pedagogique || ''">
                                <i class="fas"
                                   :class="Number(item.taux_rythme_cache) < 20 ? 'fa-bed' : (Number(item.taux_rythme_cache) < 40 ? 'fa-walking' : (Number(item.taux_rythme_cache) < 60 ? 'fa-running' : (Number(item.taux_rythme_cache) < 80 ? 'fa-biking' : 'fa-rocket')))"></i>
                                <span x-text="'Rythme : ' + item.taux_rythme_cache + ' %'"></span>
                            </span>
                        </template>
                        <template x-if="item.dernier_update_human">
                            <span class="inline-flex items-center gap-1">
                                <i class="fas fa-history text-[10px]"></i>
                                <span x-text="item.dernier_update_human"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </template>
        </td>

        <td class="whitespace-nowrap"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'note_cache') }"
            data-gapp-inline-field="note_cache"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'note_cache')">
            <template x-if="isInlineEditing(item.id, 'note_cache')">
                <div class="flex items-center gap-1">
                    <input type="number"
                           class="aui-input aui-input-sm flex-1"
                           :data-gapp-inline-input="item.id + '-note_cache'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'note_cache')">
                <div>
                    <template x-if="Number(item.bareme_cache_num || 0) > 0">
                        <div class="flex flex-col items-center gap-1 aui-tabular">
                            <span class="aui-badge aui-badge-soft" title="{{ __('Note originale') }}" x-text="(item.note_cache ?? 0) + ' / ' + item.bareme_cache"></span>
                            <span class="aui-badge aui-badge-info" title="{{ __('Note sur 40') }}" x-text="(item.note_sur_40 ?? 0) + ' / 40'"></span>
                            <span class="text-xs font-semibold"
                                  :style="'color:' + (Number(item.note_pourcentage || 0) >= 75 ? 'var(--aui-status-success-text)' : (Number(item.note_pourcentage || 0) >= 50 ? 'var(--aui-status-warning-text)' : 'var(--aui-status-danger-text)'))"
                                  x-text="(item.note_pourcentage ?? 0) + '%'"></span>
                        </div>
                    </template>
                    <template x-if="Number(item.bareme_cache_num || 0) <= 0">
                        <span style="color: var(--aui-text-muted);">—</span>
                    </template>
                </div>
            </template>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1.5">
                <div class="flex items-center gap-1">
                    <template x-if="permissions.show && canItem('view', item.id) && item.drilldown_index_url">
                        <a :href="item.drilldown_index_url"
                           class="aui-btn aui-btn-soft aui-btn-icon-sm"
                           title="{{ __('Ouvrir la compétence / micro-compétence associée') }}">
                            <i class="fas fa-sitemap"></i>
                        </a>
                    </template>
                    <template x-if="permissions.edit && canItem('update', item.id)">
                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                           @click.prevent="openEdit(item)"
                           class="aui-btn aui-btn-soft aui-btn-icon-sm"
                           title="{{ __('Core::msg.edit') }}">
                            <i class="fas fa-pen"></i>
                        </a>
                    </template>
                    <template x-if="permissions.show && canItem('view', item.id)">
                        <a :href="item.drilldown_index_url || (urls.index + '?modal=show&id=' + item.id)"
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
@endsection
