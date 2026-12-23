@extends('PkgCreationTache::tache._table')

@section('tache-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="7" class="text-center py-4 text-muted">
            <i class="fas fa-inbox fa-lg d-block mb-2"></i>
            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
            <template x-if="hasActiveFilters">
                <div class="mt-2">
                    <button type="button" class="btn btn-xs btn-outline-info" @click="resetFilters()">
                        <i class="fas fa-undo mr-1"></i>{{ __('Réinitialiser les filtres') }}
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
                    class="row-checkbox"
                    :value="item.id"
                    x-model.number="selectedIds"
                >
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'ordre') }"
            data-gapp-inline-field="ordre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'ordre')">
            <template x-if="isInlineEditing(item.id, 'ordre')">
                <div class="input-group input-group-sm">
                    <input type="number"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-ordre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'ordre')">
                <div class="sortable-button d-flex justify-content-left align-items-center"
                     :class="{ 'is-draggable': canDragOrdre(item) }"
                     :draggable="canDragOrdre(item)"
                     @dragstart="dragStartOrdre($event, item)"
                     @dragend="dragEndOrdre()"
                     style="height: 100%; min-height: 26px;">
                    <i class="fas fa-th-list mr-2 text-muted" :title="item.ordre" data-toggle="tooltip"></i>
                    <span x-text="item.ordre ?? '—'"></span>
                </div>
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'priorite') }"
            data-gapp-inline-field="priorite"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'priorite')">
            <template x-if="isInlineEditing(item.id, 'priorite')">
                <div class="input-group input-group-sm">
                    <input type="number"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-priorite'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'priorite')">
                <span x-text="item.priorite || '—'"></span>
            </template>
        </td>

        <td style="white-space: normal; max-width: 420px;"
            :class="{ 'editable-cell': canInlineEdit(item, 'titre') }"
            data-gapp-inline-field="titre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'titre')">
            <template x-if="isInlineEditing(item.id, 'titre')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-titre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'titre')">
                <article class="tache-card"
                         :class="{ 'has-equipe': !!item.equipeProjet_color }"
                         :style="item.equipeProjet_color ? '--equipe-color: ' + item.equipeProjet_color + ';' : ''">
                    <header class="tache-header">
                        <h2 class="tache-titre">
                            <template x-if="item.chapitre_lien">
                                <a :href="item.chapitre_lien" target="_blank" x-text="item.titre || '—'"></a>
                            </template>
                            <template x-if="!item.chapitre_lien">
                                <span x-text="item.titre || '—'"></span>
                            </template>
                        </h2>

                        <template x-if="item.phaseEvaluation_label">
                            <small class="tache-projet text-muted">
                                <i class="fas fa-layer-group"></i>
                                {{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }} :
                                <strong x-text="item.phaseEvaluation_label"></strong>
                            </small>
                        </template>
                    </header>

                    <template x-if="item.description_excerpt">
                        <div class="tache-description mt-2 text-muted" style="font-size: 0.9em;" x-text="item.description_excerpt"></div>
                    </template>

                    <section class="tache-infos mt-2 mb-2">
                        <span class="tache-priorite" data-toggle="tooltip" title="{{ ucfirst(__('PkgCreationTache::tache.priorite')) }}">
                            <i class="fas fa-flag"></i>
                            <span x-text="item.priorite ?? '—'"></span>
                        </span>

                        <template x-if="item.dateDebut_short || item.dateFin_short">
                            <span class="tache-deadline" data-toggle="tooltip" title="Période (Début - Fin)">
                                <i class="far fa-calendar-alt"></i>
                                <span x-show="item.dateDebut_short" x-text="item.dateDebut_short"></span>
                                <i class="fas fa-arrow-right mx-1" style="font-size: 0.6rem;" x-show="item.dateDebut_short && item.dateFin_short"></i>
                                <span x-show="item.dateFin_short" x-text="item.dateFin_short"></span>
                            </span>
                        </template>

                        <template x-if="item.chapitre_duree_en_heure">
                            <span class="tache-duree" data-toggle="tooltip" title="{{ ucfirst(__('PkgCompetences::chapitre.duree_en_heure')) }}">
                                <i class="fas fa-hourglass-half"></i>
                                <span x-text="item.chapitre_duree_en_heure + ' h'"></span>
                            </span>
                        </template>

                        <template x-if="item.note">
                            <span class="tache-note" data-toggle="tooltip" title="{{ ucfirst(__('PkgCreationTache::tache.note')) }}">
                                <i class="fas fa-star"></i>
                                <span x-text="item.note + ' / ' + (item.projet_total_notes ?? '')"></span>
                            </span>
                        </template>

                        <span class="tache-live-coding"
                              data-toggle="tooltip"
                              :title="'Mode live coding : ' + (item.is_live_coding_task ? 'Oui' : 'Non')">
                            <i class="fas" :class="item.is_live_coding_task ? 'fa-video text-success' : 'fa-video-slash text-secondary'"></i>
                        </span>
                    </section>

                    <footer class="tache-footer flex-column align-items-start" style="gap: 0.1rem;">
                        <div class="text-muted">
                            <i class="fas fa-project-diagram mr-1"></i>
                            <strong>Projet :</strong>
                            <span x-text="item.projet_titre || '—'"></span>
                        </div>
                        <template x-if="item.mobilisationUa_label">
                            <div class="text-primary mt-1">
                                <i class="fas fa-cubes mr-1"></i>
                                <strong>Mobilisation UA :</strong>
                                <span x-text="item.mobilisationUa_label"></span>
                            </div>
                        </template>
                        <template x-if="item.equipeProjet_nom">
                            <div class="mt-1 text-muted">
                                <i class="fas fa-users mr-1"></i>
                                <strong>Équipe :</strong>
                                <span data-toggle="tooltip" :title="item.equipeProjet_description || ''" x-text="item.equipeProjet_nom"></span>
                            </div>
                        </template>
                    </footer>
                </article>
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'note') }"
            data-gapp-inline-field="note"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'note')">
            <template x-if="isInlineEditing(item.id, 'note')">
                <div class="input-group input-group-sm">
                    <input type="number"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-note'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'note')">
                <span x-text="item.note ? (item.note + ' / ' + (item.projet_total_notes ?? '')) : '—'"></span>
            </template>
        </td>

        <td style="white-space: normal; max-width: 240px;">
            <template x-if="(item.livrables_items || []).length === 0">
                <span class="text-muted">—</span>
            </template>
            <template x-for="sub in (item.livrables_items || [])" :key="sub.id">
                <span class="badge badge-info mr-1 mb-1" x-text="sub.titre"></span>
            </template>
        </td>

        <td class="text-right wrappable crud-actions-cell">
            <div class="crud-actions-wrapper">
                <div class="actions-secondary-group">
                </div>
                <div class="actions-main-group">
                    <template x-if="permissions.edit && canItem('update', item.id)">
                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                           @click.prevent="openEdit(item)"
                           class="btn btn-sm btn-default btn-action-main"
                           title="{{ __('Core::msg.edit') }}">
                            <i class="fas fa-pen-square"></i>
                        </a>
                    </template>

                    <template x-if="permissions.show && canItem('view', item.id)">
                        <a :href="urls.show.replace(':id', item.id)"
                           @click.prevent="openShow(item)"
                           class="btn btn-default btn-sm btn-action-main"
                           title="{{ __('Core::msg.show') }}">
                            <i class="fas fa-info-circle"></i>
                        </a>
                    </template>

                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                        <button type="button"
                                @click="deleteItem(item)"
                                class="btn btn-sm btn-danger btn-action-delete"
                                title="{{ __('Core::msg.delete') }}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </template>
                </div>
            </div>
        </td>
    </tr>
</template>
@endsection
