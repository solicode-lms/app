<div class="flex items-center justify-between gap-2 border-b px-4 py-3"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex items-center gap-2">
        <span class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
            <i class="fas fa-book" style="color: var(--aui-brand);"></i>
            <span>{{ __('Catalogue de directives') }}</span>
        </span>
        <span class="aui-badge aui-badge-info" x-text="$store.gappStudio.currentGuide?.scope || '—'"></span>
    </div>
    <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="$store.gappStudio.closeDrawer()" title="{{ __('Fermer le guide') }}">
        <i class="fas fa-times"></i>
    </button>
</div>

<div class="flex-1 overflow-y-auto p-4">
    <template x-if="$store.gappStudio.currentGuide">
        <div class="space-y-3">
            <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="$store.gappStudio.currentGuide.title_fr || $store.gappStudio.currentGuide.name"></div>
            <div class="flex items-center justify-between gap-2">
                <code class="text-xs font-semibold" style="color: var(--aui-brand);" x-text="$store.gappStudio.currentGuide.name"></code>
                <span class="aui-badge" :class="$store.gappStudio.currentGuide.is_implemented ? 'aui-badge-success' : 'aui-badge-warning'"
                      x-text="$store.gappStudio.currentGuide.is_implemented ? '{{ addslashes(__('Implémenté')) }}' : '{{ addslashes(__("N'est pas implémenté")) }}'"></span>
            </div>
            <div class="text-xs" style="color: var(--aui-text-muted);"
                 x-text="($store.gappStudio.currentGuide.scope || '') + ' · ' + ($store.gappStudio.currentGuide.groupe || '') + ' · ' + ($store.gappStudio.currentGuide.type || '')"></div>
            <p class="text-xs leading-relaxed" style="color: var(--aui-text);" x-text="$store.gappStudio.currentGuide.description || '—'"></p>
            <div class="rounded-lg border p-2.5 text-xs" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <strong style="color: var(--aui-text);">{{ __('Aide saisie :') }}</strong>
                <span style="color: var(--aui-text-muted);" x-text="$store.gappStudio.currentGuide.aide_saisie || '—'"></span>
            </div>
            <div class="space-y-2" x-show="$store.gappStudio.currentGuide.example_value">
                <div class="text-xs font-semibold" style="color: var(--aui-text);">{{ __('Exemple recommandé :') }}</div>
                <pre class="overflow-x-auto rounded-lg border p-2.5 text-xs"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                     x-text="$store.gappStudio.currentGuide.example_value"></pre>
                <button type="button" class="aui-btn aui-btn-soft aui-btn-sm w-full justify-center" @click="$store.gappStudio.applyGuideExample()">
                    <i class="fas fa-magic"></i>
                    <span>{{ __("Appliquer l'exemple") }}</span>
                </button>
            </div>
        </div>
    </template>
</div>
