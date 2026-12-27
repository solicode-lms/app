{{-- Tiroir latéral (Drawer) : Directives modifiées non encore régénérées --}}
<div class="flex items-center justify-between gap-2 border-b px-4 py-3"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex min-w-0 items-center gap-2">
        <span class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
            <i class="fas fa-history" style="color: var(--aui-status-warning-text);"></i>
            <span>{{ __('Directives non générées') }}</span>
        </span>
        <span class="aui-badge aui-tabular"
              :class="$store.gappStudio.pendingTotalCount > 0 ? 'aui-badge-warning' : 'aui-badge-success'"
              x-text="$store.gappStudio.pendingTotalCount"></span>
    </div>
    <div class="flex items-center gap-1">
        <button type="button"
                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                @click="$store.gappStudio.refreshPendingChanges()"
                :disabled="$store.gappStudio.loadingPending"
                title="{{ __('Rafraîchir') }}">
            <i class="fas fa-sync-alt" :class="{ 'fa-spin': $store.gappStudio.loadingPending }"></i>
        </button>
        <button type="button"
                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                @click="$store.gappStudio.closePendingDrawer()"
                title="{{ __('Fermer') }}">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

{{-- Barre de filtre rapide --}}
<div class="flex items-center justify-between gap-2 border-b px-4 py-2"
     style="border-color: var(--aui-border); background-color: var(--aui-surface);"
     x-show="$store.gappStudio.pendingTotalCount > 0">
    <div class="aui-segmented" role="group">
        <button type="button"
                class="aui-segmented-btn text-xs"
                :class="{ 'is-active': $store.gappStudio.pendingFilterMode === 'all' }"
                @click="$store.gappStudio.pendingFilterMode = 'all'"
                x-text="'Toutes (' + $store.gappStudio.pendingSummary.total_models + ')'"></button>
        <button type="button"
                class="aui-segmented-btn text-xs"
                :class="{ 'is-active': $store.gappStudio.pendingFilterMode === 'current' }"
                x-show="$store.gappStudio.currentModel"
                @click="$store.gappStudio.pendingFilterMode = 'current'"
                x-text="$store.gappStudio.currentModel?.name || '{{ __('Active') }}'"></button>
    </div>
    <span class="text-[11px] aui-tabular" style="color: var(--aui-text-muted);"
          x-text="$store.gappStudio.pendingTotalCount + ' modif. · ' + $store.gappStudio.pendingSummary.total_models + ' entité(s)'"></span>
</div>

{{-- Liste des changements regroupés par entité + Projet --}}
<div class="flex-1 space-y-3 overflow-y-auto p-4">
    {{-- État vide (tout synchronisé) --}}
    <template x-if="$store.gappStudio.pendingTotalCount === 0">
        <div class="flex flex-col items-center justify-center rounded-xl border px-4 py-10 text-center"
             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <i class="fas fa-check-circle mb-2 text-2xl" style="color: var(--aui-status-success-text);"></i>
            <div class="text-xs font-semibold" style="color: var(--aui-text);">{{ __('Tout est synchronisé') }}</div>
            <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">
                {{ __('Aucune directive modifiée en attente de génération.') }}
            </p>
        </div>
    </template>

    {{-- Section Projet (`gapp/project.yaml`) --}}
    <template x-if="$store.gappStudio.pendingFilterMode === 'all' && ($store.gappStudio.pendingSummary.project_changes || []).length > 0">
        <div class="overflow-hidden rounded-xl border" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
            <div class="flex items-center justify-between gap-2 border-b px-3 py-2"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                    <i class="fas fa-globe" style="color: var(--aui-brand);"></i>
                    <span>{{ __('Projet') }}</span>
                    <code class="text-[10px]" style="color: var(--aui-text-muted);">project.yaml</code>
                </div>
                <span class="aui-badge aui-badge-info aui-tabular text-[10px]"
                      x-text="$store.gappStudio.pendingSummary.project_changes.length"></span>
            </div>
            <div class="divide-y" style="border-color: var(--aui-border);">
                <template x-for="ch in $store.gappStudio.pendingSummary.project_changes" :key="ch.change_key">
                    <div class="flex items-start justify-between gap-2 p-2.5 transition-colors hover:bg-[var(--aui-surface-hover)]">
                        <button type="button" class="min-w-0 flex-1 text-left" @click="$store.gappStudio.openDirectiveFromPending(null, ch)">
                            <div class="flex flex-wrap items-center gap-1">
                                <span class="aui-badge text-[10px]"
                                      :class="ch.action === 'added' ? 'aui-badge-success' : (ch.action === 'deleted' ? 'aui-badge-danger' : 'aui-badge-warning')"
                                      x-text="ch.action === 'added' ? '{{ __('Ajoutée') }}' : (ch.action === 'deleted' ? '{{ __('Supprimée') }}' : '{{ __('Modifiée') }}')"></span>
                                <code class="text-[11px] font-semibold" style="color: var(--aui-text);" x-text="ch.slug"></code>
                                <span class="aui-badge text-[9px]"
                                      :class="ch.is_implemented ? 'aui-badge-success' : 'aui-badge-warning'"
                                      x-text="ch.is_implemented ? '{{ addslashes(__('Implémenté')) }}' : '{{ addslashes(__("N'est pas implémenté")) }}'"></span>
                            </div>
                            <div class="mt-1 truncate font-mono text-[11px]" style="color: var(--aui-text-muted);">
                                <span x-text="ch.old_preview"></span>
                                <span class="mx-1">→</span>
                                <span class="font-semibold" style="color: var(--aui-text);" x-text="ch.new_preview"></span>
                            </div>
                        </button>
                        <button type="button"
                                x-show="ch.can_revert"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm shrink-0"
                                :disabled="$store.gappStudio.revertingChangeKey === ch.change_key"
                                @click.stop="$store.gappStudio.revertPendingChange(ch.change_key)"
                                title="{{ __('Annuler cette modification') }}">
                            <i class="fas fa-undo text-[11px]"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </template>

    {{-- Cartes par Entité --}}
    <template x-for="group in $store.gappStudio.filteredPendingGroups" :key="group.group_key">
        <div class="overflow-hidden rounded-xl border" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
            <div class="flex items-center justify-between gap-2 border-b px-3 py-2"
                 style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <strong class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="group.model_name"></strong>
                        <span class="aui-badge aui-badge-neutral text-[10px]" x-text="group.package_name"></span>
                        <span class="aui-badge aui-badge-warning aui-tabular text-[10px]" x-text="group.changes.length"></span>
                    </div>
                    <div class="mt-0.5 text-[10px]" style="color: var(--aui-text-muted);" x-show="group.last_generated_at"
                         x-text="'Dernière génération : ' + group.last_generated_at"></div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs"
                            x-show="group.model_id"
                            @click="$store.gappStudio.closePendingDrawer(); $store.gappStudio.selectModel(group.model_id)"
                            title="{{ __('Ouvrir cette entité') }}">
                        <i class="fas fa-folder-open"></i>
                    </button>
                    <button type="button"
                            class="aui-btn aui-btn-success aui-btn-xs"
                            x-show="group.model_id"
                            :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning"
                            @click="$store.gappStudio.generateEntityFromPending(group.model_id, group.model_name)"
                            title="{{ __('Exécuter gapp make:crud sur cette entité') }}">
                        <i class="fas fa-bolt"></i>
                        <span>{{ __('Générer') }}</span>
                    </button>
                </div>
            </div>

            <div class="divide-y" style="border-color: var(--aui-border);">
                <template x-for="ch in group.changes" :key="ch.change_key">
                    <div class="flex items-start justify-between gap-2 p-2.5 transition-colors hover:bg-[var(--aui-surface-hover)]">
                        <button type="button" class="min-w-0 flex-1 text-left" @click="$store.gappStudio.openDirectiveFromPending(group, ch)">
                            <div class="flex flex-wrap items-center gap-1">
                                <span class="aui-badge text-[10px]"
                                      :class="ch.action === 'added' ? 'aui-badge-success' : (ch.action === 'deleted' ? 'aui-badge-danger' : (ch.action === 'external_yaml' ? 'aui-badge-info' : 'aui-badge-warning'))"
                                      x-text="ch.action === 'added' ? '{{ __('Ajoutée') }}' : (ch.action === 'deleted' ? '{{ __('Supprimée') }}' : (ch.action === 'external_yaml' ? '{{ __('YAML externe') }}' : '{{ __('Modifiée') }}'))"></span>
                                <span class="aui-badge aui-badge-info text-[9px]"
                                      x-show="ch.external && ch.action !== 'external_yaml'">{{ __('Hors Studio') }}</span>
                                <span class="aui-badge aui-badge-neutral text-[10px]"
                                      x-text="ch.target_key ? (ch.scope + ' · ' + ch.target_key) : ch.scope"></span>
                                <code class="text-[11px] font-semibold" style="color: var(--aui-text);" x-text="ch.slug"></code>
                                <span class="aui-badge text-[9px]"
                                      x-show="ch.action !== 'external_yaml'"
                                      :class="ch.is_implemented ? 'aui-badge-success' : 'aui-badge-warning'"
                                      x-text="ch.is_implemented ? '{{ addslashes(__('Implémenté')) }}' : '{{ addslashes(__("N'est pas implémenté")) }}'"></span>
                            </div>
                            <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);" x-text="ch.title_fr"></div>
                            <div class="mt-1 truncate font-mono text-[11px]" style="color: var(--aui-text-muted);">
                                <span x-text="ch.old_preview"></span>
                                <span class="mx-1">→</span>
                                <span class="font-semibold" style="color: var(--aui-text);" x-text="ch.new_preview"></span>
                            </div>
                        </button>
                        <button type="button"
                                x-show="ch.can_revert"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm shrink-0"
                                :disabled="$store.gappStudio.revertingChangeKey === ch.change_key"
                                @click.stop="$store.gappStudio.revertPendingChange(ch.change_key)"
                                title="{{ __('Annuler cette modification') }}">
                            <i class="fas fa-undo text-[11px]"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>

{{-- Pied fixe du tiroir --}}
<div class="flex flex-wrap items-center justify-between gap-2 border-t px-4 py-3"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
     x-show="$store.gappStudio.pendingTotalCount > 0">
    <button type="button"
            class="aui-btn aui-btn-secondary aui-btn-xs"
            @click="$store.gappStudio.clearAllPendingChanges()">
        <i class="fas fa-broom"></i>
        <span>{{ __('Vider la liste') }}</span>
    </button>
    <button type="button"
            class="aui-btn aui-btn-primary aui-btn-sm"
            x-show="$store.gappStudio.pendingSummary.total_models > 0"
            :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning"
            @click="$store.gappStudio.generateAllPending()">
        <i class="fas fa-bolt"></i>
        <span x-text="'Générer tout (' + $store.gappStudio.pendingSummary.total_models + ')'"></span>
    </button>
</div>
