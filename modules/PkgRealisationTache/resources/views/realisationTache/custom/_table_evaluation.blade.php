@php
    $channelSlug = $channelSlug ?? 'realisationTache';
@endphp

<div id="{{ $channelSlug }}-evaluation-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive">
        <table class="table table-striped text-nowrap" style="width: 100%;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input
                                type="checkbox"
                                class="check-all"
                                :checked="isAllSelected"
                                @change="toggleAll()"
                                title="{{ __('Tout sélectionner') }}"
                            >
                        </template>
                    </th>
                    <th :class="sortClass('tache_id')" @click="toggleSort('tache_id')">
                        {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                    </th>
                    <th :class="sortClass('nombre_livrables')" @click="toggleSort('nombre_livrables')">
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.nombre_livrables')) }}
                    </th>
                    <th :class="sortClass('note')" @click="toggleSort('note')">
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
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
                    <tr :id="'{{ $channelSlug }}-eval-row-' + item.id" :data-id="item.id">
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

                        <td style="white-space: normal; min-width: 240px;">
                            <div class="font-weight-bold" x-text="item.tache_display_title || item.tache_titre || '—'"></div>
                            <small class="d-block text-muted">
                                — {{ ucfirst(__('PkgRealisationTache::realisationTache.projet_title')) }} :
                                <span x-text="item.projet_titre || '—'"></span>
                            </small>
                            <small class="d-block text-muted">
                                — {{ ucfirst(__('PkgRealisationTache::realisationTache.nom_prenom_apprenant')) }} :
                                <span x-text="item.apprenant_nom || '—'"></span>
                            </small>
                            <small class="d-block text-muted mt-1">
                                — {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }} :
                                <span class="badge badge-etat text-white"
                                      :style="'--etat-color: ' + (item.etat_color || '#6c757d') + '; --badge-accent: ' + (item.etat_color || '#6c757d') + '; background-color: ' + (item.etat_color || '#6c757d') + ';'"
                                      x-text="item.etat_nom || '—'"></span>
                            </small>
                            <template x-if="item.tache_date_fin">
                                <small class="d-block text-muted mt-1">
                                    — {{ ucfirst(__('PkgRealisationTache::realisationTache.deadline')) }} :
                                    <span :class="item.tache_deadline_is_late ? 'text-danger font-weight-bold' : ''"
                                          :title="item.tache_date_fin"
                                          x-text="item.tache_deadline_human || item.tache_date_fin"></span>
                                </small>
                            </template>
                        </td>

                        <td style="white-space: normal; min-width: 180px;">
                            <span class="badge badge-light border mb-1" x-text="item.nombre_livrables ?? 0"></span>
                            <ul class="list-unstyled mb-0 small" x-show="(item.livrables_visibles || []).length > 0">
                                <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
                                    <li>
                                        <template x-if="!liv.manquant && liv.lien">
                                            <a :href="liv.lien" target="_blank" rel="noopener" x-text="liv.titre"></a>
                                        </template>
                                        <template x-if="liv.manquant || !liv.lien">
                                            <span :class="liv.manquant ? 'text-danger' : ''" x-text="liv.titre"></span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </td>

                        <td class="text-center align-middle"
                            :class="{ 'editable-cell': canInlineEdit(item, 'note') }"
                            data-gapp-inline-field="note"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'note')">
                            <template x-if="isInlineEditing(item.id, 'note')">
                                <div class="input-group input-group-sm">
                                    <input type="number"
                                           step="0.25"
                                           min="0"
                                           :max="item.tache_bareme ?? ''"
                                           class="form-control form-control-sm"
                                           :data-gapp-inline-input="item.id + '-note'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'note')">
                                <div class="d-flex flex-column align-items-center">
                                    <span class="font-weight-bold"
                                          x-text="item.display_note !== null && item.display_note !== undefined ? Number(item.display_note).toFixed(2) : '—'"></span>
                                    <small class="text-muted">
                                        {{ __('Moyenne :') }}
                                        <span x-text="item.average_note !== null && item.average_note !== undefined ? Number(item.average_note).toFixed(2) : '—'"></span>
                                    </small>
                                </div>
                            </template>
                        </td>

                        <td style="white-space: normal; min-width: 200px; max-width: 300px;"
                            :class="{ 'editable-cell': canInlineEdit(item, 'remarque_evaluateur') }"
                            data-gapp-inline-field="remarque_evaluateur"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'remarque_evaluateur')">
                            <template x-if="isInlineEditing(item.id, 'remarque_evaluateur')">
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           class="form-control form-control-sm"
                                           :data-gapp-inline-input="item.id + '-remarque_evaluateur'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'remarque_evaluateur')">
                                <div class="small" x-text="item.display_message_text || '—'"></div>
                            </template>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-secondary-group">
                                    <template x-if="(item.livrables_visibles || []).length > 0 || item.livrables_url">
                                        <button type="button"
                                                @click.prevent="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))"
                                                class="btn btn-default btn-sm btn-action-secondary d-none d-md-inline"
                                                title="{{ __('Livrables') }}">
                                            <i class="fas fa-file-alt"></i>
                                        </button>
                                    </template>
                                    <template x-if="permissions.showProjet && item.projet_show_url">
                                        <a :href="item.projet_show_url"
                                           class="btn btn-default btn-sm btn-action-secondary d-none d-md-inline"
                                           title="{{ __('Projet') }}">
                                            <i class="fas fa-laptop"></i>
                                        </a>
                                    </template>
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
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="d-flex align-items-center mb-2 mb-md-0 text-muted small">
            <span class="mr-2">{{ __('Afficher') }}</span>
            <select class="form-control form-control-sm w-auto mr-2"
                    :value="perPage"
                    @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span>
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span>
                {{ __('sur') }}
                <strong x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item" :class="{ 'disabled': (meta.current_page || 1) <= 1 }">
                    <a class="page-link" href="#" @click.prevent="goToPage((meta.current_page || 1) - 1)">&laquo;</a>
                </li>
                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li class="page-item" :class="{ 'active': p === meta.current_page, 'disabled': p === '...' }">
                        <a class="page-link" href="#" @click.prevent="goToPage(p)" x-text="p"></a>
                    </li>
                </template>
                <li class="page-item" :class="{ 'disabled': (meta.current_page || 1) >= (meta.last_page || 1) }">
                    <a class="page-link" href="#" @click.prevent="goToPage((meta.current_page || 1) + 1)">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
</div>
