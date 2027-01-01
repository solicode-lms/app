<div class="group/etat min-w-[165px] space-y-1.5 whitespace-normal py-0.5">
    <div class="flex items-center gap-1.5">
        <span class="aui-syscolor-badge"
              :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"
              :title="canInlineEdit(item, 'etat_realisation_tache_id') ? '{{ __('Double-cliquer pour modifier le statut') }}' : ''"
              x-text="item.etat_nom || '—'"></span>
        <template x-if="canInlineEdit(item, 'etat_realisation_tache_id')">
            <button type="button"
                    class="aui-btn aui-btn-ghost aui-btn-icon-sm opacity-0 transition-opacity group-hover/etat:opacity-100 focus:opacity-100"
                    @click.stop="startInlineEdit(item, 'etat_realisation_tache_id')"
                    title="{{ __('Modifier le statut rapidement') }}"
                    aria-label="{{ __('Modifier le statut rapidement') }}">
                <i class="fas fa-pen text-[10px]"></i>
            </button>
        </template>
    </div>

    <template x-if="item.is_rattrapage">
        <div>
            <span class="aui-badge aui-badge-warning text-[11px]" title="{{ __('Prototype passé par un rattrapage') }}">
                <i class="fas fa-exclamation-triangle mr-1 text-[10px]"></i>{{ __('Rattrapage') }}
            </span>
        </div>
    </template>

    <template x-for="rev in (item.revisions_before_priority || [])" :key="rev.id">
        <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-status-warning-text);" :title="'Révision : ' + rev.titre">
            <i class="fas fa-redo text-[10px]"></i>
            <span class="truncate" x-text="rev.titre"></span>
        </div>
    </template>

    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]" style="color: var(--aui-text-muted);">
        <template x-if="item.note !== null && item.note !== undefined">
            <span class="inline-flex items-center gap-1 font-medium aui-tabular" style="color: var(--aui-text);" :title="'Note : ' + item.note">
                <i :class="(item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'fas fa-exclamation-triangle' : 'fas fa-star'"
                   class="text-[10px]"
                   :style="{ color: (item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'var(--aui-status-warning-text)' : 'var(--aui-brand)' }"></i>
                <span x-text="item.note + ' / ' + (item.bareme_total_notes ?? item.tache_bareme ?? 0)"></span>
            </span>
        </template>
        <template x-if="item.last_modified_human">
            <span class="inline-flex items-center gap-1" title="{{ __('Date de dernière modification') }}">
                <i class="far fa-clock text-[10px]"></i>
                <span x-text="item.last_modified_human"></span>
            </span>
        </template>
    </div>

    <template x-if="item.apprenant_live_coding">
        <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-brand);" title="{{ __('Apprenant chargé de live coding') }}">
            <i class="fas fa-laptop-code text-[10px]"></i>
            <span x-text="item.apprenant_live_coding"></span>
        </div>
    </template>
</div>
