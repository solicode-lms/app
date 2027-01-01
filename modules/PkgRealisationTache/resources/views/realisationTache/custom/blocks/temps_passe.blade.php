<div x-data="{ get rt() { return $store.rtModals?.get(channel) || {}; } }">
    <div class="mb-1 flex items-center justify-between gap-2">
        <span class="aui-label mb-0">{{ __('Temps passé de travail') }}</span>
        <template x-if="rt.currentCachedItem?.()?.temps_passe_en_cours">
            <span class="aui-badge aui-badge-success text-[10px]">
                <i class="fas fa-circle mr-1 text-[7px]"></i>{{ __('En cours') }}
            </span>
        </template>
    </div>
    <div data-aui-task-work-duration
         class="flex min-h-[38px] items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm"
         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <span class="inline-flex items-center gap-2 font-semibold aui-tabular" style="color: var(--aui-text);">
            <i class="far fa-clock" style="color: var(--aui-brand);"></i>
            <span x-text="rt.currentCachedItem?.()?.temps_passe_humain || '0min'"></span>
        </span>
        <span class="text-xs"
              style="color: var(--aui-text-muted);"
              x-text="(rt.currentCachedItem?.()?.temps_passe_sessions || 0) > 0
                  ? ((rt.currentCachedItem?.()?.temps_passe_sessions === 1) ? '1 session' : rt.currentCachedItem().temps_passe_sessions + ' sessions')
                  : '{{ __('Non démarrée') }}'"></span>
    </div>
</div>
