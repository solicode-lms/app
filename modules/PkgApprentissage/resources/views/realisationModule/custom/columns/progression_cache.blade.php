<div class="space-y-1.5">
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="aui-badge"
              :style="'background-color:' + (item.etat_color || 'var(--aui-status-neutral)') + '; color: var(--aui-text-inverse);'"
              x-text="item.etat_nom || '—'"></span>
        <template x-if="Number(item.bareme_non_evalue_cache || 0) > 0">
            <span class="aui-badge aui-badge-warning aui-tabular" title="{{ __('En attente d\'évaluation') }}">
                <i class="fas fa-hourglass-half"></i>
                <span x-text="'À évaluer : ' + item.bareme_non_evalue_cache + ' Pts'"></span>
            </span>
        </template>
    </div>

    <x-ui.progression-segments />

    <div class="flex flex-wrap items-center gap-3 text-[11px]" style="color: var(--aui-text-muted);">
        <template x-if="item.taux_rythme_cache">
            <span class="inline-flex items-center gap-1 aui-tabular" :title="item.lecture_pedagogique || ''">
                <i class="fas"
                   :class="Number(item.taux_rythme_cache) < 20 ? 'fa-bed' : (Number(item.taux_rythme_cache) < 40 ? 'fa-walking' : (Number(item.taux_rythme_cache) < 60 ? 'fa-running' : (Number(item.taux_rythme_cache) < 80 ? 'fa-biking' : 'fa-rocket')))"></i>
                <span x-text="'Rythme : ' + item.taux_rythme_cache + ' %'"></span>
            </span>
        </template>
        <template x-if="item.dernier_update_human">
            <span class="inline-flex items-center gap-1">
                <i class="fas fa-history text-[10px]"></i>
                <span x-text="item.dernier_update_human"></span>
            </span>
        </template>
    </div>
</div>
