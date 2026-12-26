@extends('PkgRealisationProjets::realisationProjet._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationProjet';
    $lockedFields = $lockedFields ?? [];
    $hideAffectationCol = in_array('affectation_projet_id', $lockedFields, true);
    $showThreshold = 9;
@endphp

@section('realisationProjet-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="5" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
            </template>
        </td>

        @if(!$hideAffectationCol)
        <td class="min-w-[220px] max-w-[340px] whitespace-normal">
            <article class="space-y-1.5 rounded-lg border p-2.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <header>
                    <h2 class="text-sm font-semibold leading-snug" style="color: var(--aui-text);">
                        <template x-if="permissions.voirRealisationTaches && item.realisation_taches_url">
                            <a :href="item.realisation_taches_url"
                               class="hover:underline"
                               style="color: var(--aui-brand);"
                               title="{{ __('Voir les tâches de réalisation') }}"
                               x-text="item.affectation_label || '—'"></a>
                        </template>
                        <template x-if="!(permissions.voirRealisationTaches && item.realisation_taches_url)">
                            <span x-text="item.affectation_label || '—'"></span>
                        </template>
                    </h2>
                </header>
                <div x-show="item.deadline_human || item.deadline">
                    <span class="aui-badge aui-badge-neutral aui-tabular">
                        <i class="far fa-clock text-[10px]"></i>
                        <span :title="item.deadline || ''" x-text="item.deadline_human || item.deadline"></span>
                    </span>
                </div>
                <footer class="border-t pt-1.5 text-xs" style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                    <i class="fas fa-user mr-1"></i>
                    <strong>{{ __('PkgApprenants::apprenant.singular') }} :</strong>
                    <span style="color: var(--aui-text-secondary);" x-text="item.apprenant_label || '—'"></span>
                </footer>
            </article>
        </td>
        @else
        <td>
            <span class="font-medium" style="color: var(--aui-text);" x-text="item.apprenant_label || '—'"></span>
        </td>
        @endif

        <td class="min-w-[190px] whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'etats_realisation_projet_id') }"
            data-gapp-inline-field="etats_realisation_projet_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'etats_realisation_projet_id')">
            <template x-if="isInlineEditing(item.id, 'etats_realisation_projet_id')">
                <div class="flex items-center gap-1">
                    <select class="aui-select aui-select-sm min-w-0 flex-1"
                            :data-gapp-inline-input="item.id + '-etats_realisation_projet_id'"
                            x-model="inlineEdit.value"
                            :disabled="inlineEdit.saving"
                            @change="commitInlineEdit()"
                            @keydown.escape.prevent="cancelInlineEdit()">
                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                        </template>
                    </select>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'etats_realisation_projet_id')">
                <div class="space-y-1.5">
                    <div>
                        <span class="aui-badge"
                              :style="{ backgroundColor: item.etat_badge?.hex || 'var(--aui-status-neutral)', color: 'var(--aui-text-inverse)' }"
                              x-text="item.etat_badge?.titre || item.etatsRealisationProjet_code || '—'"></span>
                    </div>

                    <div class="flex h-3.5 w-full overflow-hidden rounded-full text-[10px] font-semibold" style="background-color: var(--aui-border);">
                        <div class="flex items-center justify-center"
                             style="background-color: var(--aui-status-success); color: var(--aui-text-inverse);"
                             :style="{ width: (item.progression?.validation ?? 0) + '%' }"
                             :title="'Validé (' + (item.progression?.validation ?? 0) + '%)'">
                            <span x-show="(item.progression?.validation ?? 0) > {{ $showThreshold }}"
                                  x-text="(item.progression?.validation ?? 0) + '%'"></span>
                        </div>
                        <template x-if="(item.progression?.non_valide ?? 0) > 0">
                            <div class="flex items-center justify-center"
                                 style="background-color: var(--aui-status-danger); color: var(--aui-text-inverse);"
                                 :style="{ width: (item.progression?.non_valide ?? 0) + '%' }"
                                 :title="'Exécuté non validé (' + (item.progression?.non_valide ?? 0) + '%)'">
                                <span x-show="(item.progression?.non_valide ?? 0) > {{ $showThreshold }}"
                                      x-text="(item.progression?.non_valide ?? 0) + '%'"></span>
                            </div>
                        </template>
                    </div>

                    <div class="aui-tabular text-xs" style="color: var(--aui-text);" x-show="(item.note_summary?.bareme ?? 0) > 0">
                        <span class="font-semibold" x-text="(item.note_summary?.note ?? 0) + ' / ' + (item.note_summary?.bareme ?? 0)"></span>
                        <template x-if="item.note_summary?.note_sur_echelle !== null && item.note_summary?.note_sur_echelle !== undefined">
                            <span class="ml-1" style="color: var(--aui-text-muted);"
                                  x-text="item.note_summary.note_sur_echelle + ' / ' + item.note_summary.echelle"></span>
                        </template>
                        <template x-if="item.note_summary?.pourcentage !== null && item.note_summary?.pourcentage !== undefined">
                            <span class="ml-1" style="color: var(--aui-text-muted);"
                                  x-text="'(' + item.note_summary.pourcentage + ' %)'"></span>
                        </template>
                    </div>

                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-show="item.updated_at_human" x-text="item.updated_at_human"></div>
                </div>
            </template>
        </td>

        <td class="min-w-[240px] max-w-[380px] whitespace-normal">
            <template x-if="(item.livrables_realises || []).length === 0 && (item.livrables_manquants || []).length === 0">
                <span style="color: var(--aui-text-muted);">—</span>
            </template>
            <ul class="space-y-1.5" x-show="(item.livrables_realises || []).length > 0 || (item.livrables_manquants || []).length > 0">
                <template x-for="liv in (item.livrables_realises || [])" :key="'real-' + liv.id">
                    <li class="flex items-start gap-2 rounded-lg border px-2.5 py-1.5 text-xs"
                        style="border-color: var(--aui-status-success-border); background-color: var(--aui-status-success-soft);">
                        <i :class="liv.icon || 'fas fa-file'" class="mt-0.5 shrink-0" style="color: var(--aui-status-success-text);"></i>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <a :href="liv.lien" target="_blank" rel="noopener" class="font-medium hover:underline" style="color: var(--aui-text);" x-text="liv.titre || '—'"></a>
                                <template x-if="liv.dev_url">
                                    <a :href="liv.dev_url"
                                       target="_blank"
                                       rel="noopener"
                                       class="aui-btn aui-btn-secondary aui-btn-xs ml-auto"
                                       title="Ouvrir le code dans l'éditeur web VS Code (.dev)">
                                        <x-icon-vscode />
                                        <span>.dev</span>
                                    </a>
                                </template>
                            </div>
                            <template x-if="liv.sous_titre">
                                <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="'— ' + liv.sous_titre"></div>
                            </template>
                        </div>
                    </li>
                </template>
                <template x-for="manq in (item.livrables_manquants || [])" :key="'manq-' + manq.id">
                    <li class="flex items-start gap-2 rounded-lg border border-dashed px-2.5 py-1.5 text-xs"
                        style="border-color: var(--aui-border-strong); background-color: var(--aui-surface-subtle);">
                        <i :class="manq.icon || 'fas fa-file'" class="mt-0.5 shrink-0" style="color: var(--aui-text-muted);"></i>
                        <div class="min-w-0 flex-1">
                            <div class="font-medium" style="color: var(--aui-text-secondary);" x-text="manq.titre"></div>
                            <div class="text-[11px]" style="color: var(--aui-text-muted);">— {{ __('Livrable non soumis') }}</div>
                        </div>
                    </li>
                </template>
            </ul>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="crud-actions-wrapper flex items-center justify-end gap-1.5">
                <div class="actions-secondary-group flex items-center gap-1">
                    <template x-if="item.can_manage_livrables">
                        <button type="button"
                                @click.prevent="window.dispatchEvent(new CustomEvent('realisation-projet:open-livrables', { detail: { channel: channel, item: item } }))"
                                title="{{ __('Gérer les livrables') }}"
                                class="aui-btn aui-btn-soft aui-btn-sm btn-action-secondary">
                            <i class="fas fa-file-code"></i>
                            <span class="hidden sm:inline">{{ __('Livrables') }}</span>
                        </button>
                    </template>
                    <template x-if="permissions.voirRealisationTaches && item.realisation_taches_url">
                        <a :href="item.realisation_taches_url"
                           title="{{ __('Voir les tâches de réalisation') }}"
                           class="aui-btn aui-btn-ghost aui-btn-sm btn-action-secondary">
                            <i class="fas fa-tasks"></i>
                            <span class="hidden sm:inline">{{ __('Tâches') }}</span>
                        </a>
                    </template>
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

@section('realisationProjet-table')
<div id="{{ $channelSlug }}-data-container" class="data-container relative">
    <div class="aui-table-wrap rounded-none border-0 crud-card-body" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox" class="aui-checkbox check-all" :checked="isAllSelected" @change="toggleAll()" title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    @if(!$hideAffectationCol)
                    <th :class="sortClass('affectation_projet_id')" @click="toggleSort('affectation_projet_id')">
                        {{ ucfirst(__('PkgRealisationProjets::affectationProjet.singular')) }}
                    </th>
                    @else
                    <th :class="sortClass('apprenant_id')" @click="toggleSort('apprenant_id')">
                        {{ ucfirst(__('PkgApprenants::apprenant.singular')) }}
                    </th>
                    @endif
                    <th :class="sortClass('etats_realisation_projet_id')" @click="toggleSort('etats_realisation_projet_id')">
                        {{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.singular')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgRealisationProjets::realisationProjet.livrables')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @yield('realisationProjet-table-tbody')
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-col gap-3 sm:flex-row">
        <div class="flex items-center gap-2 text-xs" style="color: var(--aui-text-muted);">
            <span>{{ __('Afficher') }}</span>
            <select class="aui-select aui-select-sm w-auto" :value="perPage" @change="setPerPage($event.target.value)">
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
                    <button type="button" class="aui-page-btn" :disabled="(meta.current_page || 1) <= 1" @click="goToPage((meta.current_page || 1) - 1)">&laquo;</button>
                </li>
                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li>
                        <button type="button" class="aui-page-btn" :class="{ 'is-active': p === meta.current_page }" :disabled="p === '...'" @click="goToPage(p)" x-text="p"></button>
                    </li>
                </template>
                <li>
                    <button type="button" class="aui-page-btn" :disabled="(meta.current_page || 1) >= (meta.last_page || 1)" @click="goToPage((meta.current_page || 1) + 1)">&raquo;</button>
                </li>
            </ul>
        </nav>
    </div>
</div>
@endsection
