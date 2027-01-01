<div class="space-y-2 rounded-lg border p-3 text-xs"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
     x-data="{ get rt() { return $store.rtModals?.get(channel) || {}; } }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex min-w-0 items-center gap-2 text-sm font-semibold" style="color: var(--aui-text);">
            <template x-if="rt.currentCachedItem?.()?.tache_number !== null && rt.currentCachedItem?.()?.tache_number !== undefined">
                <span class="inline-flex h-5 min-w-[1.5rem] shrink-0 items-center justify-center rounded-md border px-1 text-[11px] font-semibold aui-tabular"
                      style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text-secondary);"
                      x-text="rt.currentCachedItem().tache_number"></span>
            </template>
            <template x-if="rt.currentCachedItem?.()?.chapitre_url">
                <a :href="rt.currentCachedItem().chapitre_url"
                   target="_blank"
                   rel="noopener"
                   data-aui-tache-tutorial-link
                   class="group inline hover:underline"
                   style="color: var(--aui-text);"
                   title="{{ __('Ouvrir le tutoriel dans un nouvel onglet') }}">
                    <span x-text="rt.currentCachedItem()?.tache_display_title || rt.currentCachedItem()?.tache_titre || '—'"></span>
                    <i class="fas fa-external-link-alt ml-1.5 text-[10px] opacity-65 transition-opacity group-hover:opacity-100"
                       style="color: var(--aui-brand);"></i>
                </a>
            </template>
            <template x-if="!rt.currentCachedItem?.()?.chapitre_url">
                <span x-text="rt.currentCachedItem?.()?.tache_display_title || rt.currentCachedItem?.()?.tache_titre || '—'"></span>
            </template>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <template x-if="rt.currentCachedItem?.()?.tache_date_fin">
                <span class="aui-badge"
                      :class="rt.currentCachedItem()?.tache_deadline_is_late ? 'aui-badge-danger' : 'aui-badge-neutral'">
                    <i class="far fa-calendar-alt mr-1"></i>
                    <span x-text="rt.currentCachedItem().tache_date_fin"></span>
                </span>
            </template>
            <template x-if="rt.currentCachedItem?.()?.tache_bareme !== null && rt.currentCachedItem?.()?.tache_bareme !== undefined">
                <span class="aui-badge aui-badge-brand aui-tabular">
                    <i class="fas fa-star mr-1"></i>
                    {{ __('Barème :') }} <span x-text="rt.currentCachedItem().tache_bareme"></span>
                </span>
            </template>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5" style="color: var(--aui-text-muted);">
        <span>
            <i class="fas fa-project-diagram mr-1"></i>
            <strong>{{ __('Projet :') }}</strong>
            <span x-text="rt.currentCachedItem?.()?.projet_titre || '—'"></span>
        </span>
        <span>
            <i class="fas fa-user mr-1"></i>
            <strong>{{ __('Apprenant :') }}</strong>
            <span x-text="rt.currentCachedItem?.()?.apprenant_nom || '—'"></span>
        </span>
        <span class="inline-flex flex-wrap items-center gap-1">
            <i class="fas fa-users mr-0.5"></i>
            <strong>{{ __('Équipes :') }}</strong>
            <template x-if="(rt.currentCachedItem?.()?.equipes_apprenant || []).length === 0">
                <span>—</span>
            </template>
            <template x-for="eq in (rt.currentCachedItem?.()?.equipes_apprenant || [])" :key="eq.id">
                <span class="aui-syscolor-badge text-[10px]"
                      :data-syscolor="eq.color_slug || $store.activeUi.sysColorSlug(eq.color)"
                      x-text="eq.nom"></span>
            </template>
        </span>
    </div>
</div>
