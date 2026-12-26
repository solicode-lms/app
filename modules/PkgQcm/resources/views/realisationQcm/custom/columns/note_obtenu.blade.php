<div class="space-y-1.5">
    <template x-if="item.note_obtenu !== null && item.note_obtenu !== undefined && item.note_obtenu !== ''">
        <div class="flex flex-wrap items-baseline gap-1.5 aui-tabular">
            <span class="text-sm font-bold"
                  :style="Number(item.note_bareme || 0) > 0
                      ? ((Number(item.note_obtenu) / Number(item.note_bareme)) * 100 >= 50
                          ? 'color: var(--aui-status-success-text);'
                          : 'color: var(--aui-status-danger-text);')
                      : 'color: var(--aui-text);'"
                  x-text="Number(item.note_obtenu).toFixed(2)"></span>
            <template x-if="Number(item.note_bareme || 0) > 0">
                <span class="text-xs" style="color: var(--aui-text-muted);" x-text="'/ ' + Number(item.note_bareme).toFixed(0)"></span>
            </template>
            <template x-if="Number(item.note_bareme || 0) <= 0">
                <span class="aui-badge aui-badge-neutral text-[10px]">{{ __('Historique') }}</span>
            </template>
        </div>
    </template>
    <template x-if="item.note_obtenu === null || item.note_obtenu === undefined || item.note_obtenu === ''">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>

    <template x-if="item.auto_note_details">
        <div class="min-w-[160px] rounded-md border p-1.5 text-[11px]"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <div class="mb-1 flex items-center gap-1" style="color: var(--aui-text-muted);">
                <i class="fas fa-magic text-[10px]"></i>
                <span>{{ __('Auto-calcul actif') }}</span>
            </div>
            <template x-if="item.auto_note_details.prototype">
                <div class="flex items-center justify-between gap-2 aui-tabular" :title="item.auto_note_details.prototype.titre">
                    <span style="color: var(--aui-text-secondary);">{{ __('Prototype :') }}</span>
                    <span class="font-semibold"
                          :style="item.auto_note_details.prototype.note === null
                              ? 'color: var(--aui-text-muted);'
                              : (Number(item.auto_note_details.prototype.note) >= Number(item.auto_note_details.prototype.bareme || 20) / 2
                                  ? 'color: var(--aui-status-success-text);'
                                  : 'color: var(--aui-status-danger-text);')"
                          x-text="(item.auto_note_details.prototype.note ?? '-') + ' / ' + (item.auto_note_details.prototype.bareme ?? 20)"></span>
                </div>
            </template>
            <template x-if="item.auto_note_details.projet">
                <div class="mt-1 flex items-center justify-between gap-2 border-t pt-1 aui-tabular"
                     style="border-color: var(--aui-border);"
                     :title="item.auto_note_details.projet.titre">
                    <span style="color: var(--aui-text-secondary);">{{ __('Projet :') }}</span>
                    <span class="font-semibold"
                          :style="item.auto_note_details.projet.note === null
                              ? 'color: var(--aui-text-muted);'
                              : (Number(item.auto_note_details.projet.note) >= Number(item.auto_note_details.projet.bareme || 20) / 2
                                  ? 'color: var(--aui-status-success-text);'
                                  : 'color: var(--aui-status-danger-text);')"
                          x-text="(item.auto_note_details.projet.note ?? '-') + ' / ' + (item.auto_note_details.projet.bareme ?? 20)"></span>
                </div>
            </template>
        </div>
    </template>
</div>
