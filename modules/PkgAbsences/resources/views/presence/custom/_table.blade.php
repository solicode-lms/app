@extends('PkgAbsences::presence._table')

@section('presence-table')
@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'presence';
@endphp
<div id="{{ $channelSlug }}-data-container" class="data-container relative" x-data="presenceTableActions()">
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
                    <th :class="sortClass('apprenant_id')" @click="toggleSort('apprenant_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('Apprenant') }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'apprenant_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>{{ __('Séance') }}</th>
                    <th>{{ __('État') }}</th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('presence-table-tbody')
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
                            <div class="font-semibold text-sm" style="color: var(--aui-text);" x-text="item.apprenant_label || '—'"></div>
                            <div class="text-xs mt-0.5" style="color: var(--aui-text-muted);">
                                <template x-if="item.confirme_apprenant_heure">
                                    <span>
                                        <i class="fas fa-check mr-1" style="color: var(--aui-status-info-text);"></i>
                                        <span>{{ __('Confirmé à') }} <span class="aui-tabular" x-text="item.confirme_apprenant_heure"></span></span>
                                    </span>
                                </template>
                                <template x-if="!item.confirme_apprenant_heure">
                                    <span>{{ __('Non confirmé par l\'apprenant') }}</span>
                                </template>
                            </div>
                        </td>

                        <td class="max-w-xs whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1.5 mb-0.5">
                                <span class="aui-badge aui-badge-neutral font-semibold aui-tabular" x-text="item.code_seance || '—'"></span>
                                <strong class="text-sm aui-tabular" style="color: var(--aui-text);" x-text="item.date_seance_label || '—'"></strong>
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

                        <td class="max-w-xs whitespace-normal">
                            <span class="aui-badge presence-statut-badge"
                                  :class="'aui-badge-' + (item.statut?.badge || 'neutral')"
                                  :data-presence-id="item.id">
                                <i :class="item.statut?.icon || 'fas fa-circle'"></i>
                                <span x-text="item.statut?.label || '—'"></span>
                            </span>
                            <template x-if="item.activite_tache?.label">
                                <div class="text-xs mt-1"
                                     :style="{ color: item.activite_tache.has_activity ? 'var(--aui-brand)' : 'var(--aui-text-muted)' }">
                                    <i class="fas fa-tasks mr-1"></i>
                                    <span x-text="item.activite_tache.label"></span>
                                </div>
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    <template x-if="item.peut_faire_appel && item.changer_statut_url">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button"
                                                    class="aui-btn aui-btn-icon-sm btn-presence-statut"
                                                    :class="item.statut?.code === 'PRESENT' ? 'aui-btn-success' : 'aui-btn-soft'"
                                                    :disabled="updatingPresenceId === item.id"
                                                    @click="changerStatut(item, true)"
                                                    title="{{ __('Marquer comme présent') }}">
                                                <i class="fas fa-user-check"></i>
                                            </button>
                                            <button type="button"
                                                    class="aui-btn aui-btn-icon-sm btn-presence-statut"
                                                    :class="item.statut?.code === 'ABSENT' ? 'aui-btn-danger-soft' : 'aui-btn-soft'"
                                                    :disabled="updatingPresenceId === item.id"
                                                    @click="changerStatut(item, false)"
                                                    title="{{ __('Marquer comme absent') }}">
                                                <i class="fas fa-user-times"></i>
                                            </button>
                                        </div>
                                    </template>
                                    @section('presence-actions-secondary')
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
window.presenceTableActions = window.presenceTableActions || function () {
    return {
        updatingPresenceId: null,
        async changerStatut(item, estPresent) {
            if (!item || !item.changer_statut_url) return;
            this.updatingPresenceId = item.id;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(item.changer_statut_url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ est_present: Boolean(estPresent) }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(payload.message || 'Erreur lors de la mise à jour.');
                }
                if (window.Alpine?.store('activeUi')?.notify && payload.message) {
                    window.Alpine.store('activeUi').notify({ type: 'success', message: payload.message });
                }
                window.dispatchEvent(new CustomEvent('pkgabsences:presence-updated'));
                if (typeof this.fetchItems === 'function') {
                    await this.fetchItems(false);
                }
            } catch (err) {
                if (window.Alpine?.store('activeUi')?.notify) {
                    window.Alpine.store('activeUi').notify({ type: 'danger', message: err.message || 'Erreur réseau.' });
                }
            } finally {
                this.updatingPresenceId = null;
            }
        },
    };
};
</script>
@endonce
@endsection
