@props([
    'icon' => 'fas fa-chart-bar',
])

<div class="flex flex-wrap items-center gap-2">
    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs"
          style="background-color: var(--aui-surface-subtle); color: var(--aui-brand); border: 1px solid var(--aui-border);">
        <i class="{{ $icon }}"></i>
    </span>

    <div class="flex flex-wrap items-center gap-1.5">
        <template x-if="visibleStats.length === 0">
            <span class="aui-badge aui-badge-info aui-tabular">
                <i class="fas fa-database text-[10px]"></i>
                <span>{{ __('Total') }} :</span>
                <strong x-text="meta.total ?? 0"></strong>
            </span>
        </template>

        <template x-for="stat in visibleStats" :key="stat.code || stat.label">
            <button type="button"
                    class="aui-badge aui-tabular transition-all"
                    :class="[
                        stat.filterField && String(filters[stat.filterField] ?? '') === String(stat.filterValue)
                            ? 'aui-badge-brand ring-1 ring-inset'
                            : 'aui-badge-info',
                        stat.filterField ? 'cursor-pointer hover:brightness-95' : 'cursor-default'
                    ]"
                    @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                <i :class="(stat.icon || 'fas fa-chart-pie') + ' text-[10px]'"></i>
                <span x-text="stat.label"></span>
                <span>:</span>
                <strong x-text="stat.value ?? 0"></strong>
            </button>
        </template>

        <template x-if="overflowStats.length > 0">
            <div class="relative inline-block" x-data="{ open: false }" @click.outside="open = false">
                <button type="button"
                        class="aui-btn aui-btn-secondary aui-btn-xs"
                        @click="open = !open"
                        :aria-expanded="open ? 'true' : 'false'"
                        title="{{ __('Autres statistiques') }}">
                    <span>...</span>
                </button>
                <div x-show="open"
                     x-cloak
                     x-transition.opacity.duration.120ms
                     class="absolute left-0 z-30 mt-1.5 min-w-[13rem] overflow-hidden rounded-lg border py-1"
                     style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-md);">
                    <template x-for="extraStat in overflowStats" :key="extraStat.code || extraStat.label">
                        <button type="button"
                                class="flex w-full items-center justify-between gap-3 px-3 py-1.5 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                style="color: var(--aui-text);"
                                @click="open = false; extraStat.filterField ? applyFilterStat(extraStat.filterField, String(filters[extraStat.filterField] ?? '') === String(extraStat.filterValue) ? '' : extraStat.filterValue) : null">
                            <span class="inline-flex min-w-0 items-center gap-1.5 truncate">
                                <i :class="(extraStat.icon || 'fas fa-folder') + ' text-[11px]'" style="color: var(--aui-brand);"></i>
                                <span class="truncate" x-text="extraStat.label"></span>
                            </span>
                            <span class="aui-badge aui-badge-info aui-tabular shrink-0" x-text="extraStat.value ?? 0"></span>
                        </button>
                    </template>
                </div>
            </div>
        </template>

        <template x-if="hasActiveFilters">
            <button type="button"
                    @click="resetFilters()"
                    class="aui-btn aui-btn-warning-soft aui-btn-xs font-semibold"
                    title="{{ __('Cliquer pour supprimer le filtre') }}">
                <i class="fas fa-filter text-[10px]"></i>
                <span>{{ __('Supprimer filtre') }}</span>
                <i class="fas fa-times text-[10px]"></i>
            </button>
        </template>

        <template x-if="hasCustomSort">
            <button type="button"
                    @click="resetSort()"
                    class="aui-btn aui-btn-secondary aui-btn-xs"
                    title="{{ __('Réinitialiser le tri par défaut') }}">
                <i class="fas fa-sort text-[10px]"></i>
                <span>{{ __('Supprimer tri') }}</span>
                <i class="fas fa-times text-[10px]"></i>
            </button>
        </template>

        <template x-if="hasActiveFilters && pinFilterUrl">
            <button type="button"
                    @click="togglePinFilters()"
                    class="aui-btn aui-btn-xs"
                    :class="isFilterPinned ? 'aui-btn-soft' : 'aui-btn-secondary'"
                    :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'">
                <i class="fas fa-thumbtack text-[10px]"></i>
                <span x-text="isFilterPinned ? '{{ __('Fixé') }}' : '{{ __('Fixer') }}'"></span>
            </button>
        </template>

        <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5 text-xs" style="color: var(--aui-text-muted);">
            <span class="aui-spinner"></span>
            <span>{{ __('Chargement...') }}</span>
        </span>

        <span x-show="jobProgress.active" x-cloak class="aui-badge aui-badge-neutral aui-tabular">
            <i class="fas fa-cogs fa-spin text-[10px]"></i>
            <span x-text="jobProgress.label"></span>
            <span x-text="jobProgress.progress + '%'"></span>
        </span>
    </div>
</div>
