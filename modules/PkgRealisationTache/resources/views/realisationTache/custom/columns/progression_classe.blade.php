<div class="min-w-[140px] max-w-[180px]" data-aui-col-progression-classe>
    <template x-if="item.progression_collective !== null && item.progression_collective !== undefined">
        <button type="button"
                data-aui-filter-tache-btn
                class="group block w-full space-y-1.5 rounded-md p-1 text-left transition-colors hover:bg-[var(--aui-surface-hover)]"
                :aria-pressed="(String(filters['tache_id'] || '') === String(item.tache_id)).toString()"
                :title="String(filters['tache_id'] || '') === String(item.tache_id) ? '{{ __('Afficher toutes les tâches du projet') }}' : '{{ __('Voir toutes les réalisations de cette tâche') }} (' + Math.round(item.progression_collective) + '%)'"
                @click.stop="if (item.affectation_projet_id && item.tache_id) { if (String(filters['tache_id'] || '') === String(item.tache_id)) { filters['tache_id'] = ''; applyFilters(); } else { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); } }">
            <div class="flex items-center justify-between text-xs aui-tabular">
                <strong class="font-semibold"
                        :style="{ color: item.progression_collective >= 60 ? 'var(--aui-status-success-text)' : (item.progression_collective >= 30 ? 'var(--aui-status-warning-text)' : 'var(--aui-text)') }"
                        x-text="Math.round(item.progression_collective) + '%'"></strong>
                <i class="fas fa-users text-[10px] transition-opacity"
                   :class="String(filters['tache_id'] || '') === String(item.tache_id) ? 'opacity-100' : 'opacity-0 group-hover:opacity-75'"
                   style="color: var(--aui-brand);"></i>
            </div>
            <div class="aui-progress">
                <div class="aui-progress-bar"
                     :style="{
                         width: Math.min(100, Math.max(0, Number(item.progression_collective || 0))) + '%',
                         backgroundColor: item.progression_collective >= 60 ? 'var(--aui-status-success)' : (item.progression_collective >= 30 ? 'var(--aui-status-warning)' : 'var(--aui-brand)')
                     }"></div>
            </div>
        </button>
    </template>
    <template x-if="item.progression_collective === null || item.progression_collective === undefined">
        <span class="text-xs" style="color: var(--aui-text-muted);">—</span>
    </template>
</div>
