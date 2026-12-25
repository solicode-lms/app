<div class="stats-summary d-flex align-items-center flex-wrap">
    <h5 class="mb-0 mr-3"><i class="{{ $icon ?? 'fas fa-chart-bar text-info' }}"></i></h5>
    <div class="stats-summary-items d-flex align-items-center flex-wrap">
        <template x-if="visibleStats.length === 0">
            <span class="badge badge-info mr-2 p-1 mb-1">
                <i class="fas fa-database mr-1"></i>
                {{ __('Total') }} : <span x-text="meta.total ?? 0"></span>
            </span>
        </template>

        <template x-for="stat in visibleStats" :key="stat.code || stat.label">
            <span class="badge mr-2 p-1 mb-1"
                  :class="stat.filterField ? (String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? 'badge-primary' : 'badge-info') : 'badge-info'"
                  :style="stat.filterField ? 'cursor: pointer;' : ''"
                  @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                <i :class="(stat.icon || 'fas fa-chart-pie') + ' mr-1'"></i>
                <span x-text="stat.label"></span> : <span x-text="stat.value ?? 0"></span>
            </span>
        </template>

        <template x-if="overflowStats.length > 0">
            <div class="dropdown d-inline-block mr-2 mb-1">
                <button type="button"
                        class="btn btn-xs btn-outline-info dropdown-toggle py-0 px-2"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false"
                        title="{{ __('Autres statistiques') }}">
                    ...
                </button>
                <div class="dropdown-menu dropdown-menu-left">
                    <template x-for="extraStat in overflowStats" :key="extraStat.code || extraStat.label">
                        <a href="#"
                           class="dropdown-item d-flex justify-content-between align-items-center small"
                           @click.prevent="extraStat.filterField ? applyFilterStat(extraStat.filterField, String(filters[extraStat.filterField] ?? '') === String(extraStat.filterValue) ? '' : extraStat.filterValue) : null">
                            <span>
                                <i :class="(extraStat.icon || 'fas fa-folder') + ' mr-1 text-info'"></i>
                                <span x-text="extraStat.label"></span>
                            </span>
                            <span class="badge badge-info ml-3" x-text="extraStat.value ?? 0"></span>
                        </a>
                    </template>
                </div>
            </div>
        </template>

        <template x-if="hasActiveFilters">
            <button type="button"
                    @click="resetFilters()"
                    class="btn btn-xs btn-warning mr-2 mb-1 px-2 py-1 font-weight-bold d-inline-flex align-items-center"
                    title="{{ __('Cliquer pour supprimer le filtre') }}">
                <i class="fas fa-filter mr-1"></i>
                <span>{{ __('Supprimer filtre') }}</span>
                <i class="fas fa-times ml-2"></i>
            </button>
        </template>

        <template x-if="hasCustomSort">
            <button type="button"
                    @click="resetSort()"
                    class="btn btn-xs btn-outline-secondary mr-2 mb-1 px-2 py-1 d-inline-flex align-items-center"
                    title="{{ __('Réinitialiser le tri par défaut') }}">
                <i class="fas fa-sort mr-1"></i>
                <span>{{ __('Supprimer tri') }}</span>
                <i class="fas fa-times ml-2"></i>
            </button>
        </template>

        <template x-if="hasActiveFilters && pinFilterUrl">
            <button type="button"
                    @click="togglePinFilters()"
                    class="btn btn-xs mr-2 mb-1 px-2 py-1 d-inline-flex align-items-center"
                    :class="isFilterPinned ? 'btn-info' : 'btn-outline-info'"
                    :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'">
                <i class="fas fa-thumbtack mr-1"></i>
                <span x-text="isFilterPinned ? '{{ __('Fixé') }}' : '{{ __('Fixer') }}'"></span>
            </button>
        </template>

        <span x-show="loading" x-cloak class="text-muted small ml-1">
            <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Chargement...') }}
        </span>

        <span x-show="jobProgress.active" x-cloak class="badge badge-secondary ml-1 p-1">
            <i class="fas fa-cogs fa-spin mr-1"></i>
            <span x-text="jobProgress.label"></span>
            <span x-text="jobProgress.progress + '%'"></span>
        </span>
    </div>
</div>
