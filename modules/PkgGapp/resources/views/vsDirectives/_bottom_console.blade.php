{{-- ZONE 4 : VOLET INFÉRIEUR DOCKÉ (Console Gapp CLI | Problèmes | Aperçu Consolidé) --}}
<section x-show="bottomVisible"
         class="flex shrink-0 flex-col overflow-hidden"
         :style="{ height: bottomHeight + 'px', backgroundColor: 'var(--aui-surface)' }">
    <div class="flex h-8 shrink-0 items-center justify-between border-b px-2.5 select-none" style="border-color: var(--aui-border);">
        <div class="flex items-center gap-1">
            <button type="button" class="border-b-2 px-2.5 py-1.5 text-xs font-medium"
                    :style="bottomTab === 'console' ? { borderBottomColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 } : { borderBottomColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="bottomTab = 'console'">Console Gapp CLI</button>
            <button type="button" class="border-b-2 px-2.5 py-1.5 text-xs font-medium"
                    :style="bottomTab === 'problems' ? { borderBottomColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 } : { borderBottomColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="bottomTab = 'problems'">
                <span>Problèmes</span>
                <span class="aui-badge aui-badge-amber ml-1 text-[9px]" x-text="problemsList.length"></span>
            </button>
            <button type="button" class="border-b-2 px-2.5 py-1.5 text-xs font-medium"
                    :style="bottomTab === 'preview' ? { borderBottomColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 } : { borderBottomColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="bottomTab = 'preview'">Aperçu Consolidé</button>
        </div>
        <div class="flex items-center gap-1">
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" :disabled="cliRunning" @click="runCli('check:version')">check:version</button>
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="cliLogs = []">Vider</button>
            <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="bottomVisible = false" title="Masquer (Ctrl+J)">×</button>
        </div>
    </div>

    <div x-show="bottomTab === 'console'" class="vsd-terminal min-h-0 flex-1 overflow-y-auto p-2.5 text-xs leading-relaxed whitespace-pre-wrap"
         x-text="cliLogs.join('\n')"></div>

    <div x-show="bottomTab === 'problems'" class="min-h-0 flex-1 divide-y overflow-y-auto px-3 py-1" style="border-color: var(--aui-border);">
        <template x-if="!problemsList.length">
            <div class="py-4 text-center text-xs" style="color: var(--aui-text-muted);">Aucun problème détecté sur l'entité active.</div>
        </template>
        <template x-for="(p, idx) in problemsList" :key="'prb-' + idx">
            <button type="button" class="flex w-full items-center justify-between py-1.5 text-left hover:bg-[var(--aui-surface-hover)]" @click="p.action()">
                <div class="flex items-center gap-2">
                    <span class="aui-badge text-[9px]" :class="'aui-badge-' + p.severity" x-text="p.severity"></span>
                    <span x-text="p.label"></span>
                </div>
                <span class="text-[11px]" style="color: var(--aui-text-muted);">Aller →</span>
            </button>
        </template>
    </div>

    <pre x-show="bottomTab === 'preview'" class="vsd-terminal min-h-0 flex-1 overflow-y-auto p-2.5 text-xs leading-relaxed whitespace-pre-wrap"
         x-text="consolidatedPreview"></pre>
</section>
