<div class="space-y-2.5 text-xs">
    <div>
        <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.ua_label || '—'"></div>
        <div class="mt-1 space-y-0.5" style="color: var(--aui-text-muted);">
            <div><strong>{{ __('Apprenant') }} :</strong> <span x-text="item.apprenant_label || '—'"></span></div>
            <div><strong>{{ __('Projet') }} :</strong> <span x-text="item.projet_label || '—'"></span></div>
            <div><strong>{{ __('Formateur') }} :</strong> <span x-text="item.formateur_label || '—'"></span></div>
            <div><strong>{{ __('Tâche') }} :</strong> <span x-text="item.tache_titre || '—'"></span></div>
            <div>
                <strong>{{ __('État') }} :</strong>
                <span class="aui-badge" :style="'background-color:' + (item.tache_etat_color || 'var(--aui-status-neutral)') + '; color: var(--aui-text-inverse);'" x-text="item.tache_etat_nom || '—'"></span>
            </div>
        </div>
    </div>

    <template x-if="item.remarque_html">
        <div class="rounded-md border px-2.5 py-2" style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);" x-html="item.remarque_html"></div>
    </template>

    <template x-if="item.prototype_summary">
        <div class="rounded-md border p-2.5 space-y-1.5" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <strong style="color: var(--aui-text);" x-text="item.prototype_summary.titre"></strong>
                <span class="aui-badge" :style="'background-color:' + (item.prototype_summary.etat_color || 'var(--aui-status-neutral)') + '; color: var(--aui-text-inverse);'" x-text="item.prototype_summary.etat_nom"></span>
            </div>
            <div class="flex flex-wrap items-center gap-3 aui-tabular">
                <span>{{ __('Note prototype') }} : <strong x-text="item.prototype_summary.note_fmt + ' / ' + item.prototype_summary.bareme"></strong></span>
                <span>{{ __('Proposition Projet') }} : <strong style="color: var(--aui-brand);" x-text="item.prototype_summary.proposition_note_fmt + ' / ' + item.prototype_summary.proposition_bareme"></strong></span>
                <template x-if="item.prototype_summary.is_live_coding">
                    <span class="aui-badge aui-badge-info"><i class="fas fa-code"></i> Live coding</span>
                </template>
            </div>
        </div>
    </template>

    <template x-if="(item.chapitres_list || []).length > 0">
        <div class="space-y-1 border-t pt-2" style="border-color: var(--aui-border);">
            <template x-for="rc in item.chapitres_list" :key="'rc-' + rc.id">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate" style="color: var(--aui-text-secondary);" x-text="rc.titre"></span>
                    <span class="aui-badge shrink-0" :style="'background-color:' + (rc.etat_color || 'var(--aui-status-neutral)') + '; color: var(--aui-text-inverse);'" x-text="rc.etat_nom"></span>
                </div>
            </template>
        </div>
    </template>

    <template x-if="(item.projet_taches_list || []).length > 0">
        <div class="space-y-1 border-t pt-2" style="border-color: var(--aui-border);">
            <template x-for="pt in item.projet_taches_list" :key="'pt-' + pt.id">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate" style="color: var(--aui-text-secondary);" x-text="pt.titre"></span>
                    <span class="aui-badge shrink-0" :style="'background-color:' + (pt.etat_color || 'var(--aui-status-neutral)') + '; color: var(--aui-text-inverse);'" x-text="pt.etat_nom"></span>
                </div>
            </template>
        </div>
    </template>
</div>
