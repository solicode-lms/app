@extends('PkgAbsences::seancePlanning._table')

@section('seancePlanning-table')
@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'seancePlanning';
@endphp
<div id="{{ $channelSlug }}-data-container" class="data-container relative" x-data="seancePlanningTableActions()">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox" class="aui-checkbox check-all" :checked="isAllSelected" @change="toggleAll()" title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('emploi_temps_id')" @click="toggleSort('emploi_temps_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgAbsences::emploiTemp.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60" :class="sort === 'emploi_temps_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th :class="sortClass('groupe_id')" @click="toggleSort('groupe_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60" :class="sort === 'groupe_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>{{ __('Jour') }}</th>
                    <th>{{ __('Séance') }}</th>
                    <th>{{ __('Formateur') }}</th>
                    <th>{{ __('Confirmée') }}</th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('seancePlanning-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 7 : 8 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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

                        @if(!$isMany)
                        <td class="max-w-xs whitespace-normal">
                            <span class="font-medium" style="color: var(--aui-text);" x-text="item.emploi_temps_label || item.emploiTemps_titre || '—'"></span>
                        </td>
                        @endif

                        <td>
                            <span class="aui-badge aui-badge-neutral" x-text="item.groupe_label || item.groupe_code || '—'"></span>
                        </td>

                        <td x-text="item.jour_semaine_label || '—'"></td>

                        <td>
                            <span class="aui-badge aui-badge-info aui-tabular font-semibold" x-text="item.code_seance || '—'"></span>
                        </td>

                        <td class="text-xs" style="color: var(--aui-text-secondary);" x-text="item.formateur_label || '—'"></td>

                        <td>
                            <template x-if="item.est_confirmee">
                                <span class="aui-badge aui-badge-success">{{ __('Oui') }}</span>
                            </template>
                            <template x-if="!item.est_confirmee">
                                <span class="aui-badge aui-badge-neutral">{{ __('Non') }}</span>
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    <template x-if="item.confirmer_url">
                                        <button type="button"
                                                class="aui-btn aui-btn-success aui-btn-icon-sm btn-lancer-planning"
                                                :disabled="launchingId === item.id"
                                                @click="lancerAppel(item)"
                                                title="{{ __('Confirmer et lancer l\'appel aujourd\'hui') }}">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </template>
                                    @section('seancePlanning-actions-secondary')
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
window.seancePlanningTableActions = window.seancePlanningTableActions || function () {
    return {
        launchingId: null,
        async lancerAppel(item) {
            if (!item || !item.confirmer_url) return;
            this.launchingId = item.id;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(item.confirmer_url, {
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
                    throw new Error(payload.message || 'Erreur lors du lancement.');
                }
                if (window.Alpine?.store('activeUi')?.notify && payload.message) {
                    window.Alpine.store('activeUi').notify({ type: 'success', message: payload.message });
                }
                if (payload.redirect_url) {
                    window.location.href = payload.redirect_url;
                }
            } catch (err) {
                if (window.Alpine?.store('activeUi')?.notify) {
                    window.Alpine.store('activeUi').notify({ type: 'danger', message: err.message || 'Erreur lors du lancement.' });
                }
            } finally {
                this.launchingId = null;
            }
        },
    };
};
</script>
@endonce
@endsection
