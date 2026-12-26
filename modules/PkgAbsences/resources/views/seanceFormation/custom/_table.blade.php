@extends('PkgAbsences::seanceFormation._table')

@section('seanceFormation-table')
@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'seanceFormation';
@endphp
<div id="{{ $channelSlug }}-data-container" class="data-container relative" x-data="seanceFormationTableActions()">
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
                    <th :class="sortClass('date_seance')" @click="toggleSort('date_seance')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('Séance') }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'date_seance' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>{{ __('Répartition présences') }}</th>
                    <th>{{ __('État') }}</th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('seanceFormation-table-tbody')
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
                                <input
                                    type="checkbox"
                                    class="aui-checkbox row-checkbox"
                                    :value="item.id"
                                    x-model.number="selectedIds"
                                >
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="aui-badge aui-badge-neutral font-semibold aui-tabular">
                                    <i class="far fa-clock mr-1 opacity-70"></i>
                                    <span x-text="item.code_seance || '—'"></span>
                                </span>
                                <strong class="text-sm aui-tabular" style="color: var(--aui-text);" x-text="item.date_seance_label || '—'"></strong>
                                <template x-if="item.seance_horaire">
                                    <span class="text-xs aui-tabular" style="color: var(--aui-text-muted);" x-text="item.seance_horaire"></span>
                                </template>
                                <template x-if="item.est_creee_automatiquement">
                                    <span class="aui-badge aui-badge-neutral" title="{{ __('Séance créée automatiquement') }}">Auto</span>
                                </template>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs" style="color: var(--aui-text-muted);">
                                <template x-if="item.groupe_label">
                                    <span class="aui-badge aui-badge-neutral">
                                        <i class="fas fa-users mr-1 opacity-75"></i>
                                        <span x-text="item.groupe_label"></span>
                                    </span>
                                </template>
                                <template x-if="item.formateur_label">
                                    <span>
                                        <i class="fas fa-chalkboard-teacher mr-1 opacity-75"></i>
                                        <span x-text="item.formateur_label"></span>
                                    </span>
                                </template>
                            </div>
                        </td>

                        <td class="max-w-md whitespace-normal">
                            <template x-if="(item.statut_counts?.total || 0) > 0">
                                <div class="flex h-1.5 w-full overflow-hidden rounded-full mb-2"
                                     style="background-color: var(--aui-surface-subtle);">
                                    <div :style="{ width: (item.statut_counts?.pct_present || 0) + '%', backgroundColor: 'var(--aui-status-success-text)' }"></div>
                                    <div :style="{ width: (item.statut_counts?.pct_a_verifier || 0) + '%', backgroundColor: 'var(--aui-status-info-text)' }"></div>
                                    <div :style="{ width: (item.statut_counts?.pct_en_attente || 0) + '%', backgroundColor: 'var(--aui-text-muted)' }"></div>
                                    <div :style="{ width: (item.statut_counts?.pct_absent || 0) + '%', backgroundColor: 'var(--aui-status-danger-text)' }"></div>
                                </div>
                            </template>
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="aui-badge aui-badge-neutral aui-tabular">
                                    <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-success-text);"></span>
                                    <span>{{ __('Présents :') }} <strong x-text="item.statut_counts?.PRESENT ?? 0"></strong></span>
                                </span>
                                <span class="aui-badge aui-badge-neutral aui-tabular">
                                    <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-info-text);"></span>
                                    <span>{{ __('À vérifier :') }} <strong x-text="item.statut_counts?.A_VERIFIER ?? 0"></strong></span>
                                </span>
                                <span class="aui-badge aui-badge-neutral aui-tabular">
                                    <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-text-muted);"></span>
                                    <span>{{ __('En attente :') }} <strong x-text="item.statut_counts?.EN_ATTENTE ?? 0"></strong></span>
                                </span>
                                <span class="aui-badge aui-badge-neutral aui-tabular">
                                    <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-danger-text);"></span>
                                    <span>{{ __('Absents :') }} <strong x-text="item.statut_counts?.ABSENT ?? 0"></strong></span>
                                </span>
                                <span class="text-xs aui-tabular" style="color: var(--aui-text-muted);" x-text="'(' + (item.statut_counts?.total ?? 0) + ')'"></span>
                            </div>
                        </td>

                        <td class="whitespace-normal">
                            <template x-if="item.est_cloturee">
                                <span class="aui-badge aui-badge-neutral">
                                    <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-text-muted);"></span>
                                    <span>{{ __('Clôturée') }}</span>
                                </span>
                            </template>
                            <template x-if="!item.est_cloturee">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="aui-badge aui-badge-neutral">
                                        <span class="inline-block w-2 h-2 rounded-full" style="background-color: var(--aui-status-success-text);"></span>
                                        <span>{{ __('Ouverte') }}</span>
                                    </span>
                                    <template x-if="item.forcer_confirmation_apprenant">
                                        <span class="aui-badge aui-badge-neutral">
                                            <i class="fas fa-bullhorn mr-1 opacity-75"></i>
                                            <span>{{ __('Confirm. forcée') }}</span>
                                        </span>
                                    </template>
                                </div>
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    <template x-if="permissions.show && canItem('view', item.id) && item.show_url">
                                        <a :href="item.show_url"
                                           class="aui-btn aui-btn-soft aui-btn-xs"
                                           title="{{ __('Faire l\'appel d\'absence') }}">
                                            <i class="fas fa-clipboard-check"></i>
                                            <span>{{ __('Appel') }}</span>
                                        </a>
                                    </template>

                                    <template x-if="!item.est_cloturee && (item.statut_counts?.A_VERIFIER || 0) > 0 && item.valider_confirmes_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                                :disabled="busyId === item.id"
                                                @click="runSeanceAction(item.id, item.valider_confirmes_url)"
                                                title="{{ __('Valider les confirmations apprenants') }}">
                                            <i class="fas fa-check-double"></i>
                                        </button>
                                    </template>

                                    <template x-if="!item.est_cloturee && item.cloturer_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                                :disabled="busyId === item.id"
                                                @click="runSeanceAction(item.id, item.cloturer_url, 'Clôturer cette séance (valider les confirmations et marquer les non-confirmés absents) ?')"
                                                title="{{ __('Clôturer la séance') }}">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </template>
                                    @section('seanceFormation-actions-secondary')
                                    @show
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

@once
<script>
window.seanceFormationTableActions = window.seanceFormationTableActions || function () {
    return {
        busyId: null,
        async runSeanceAction(id, url, confirmMsg = null) {
            if (!url) return;
            if (confirmMsg && !window.confirm(confirmMsg)) return;
            this.busyId = id;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({}),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    throw new Error(payload.message || 'Erreur lors de la mise à jour.');
                }
                if (window.Alpine?.store('activeUi')?.notify && payload.message) {
                    window.Alpine.store('activeUi').notify({ type: 'success', message: payload.message });
                }
                if (typeof this.fetchItems === 'function') {
                    await this.fetchItems(false);
                }
            } catch (err) {
                if (window.Alpine?.store('activeUi')?.notify) {
                    window.Alpine.store('activeUi').notify({ type: 'danger', message: err.message || 'Erreur réseau.' });
                }
            } finally {
                this.busyId = null;
            }
        },
    };
};
</script>
@endonce
@endsection
