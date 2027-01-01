<div class="space-y-2 py-0.5 text-xs">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <span class="text-sm font-semibold leading-snug" style="color: var(--aui-text);" x-text="item.ua_label || '—'"></span>
        <template x-if="Number(item.barem_qcm || 0) > 0">
            <span class="aui-badge aui-tabular shrink-0"
                  :class="Number(item.qcm_pourcentage || 0) >= 80 ? 'aui-badge-success' : (Number(item.qcm_pourcentage || 0) >= 50 ? 'aui-badge-warning' : 'aui-badge-danger')"
                  x-text="'QCM : ' + (item.note_qcm ?? 0) + ' / ' + item.barem_qcm"></span>
        </template>
    </div>

    <template x-if="(item.chapitres_list || []).length > 0">
        <div class="space-y-1.5 border-t pt-2" style="border-color: var(--aui-border);">
            <div class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                {{ __('Tutoriels liés (Réalisation Tâche)') }}
            </div>
            <template x-for="rc in item.chapitres_list" :key="'rc-ua-' + rc.id">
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
