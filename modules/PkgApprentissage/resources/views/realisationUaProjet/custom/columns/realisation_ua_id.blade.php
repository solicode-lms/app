<div class="space-y-2 py-0.5 text-xs">
    <span class="block text-sm font-semibold leading-snug" style="color: var(--aui-text);" x-text="item.ua_label || '—'"></span>

    <template x-if="item.prototype_summary">
        <div class="space-y-1 rounded-md border px-2.5 py-1.5"
             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
            <div class="flex flex-wrap items-center justify-between gap-1.5">
                <strong style="color: var(--aui-text);" x-text="item.prototype_summary.titre"></strong>
                <span class="aui-badge text-[10px]"
                      :class="item.prototype_summary.is_live_coding ? 'aui-badge-info' : 'aui-badge-neutral'"
                      x-text="item.prototype_summary.etat_nom"></span>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-[11px] aui-tabular">
                <span>{{ __('Note prototype') }} : <strong x-text="item.prototype_summary.note_fmt + ' / ' + item.prototype_summary.bareme"></strong></span>
                <span>{{ __('Proposition Projet') }} : <strong style="color: var(--aui-brand);" x-text="item.prototype_summary.proposition_note_fmt + ' / ' + item.prototype_summary.proposition_bareme"></strong></span>
            </div>
        </div>
    </template>

    <template x-if="(item.chapitres_list || []).length > 0">
        <div class="space-y-1.5 border-t pt-2" style="border-color: var(--aui-border);">
            <div class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                {{ __('Tutoriels liés (Réalisation Tâche)') }}
            </div>
            <template x-for="rc in item.chapitres_list" :key="'rc-uap-' + rc.id">
                <div class="space-y-1 rounded-md border px-2.5 py-1.5"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <span class="font-medium leading-snug" style="color: var(--aui-text);" x-text="rc.titre || '—'"></span>
                        <div class="inline-flex shrink-0 flex-wrap items-center gap-1">
                            <span class="aui-badge text-[10px]"
                                  :class="rc.is_validated ? 'aui-badge-success' : 'aui-badge-neutral'">
                                <i class="fas mr-1 text-[9px]" :class="rc.is_validated ? 'fa-check-circle' : 'fa-clock'"></i>
                                <span x-text="rc.validation_label || (rc.is_validated ? '{{ __('Validé') }}' : '{{ __('Non Validé') }}')"></span>
                            </span>
                            <template x-if="rc.etat_nom">
                                <span class="aui-syscolor-badge text-[10px]"
                                      :data-syscolor="rc.etat_color_slug || $store.activeUi.sysColorSlug(rc.etat_color)"
                                      x-text="rc.etat_nom"></span>
                            </template>
                        </div>
                    </div>
                    <template x-if="rc.comment_excerpt">
                        <div class="border-l-2 pl-2 text-[11px] leading-snug"
                             style="border-color: var(--aui-brand); color: var(--aui-text-secondary);">
                            <i class="fas fa-thumbtack mr-1 text-[9px]" style="color: var(--aui-brand);"></i>
                            <span x-text="rc.comment_excerpt"></span>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </template>
</div>
