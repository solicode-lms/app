@extends('PkgCreationTache::tache._table')

@section('tache-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="7" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'tache' }}-row-' + item.id" data-gapp-drag-item :data-id="item.id" :class="dragRowClass(item)" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)">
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

        <td
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'ordre') }"
            data-gapp-inline-field="ordre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'ordre')">
            <template x-if="isInlineEditing(item.id, 'ordre')">
                <div class="flex items-center gap-1">
                    <input type="number"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-ordre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'ordre')">
                <div class="sortable-button inline-flex items-center gap-1.5"
                     :class="{ 'is-draggable': canDragOrdre(item) }"
                     :draggable="canDragOrdre(item)"
                     @dragstart="dragStartOrdre($event, item)"
                     @dragend="dragEndOrdre()">
                    <span class="aui-drag-handle" :title="item.ordre">
                        <i class="fas fa-grip-vertical text-xs"></i>
                    </span>
                    <span class="aui-tabular text-xs font-medium" x-text="item.ordre ?? '—'"></span>
                </div>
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
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-priorite'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'priorite')">
                <span class="aui-tabular text-xs font-medium" x-text="item.priorite || '—'"></span>
            </template>
        </td>

        <td class="max-w-[420px] whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'titre') }"
            data-gapp-inline-field="titre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'titre')">
            <template x-if="isInlineEditing(item.id, 'titre')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-titre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'titre')">
                <article class="tache-card space-y-2 rounded-lg border p-2.5"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                         :style="item.equipeProjet_color ? { borderLeftWidth: '4px', borderLeftColor: item.equipeProjet_color } : {}">
                    <header class="tache-header space-y-0.5">
                        <h2 class="tache-titre text-sm font-semibold leading-snug" style="color: var(--aui-text);">
                            <template x-if="item.chapitre_lien">
                                <a :href="item.chapitre_lien" target="_blank" class="hover:underline" style="color: var(--aui-brand);" x-text="item.titre || '—'"></a>
                            </template>
                            <template x-if="!item.chapitre_lien">
                                <span x-text="item.titre || '—'"></span>
                            </template>
                        </h2>

                        <template x-if="item.phaseEvaluation_label">
                            <div class="flex items-center gap-1 text-xs" style="color: var(--aui-text-muted);">
                                <i class="fas fa-layer-group text-[10px]"></i>
                                <span>{{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }} :</span>
                                <strong style="color: var(--aui-text-secondary);" x-text="item.phaseEvaluation_label"></strong>
                            </div>
                        </template>
                    </header>

                    <template x-if="item.description_excerpt">
                        <p class="tache-description text-xs leading-relaxed" style="color: var(--aui-text-secondary);" x-text="item.description_excerpt"></p>
                    </template>

                    <section class="tache-infos flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="aui-badge aui-badge-neutral aui-tabular" title="{{ ucfirst(__('PkgCreationTache::tache.priorite')) }}">
                            <i class="fas fa-flag text-[10px]"></i>
                            <span x-text="item.priorite ?? '—'"></span>
                        </span>

                        <template x-if="item.dateDebut_short || item.dateFin_short">
                            <span class="aui-badge aui-badge-neutral aui-tabular" title="Période (Début - Fin)">
                                <i class="far fa-calendar-alt text-[10px]"></i>
                                <span x-show="item.dateDebut_short" x-text="item.dateDebut_short"></span>
                                <i class="fas fa-arrow-right text-[9px]" x-show="item.dateDebut_short && item.dateFin_short"></i>
                                <span x-show="item.dateFin_short" x-text="item.dateFin_short"></span>
                            </span>
                        </template>

                        <template x-if="item.chapitre_duree_en_heure">
                            <span class="aui-badge aui-badge-neutral aui-tabular" title="{{ ucfirst(__('PkgCompetences::chapitre.duree_en_heure')) }}">
                                <i class="fas fa-hourglass-half text-[10px]"></i>
                                <span x-text="item.chapitre_duree_en_heure + ' h'"></span>
                            </span>
                        </template>

                        <template x-if="item.note">
                            <span class="aui-badge aui-badge-info aui-tabular" title="{{ ucfirst(__('PkgCreationTache::tache.note')) }}">
                                <i class="fas fa-star text-[10px]"></i>
                                <span x-text="item.note + ' / ' + (item.projet_total_notes ?? '')"></span>
                            </span>
                        </template>

                        <span class="aui-badge"
                              :class="item.is_live_coding_task ? 'aui-badge-success' : 'aui-badge-neutral'"
                              :title="'Mode live coding : ' + (item.is_live_coding_task ? 'Oui' : 'Non')">
                            <i class="fas" :class="item.is_live_coding_task ? 'fa-video' : 'fa-video-slash'"></i>
                        </span>
                    </section>

                    <footer class="tache-footer space-y-0.5 border-t pt-1.5 text-xs" style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                        <div>
                            <i class="fas fa-project-diagram mr-1"></i>
                            <strong>Projet :</strong>
                            <span style="color: var(--aui-text-secondary);" x-text="item.projet_titre || '—'"></span>
                        </div>
                        <template x-if="item.mobilisationUa_label">
                            <div style="color: var(--aui-brand);">
                                <i class="fas fa-cubes mr-1"></i>
                                <strong>Mobilisation UA :</strong>
                                <span x-text="item.mobilisationUa_label"></span>
                            </div>
                        </template>
                        <template x-if="item.equipeProjet_nom">
                            <div>
                                <i class="fas fa-users mr-1"></i>
                                <strong>Équipe :</strong>
                                <span :title="item.equipeProjet_description || ''" style="color: var(--aui-text-secondary);" x-text="item.equipeProjet_nom"></span>
                            </div>
                        </template>
                    </footer>
                </article>
            </template>
        </td>

        <td
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'note') }"
            data-gapp-inline-field="note"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'note')">
            <template x-if="isInlineEditing(item.id, 'note')">
                <div class="flex items-center gap-1">
                    <input type="number"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-note'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'note')">
                <span class="aui-tabular text-xs font-medium" x-text="item.note ? (item.note + ' / ' + (item.projet_total_notes ?? '')) : '—'"></span>
            </template>
        </td>

        <td class="max-w-[240px] whitespace-normal">
            <template x-if="(item.livrables_items || []).length === 0">
                <span style="color: var(--aui-text-muted);">—</span>
            </template>
            <div class="flex flex-wrap gap-1" x-show="(item.livrables_items || []).length > 0">
                <template x-for="sub in (item.livrables_items || [])" :key="sub.id">
                    <span class="aui-badge aui-badge-brand" x-text="sub.titre"></span>
                </template>
            </div>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="crud-actions-wrapper flex items-center justify-end gap-1.5">
                <div class="actions-secondary-group flex items-center gap-1">
                </div>
                <div class="actions-main-group flex items-center gap-1">
                    <template x-if="permissions.edit && canItem('update', item.id)">
                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                           @click.prevent="openEdit(item)"
                           class="aui-btn aui-btn-soft aui-btn-icon-sm btn-action-main"
                           title="{{ __('Core::msg.edit') }}">
                            <i class="fas fa-pen"></i>
                        </a>
                    </template>

                    <template x-if="permissions.show && canItem('view', item.id)">
                        <a :href="urls.show.replace(':id', item.id)"
                           @click.prevent="openShow(item)"
                           class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main"
                           title="{{ __('Core::msg.show') }}">
                            <i class="fas fa-eye"></i>
                        </a>
                    </template>

                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                        <button type="button"
                                @click="deleteItem(item)"
                                class="aui-btn aui-btn-danger-soft aui-btn-icon-sm btn-action-delete"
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
