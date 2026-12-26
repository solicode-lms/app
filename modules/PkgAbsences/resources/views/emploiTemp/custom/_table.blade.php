@extends('PkgAbsences::emploiTemp._table')

@section('emploiTemp-table')
@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'emploiTemp';
@endphp
<div id="{{ $channelSlug }}-data-container" class="data-container relative" x-data="emploiTempTableActions()">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox" class="aui-checkbox check-all" :checked="isAllSelected" @change="toggleAll()" title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('Emploi du temps') }}</span>
                            <i class="fas text-[10px] opacity-60" :class="sort === 'titre' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('est_actif')" @click="toggleSort('est_actif')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('Statut & Automatisation') }}</span>
                            <i class="fas text-[10px] opacity-60" :class="sort === 'est_actif' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('emploiTemp-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="4" class="py-10 text-center" style="color: var(--aui-text-muted);">
                            <i class="fas fa-inbox mb-2 block text-xl opacity-60"></i>
                            <span class="text-sm">{{ __('Aucun enregistrement trouvé.') }}</span>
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

                        <td class="max-w-sm whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <strong class="text-sm" style="color: var(--aui-text);" x-text="item.titre || '—'"></strong>
                                <span class="aui-badge aui-badge-neutral aui-tabular"
                                      x-text="(item.nb_creneaux || 0) + ' ' + ((item.nb_creneaux || 0) > 1 ? 'créneaux' : 'créneau')"></span>
                                <template x-if="item.annee_label">
                                    <span class="aui-badge aui-badge-neutral" x-text="item.annee_label"></span>
                                </template>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs" style="color: var(--aui-text-muted);">
                                <span class="aui-tabular">
                                    <i class="far fa-calendar-alt mr-1"></i>
                                    {{ __('Du') }} <span x-text="item.date_debut_label || '—'"></span> {{ __('au') }} <span x-text="item.date_fin_label || '—'"></span>
                                </span>
                                <template x-if="item.formateur_label">
                                    <span><i class="fas fa-chalkboard-teacher mr-1"></i><span x-text="item.formateur_label"></span></span>
                                </template>
                            </div>
                        </td>

                        <td class="max-w-sm whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="aui-badge aui-badge-neutral">
                                    <span class="inline-block w-2 h-2 rounded-full"
                                          :style="{ backgroundColor: item.est_actif ? 'var(--aui-status-success-text)' : 'var(--aui-text-muted)' }"></span>
                                    <span x-text="item.est_actif ? '{{ __('Actif') }}' : '{{ __('Inactif') }}'"></span>
                                </span>
                                <span class="aui-badge aui-badge-neutral">
                                    <span class="inline-block w-2 h-2 rounded-full"
                                          :style="{ backgroundColor: item.auto_active ? 'var(--aui-status-success-text)' : 'var(--aui-text-muted)' }"></span>
                                    <span>{{ __('Absence auto :') }} <span x-text="item.auto_active ? '{{ __('Active') }}' : '{{ __('Manuelle') }}'"></span></span>
                                </span>
                            </div>
                            <div class="text-xs" style="color: var(--aui-text-muted);">
                                <template x-if="item.resume_groupes">
                                    <span><i class="far fa-clock mr-1"></i><span x-text="item.resume_groupes"></span></span>
                                </template>
                                <template x-if="!item.resume_groupes">
                                    <span>{{ __('Aucun créneau planifié') }}</span>
                                </template>
                            </div>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    <template x-if="permissions.show && canItem('view', item.id) && item.show_url">
                                        <a :href="item.show_url"
                                           class="aui-btn aui-btn-soft aui-btn-xs"
                                           title="{{ __('Voir et gérer les créneaux planifiés') }}">
                                            <i class="fas fa-calendar-week"></i>
                                            <span>{{ __('Créneaux') }}</span>
                                        </a>
                                    </template>

                                    <template x-if="!item.est_actif && permissions.edit && canItem('update', item.id) && item.activer_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                                :disabled="busyId === item.id"
                                                @click="runPostAction(item.id, item.activer_url, 'Activer cet emploi du temps ? L\'ancien emploi du temps actif sera automatiquement clôturé.')"
                                                title="{{ __('Activer cet emploi du temps (clôture l\'ancien actif)') }}">
                                            <i class="fas fa-power-off"></i>
                                        </button>
                                    </template>

                                    <template x-if="permissions.create && item.cloner_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                                :disabled="busyId === item.id"
                                                @click="runGetAction(item.id, item.cloner_url, 'Cloner cet emploi du temps (création inactive) ?')"
                                                title="{{ __('Cloner cet emploi du temps (création inactive)') }}">
                                            <i class="fas fa-clone"></i>
                                        </button>
                                    </template>
                                    @section('emploiTemp-actions-secondary')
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
            <select class="aui-select aui-select-sm w-auto" :value="perPage" @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span class="aui-tabular">
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span> {{ __('sur') }}
                <strong style="color: var(--aui-text);" x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="flex items-center gap-1">
                <li><button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" :disabled="(meta.current_page || 1) <= 1" @click="goToPage((meta.current_page || 1) - 1)">&laquo;</button></li>
                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li><button type="button" class="aui-btn aui-btn-xs aui-tabular" :class="p === meta.current_page ? 'aui-btn-primary' : 'aui-btn-secondary'" :disabled="p === '...'" @click="goToPage(p)" x-text="p"></button></li>
                </template>
                <li><button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" :disabled="(meta.current_page || 1) >= (meta.last_page || 1)" @click="goToPage((meta.current_page || 1) + 1)">&raquo;</button></li>
            </ul>
        </nav>
    </div>
</div>

@once
<script>
window.emploiTempTableActions = window.emploiTempTableActions || function () {
    return {
        busyId: null,
        async runPostAction(id, url, confirmMsg = null) {
            return this._exec(id, url, 'POST', confirmMsg);
        },
        async runGetAction(id, url, confirmMsg = null) {
            return this._exec(id, url, 'GET', confirmMsg);
        },
        async _exec(id, url, method, confirmMsg) {
            if (!url) return;
            if (confirmMsg && !window.confirm(confirmMsg)) return;
            this.busyId = id;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const opts = {
                    method,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                };
                if (method !== 'GET') {
                    opts.headers['Content-Type'] = 'application/json';
                    opts.headers['X-CSRF-TOKEN'] = csrf;
                    opts.body = JSON.stringify({});
                }
                const res = await fetch(url, opts);
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    throw new Error(payload.message || 'Erreur lors du traitement.');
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
