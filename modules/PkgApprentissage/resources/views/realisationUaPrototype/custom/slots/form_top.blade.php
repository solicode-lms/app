<div x-show="mode === 'edit' && entityId"
     x-cloak
     x-data="{
         get currentRow() {
             const crudEl = document.getElementById('{{ $channelSlug }}-crud');
             const grid = (crudEl && window.Alpine) ? window.Alpine.$data(crudEl) : null;
             return Array.isArray(grid?.items) ? (grid.items.find((it) => Number(it.id) === Number(entityId)) || null) : null;
         }
     }">
    <template x-if="currentRow">
        <div class="space-y-2 rounded-lg border p-3 text-xs"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="currentRow.ua_label || '—'"></div>
                <span class="aui-badge aui-badge-brand aui-tabular" x-show="Number(currentRow.bareme_num || 0) > 0">
                    {{ __('Barème :') }} <span x-text="currentRow.bareme_num"></span>
                </span>
            </div>
            <template x-if="currentRow.criteres_html">
                <div class="border-t pt-2 leading-relaxed" style="border-color: var(--aui-border); color: var(--aui-text-secondary);" x-html="currentRow.criteres_html"></div>
            </template>
            <template x-if="(currentRow.chapitres_list || []).length > 0">
                <div class="space-y-1.5 border-t pt-2" style="border-color: var(--aui-border);">
                    <div class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                        {{ __('Tutoriels liés (Réalisation Tâche)') }}
                    </div>
                    <template x-for="rc in currentRow.chapitres_list" :key="'form-top-rc-' + rc.id">
                        <div class="space-y-1 rounded-md border px-2.5 py-1.5"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="rc.titre || '—'"></span>
                                <span class="aui-badge text-[10px]" :class="rc.is_validated ? 'aui-badge-success' : 'aui-badge-neutral'">
                                    <i class="fas mr-1 text-[9px]" :class="rc.is_validated ? 'fa-check-circle' : 'fa-clock'"></i>
                                    <span x-text="rc.validation_label"></span>
                                </span>
                            </div>
                            <template x-if="rc.comment_excerpt">
                                <div class="border-l-2 pl-2 text-[11px]"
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
    </template>
</div>
