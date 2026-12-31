@php
    $channelSlug = $channelSlug ?? 'realisationTache';
@endphp

<div id="{{ $channelSlug }}-evaluation-container" class="data-container">
    <div class="crud-card-body overflow-x-auto">
        <table class="aui-table aui-table-rich w-full">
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
                    <th class="cursor-pointer select-none" :class="sortClass('tache_id')" @click="toggleSort('tache_id')">
                        {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                    </th>
                    <th class="cursor-pointer select-none" :class="sortClass('nombre_livrables')" @click="toggleSort('nombre_livrables')">
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.nombre_livrables')) }}
                    </th>
                    <th class="cursor-pointer select-none text-center" :class="sortClass('note')" @click="toggleSort('note')">
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.note')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.remarque_evaluateur')) }}
                    </th>
                    <th class="crud-actions-header text-right">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="6" class="py-10 text-center text-sm" style="color: var(--aui-text-muted);">
                            <i class="fas fa-inbox mb-2 block text-xl opacity-50"></i>
                            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
                            <template x-if="hasActiveFilters">
                                <div class="mt-3">
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="resetFilters()">
                                        <i class="fas fa-undo"></i>
                                        <span>{{ __('Réinitialiser les filtres') }}</span>
                                    </button>
                                </div>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-for="item in items" :key="item.id">
                    <tr :id="'{{ $channelSlug }}-eval-row-' + item.id"
                        :data-id="item.id"
                        :class="{ 'is-selected': selectedIds.includes(item.id) }">
                        <td class="text-center align-top">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input
                                    type="checkbox"
                                    class="aui-checkbox row-checkbox mt-1"
                                    :value="item.id"
                                    x-model.number="selectedIds"
                                >
                            </template>
                        </td>

                        <td class="min-w-[240px] whitespace-normal align-top">
                            <div class="flex items-start gap-2">
                                <template x-if="item.tache_number !== null && item.tache_number !== undefined">
                                    <span class="mt-0.5 inline-flex h-5 min-w-[1.5rem] shrink-0 items-center justify-center rounded-md border px-1 text-[11px] font-semibold aui-tabular"
                                          style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
                                          x-text="item.tache_number"></span>
                                </template>
                                <div class="min-w-0 flex-1 font-semibold leading-snug">
                                    <template x-if="item.chapitre_url">
                                        <a :href="item.chapitre_url"
                                           target="_blank"
                                           rel="noopener"
                                           data-aui-tache-tutorial-link
                                           class="group inline hover:underline"
                                           style="color: var(--aui-text);"
                                           title="{{ __('Ouvrir le tutoriel dans un nouvel onglet') }}">
                                            <span x-text="item.tache_display_title || item.tache_titre || '—'"></span>
                                            <i class="fas fa-external-link-alt ml-1.5 text-[10px] opacity-60 transition-opacity group-hover:opacity-100"
                                               style="color: var(--aui-brand);"></i>
                                        </a>
                                    </template>
                                    <template x-if="!item.chapitre_url">
                                        <span style="color: var(--aui-text);" x-text="item.tache_display_title || item.tache_titre || '—'"></span>
                                    </template>
                                </div>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs" style="color: var(--aui-text-muted);">
                                <span>
                                    <i class="fas fa-user mr-1 text-[10px] opacity-75"></i>
                                    <span x-text="item.apprenant_nom || '—'"></span>
                                </span>
                                <span class="opacity-40">·</span>
                                <span>
                                    <i class="fas fa-project-diagram mr-1 text-[10px] opacity-75"></i>
                                    <span x-text="item.projet_titre || '—'"></span>
                                </span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--aui-text-muted);">
                                <span class="aui-syscolor-badge text-[11px]"
                                      :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"
                                      x-text="item.etat_nom || '—'"></span>
                                <template x-if="item.is_rattrapage">
                                    <span class="aui-badge aui-badge-warning text-[10px]" title="{{ __('Prototype passé par un rattrapage') }}">
                                        <i class="fas fa-redo-alt mr-1 text-[9px]"></i>{{ __('Rattrapage') }}
                                    </span>
                                </template>
                                <template x-if="item.tache_date_fin">
                                    <span class="aui-badge text-[10px]"
                                          :class="item.tache_deadline_is_late ? 'aui-badge-danger' : 'aui-badge-neutral'"
                                          :title="item.tache_date_fin">
                                        <i class="far fa-calendar-alt mr-1 text-[9px]"></i>
                                        <span x-text="item.tache_deadline_human || item.tache_date_fin"></span>
                                    </span>
                                </template>
                            </div>
                        </td>

                        <td class="min-w-[180px] whitespace-normal align-top">
                            <span class="aui-badge aui-badge-neutral aui-tabular mb-1.5" x-text="item.nombre_livrables ?? 0"></span>
                            <ul class="space-y-1 text-xs" x-show="(item.livrables_visibles || []).length > 0">
                                <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
                                    <li>
                                        <template x-if="!liv.manquant && liv.lien">
                                            <a :href="liv.lien"
                                               target="_blank"
                                               rel="noopener"
                                               class="hover:underline"
                                               style="color: var(--aui-brand);"
                                               x-text="liv.titre"></a>
                                        </template>
                                        <template x-if="liv.manquant || !liv.lien">
                                            <span :style="{ color: liv.manquant ? 'var(--aui-status-danger-text)' : 'var(--aui-text-muted)' }"
                                                  x-text="liv.titre"></span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </td>

                        <td class="text-center align-middle"
                            :class="{ 'editable-cell cursor-pointer': canInlineEdit(item, 'note') }"
                            data-gapp-inline-field="note"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'note')">
                            <template x-if="isInlineEditing(item.id, 'note')">
                                <div class="flex items-center justify-center gap-1">
                                    <input type="number"
                                           step="0.25"
                                           min="0"
                                           :max="item.tache_bareme ?? ''"
                                           class="aui-input aui-input-sm aui-tabular w-24"
                                           :data-gapp-inline-input="item.id + '-note'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'note')">
                                <div class="flex flex-col items-center aui-tabular">
                                    <span class="text-sm font-semibold"
                                          style="color: var(--aui-text);"
                                          x-text="item.display_note !== null && item.display_note !== undefined ? Number(item.display_note).toFixed(2) : '—'"></span>
                                    <span class="text-[11px]" style="color: var(--aui-text-muted);">
                                        {{ __('Moyenne :') }}
                                        <span x-text="item.average_note !== null && item.average_note !== undefined ? Number(item.average_note).toFixed(2) : '—'"></span>
                                    </span>
                                </div>
                            </template>
                        </td>

                        <td class="min-w-[200px] max-w-[300px] whitespace-normal align-top"
                            :class="{ 'editable-cell cursor-pointer': canInlineEdit(item, 'remarque_evaluateur') }"
                            data-gapp-inline-field="remarque_evaluateur"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'remarque_evaluateur')">
                            <template x-if="isInlineEditing(item.id, 'remarque_evaluateur')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-remarque_evaluateur'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'remarque_evaluateur')">
                                <div class="text-xs leading-relaxed" style="color: var(--aui-text);" x-text="item.display_message_text || '—'"></div>
                            </template>
                        </td>

                        <td class="crud-actions-cell text-right align-top">
                            <div class="inline-flex items-center justify-end gap-1">
                                <template x-if="permissions.showProjet && item.projet_show_url">
                                    <a :href="item.projet_show_url"
                                       class="aui-btn aui-btn-ghost aui-btn-icon-sm hidden md:inline-flex"
                                       title="{{ __('Projet') }}">
                                        <i class="fas fa-laptop"></i>
                                    </a>
                                </template>
                                <template x-if="permissions.edit && canItem('update', item.id)">
                                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                                       @click.prevent="openEdit(item)"
                                       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                       title="{{ __('Core::msg.edit') }}">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                </template>
                                <template x-if="permissions.show && canItem('view', item.id)">
                                    <a :href="urls.show.replace(':id', item.id)"
                                       @click.prevent="openShow(item)"
                                       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                       title="{{ __('Core::msg.show') }}">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                </template>
                                <template x-if="permissions.destroy && canItem('delete', item.id)">
                                    <button type="button"
                                            @click="deleteItem(item)"
                                            class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                            title="{{ __('Core::msg.delete') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex flex-col items-center justify-between gap-3 md:flex-row">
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
            <ul class="aui-pagination">
                <li>
                    <button type="button"
                            class="aui-page-btn"
                            :disabled="(meta.current_page || 1) <= 1"
                            @click="goToPage((meta.current_page || 1) - 1)">&laquo;</button>
                </li>
                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li>
                        <button type="button"
                                class="aui-page-btn"
                                :class="{ 'is-active': p === meta.current_page }"
                                :disabled="p === '...'"
                                @click="goToPage(p)"
                                x-text="p"></button>
                    </li>
                </template>
                <li>
                    <button type="button"
                            class="aui-page-btn"
                            :disabled="(meta.current_page || 1) >= (meta.last_page || 1)"
                            @click="goToPage((meta.current_page || 1) + 1)">&raquo;</button>
                </li>
            </ul>
        </nav>
    </div>
</div>
