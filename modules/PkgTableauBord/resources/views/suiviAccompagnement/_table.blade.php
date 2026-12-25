{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'suiviAccompagnement';
@endphp

@section('suiviAccompagnement-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive" id="{{ $channelSlug }}-crud-card-body">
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
                    <th>
                        {{ __('Apprenant / Tâche') }}
                    </th>
                    <th :class="sortClass('type_remediation')" @click="toggleSort('type_remediation')">
                        {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')) }}
                    </th>
                    <th>
                        {{ __('Diagnostic / Constat') }}
                    </th>
                    <th class="text-center" :class="sortClass('est_traite')" @click="toggleSort('est_traite')">
                        {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')) }}
                    </th>
                    <th :class="sortClass('traite_le')" @click="toggleSort('traite_le')">
                        {{ ucfirst(__('PkgTableauBord::suiviAccompagnement.traite_le')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('suiviAccompagnement-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 7 : 7 }}" class="text-center py-4 text-muted">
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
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

                        <td style="white-space: normal; max-width: 240px;">
                                @if(view()->exists('PkgTableauBord::suiviAccompagnement.custom.columns.apprenant_tache'))
                                    @include('PkgTableauBord::suiviAccompagnement.custom.columns.apprenant_tache')
                                @else
                                    <div class="d-flex flex-column" style="gap: 2px;">
                                        <span class="font-weight-bold" x-show="item.realisationTache_id" x-text="item.realisationTache_id"></span>
                                        <span class="small text-muted" x-show="item.formateur_nom" x-text="item.formateur_nom"></span>
                                    </div>
                                @endif
                        </td>

                        <td style="white-space: normal; max-width: 240px;"
                            :class="{ 'editable-cell': canInlineEdit(item, 'type_remediation') }"
                            data-gapp-inline-field="type_remediation"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'type_remediation')">
                            <template x-if="isInlineEditing(item.id, 'type_remediation')">
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           class="form-control form-control-sm"
                                           :data-gapp-inline-input="item.id + '-type_remediation'"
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
                            <template x-if="!isInlineEditing(item.id, 'type_remediation')">
                                <span x-text="item.type_remediation || '—'"></span>
                            </template>
                        </td>

                        <td style="white-space: normal; max-width: 240px;">
                                @if(view()->exists('PkgTableauBord::suiviAccompagnement.custom.columns.suivi_notes'))
                                    @include('PkgTableauBord::suiviAccompagnement.custom.columns.suivi_notes')
                                @else
                                    <div class="d-flex flex-column" style="gap: 2px;">
                                        <span class="font-weight-bold" x-text="item.diagnostic || '—'"></span>
                                        <span class="small text-muted" x-show="item.constat_accompagnement" x-text="item.constat_accompagnement || '—'"></span>
                                    </div>
                                @endif
                        </td>

                        <td class="text-center"
                            :class="{ 'editable-cell': canInlineEdit(item, 'est_traite') }"
                            data-gapp-inline-field="est_traite"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'est_traite')">
                            <template x-if="isInlineEditing(item.id, 'est_traite')">
                                <div class="d-inline-flex align-items-center"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-est_traite'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="btn-group" role="group">
                                        <button type="button"
                                                class="btn btn-xs"
                                                :class="inlineEdit.value ? 'btn-success' : 'btn-outline-success'"
                                                @click="inlineEdit.value = true; commitInlineEdit()"
                                                :disabled="inlineEdit.saving">
                                            {{ __('Oui') }}
                                        </button>
                                        <button type="button"
                                                class="btn btn-xs"
                                                :class="!inlineEdit.value ? 'btn-secondary' : 'btn-outline-secondary'"
                                                @click="inlineEdit.value = false; commitInlineEdit()"
                                                :disabled="inlineEdit.saving">
                                            {{ __('Non') }}
                                        </button>
                                    </div>
                                    <button type="button"
                                            class="btn btn-xs btn-default ml-1"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'est_traite')">
                                <span class="badge"
                                      :class="item.est_traite ? 'badge-success' : 'badge-secondary'"
                                      x-text="item.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </template>
                        </td>

                        <td
                            :class="{ 'editable-cell': canInlineEdit(item, 'traite_le') }"
                            data-gapp-inline-field="traite_le"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'traite_le')">
                            <template x-if="isInlineEditing(item.id, 'traite_le')">
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           class="form-control form-control-sm"
                                           placeholder="YYYY-MM-DD"
                                           :data-gapp-inline-input="item.id + '-traite_le'"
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
                            <template x-if="!isInlineEditing(item.id, 'traite_le')">
                                <span x-text="item.traite_le || '—'"></span>
                            </template>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-secondary-group">
                                    @section('suiviAccompagnement-actions-secondary')
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['suiviAccompagnement-actions-secondary']);
                                            }, $__env, $__env))();
                                        }
                                    @endphp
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
                @show
                @php
                    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                        (\Closure::bind(function () {
                            unset($this->sections['suiviAccompagnement-table-tbody']);
                        }, $__env, $__env))();
                    }
                @endphp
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
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['suiviAccompagnement-actions-secondary'], $this->sections['suiviAccompagnement-table-tbody'], $this->sections['suiviAccompagnement-table']);
        }, $__env, $__env))();
    }
@endphp
