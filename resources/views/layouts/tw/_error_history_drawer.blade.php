<x-ui.modal name="activeui-error-history"
            variant="drawer"
            size="lg"
            title="Journal des erreurs"
            subtitle="Erreurs récentes de votre session">
    <template x-if="$store.activeUi.errorHistory.length === 0">
        <x-ui.empty-state
            icon="fas fa-check-circle"
            title="Aucune erreur enregistrée"
            description="Les erreurs rencontrées pendant votre session apparaîtront ici afin de rester consultables." />
    </template>

    <div x-show="$store.activeUi.errorHistory.length > 0" class="space-y-3">
        <template x-for="entry in $store.activeUi.errorHistory" :key="entry.id">
            <div x-data="{ copied: false }"
                 class="rounded-lg border p-3 text-xs"
                 style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold" x-text="entry.title || 'Erreur'"></span>
                            <span class="aui-tabular text-[11px] opacity-80" x-text="entry.timestamp"></span>
                            <span x-show="entry.url"
                                  x-text="entry.url"
                                  class="truncate rounded px-1.5 py-0.5 font-mono text-[10px]"
                                  style="background-color: var(--aui-surface); color: var(--aui-text-muted);"></span>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button"
                                @click="$store.activeUi.copyText(entry.details ? `${entry.title || 'Erreur'} : ${entry.message}\n${entry.details}` : entry.message); copied = true; window.setTimeout(() => copied = false, 1500)"
                                class="aui-btn aui-btn-secondary aui-btn-xs"
                                aria-label="Copier l'erreur">
                            <i class="fas" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                            <span x-text="copied ? 'Copié' : 'Copier'"></span>
                        </button>
                        <button type="button"
                                @click="$store.activeUi.removeErrorHistoryItem(entry.id)"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                aria-label="Retirer cette erreur">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <p class="mt-2 select-text whitespace-pre-line break-words leading-relaxed"
                   x-text="entry.message"></p>

                <template x-if="entry.details">
                    <details class="mt-2 rounded border p-2"
                             style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                        <summary class="cursor-pointer text-[11px] font-medium">Détails techniques</summary>
                        <pre class="mt-1.5 max-h-48 overflow-y-auto select-text whitespace-pre-wrap break-words font-mono text-[11px]"
                             x-text="entry.details"></pre>
                    </details>
                </template>
            </div>
        </template>
    </div>

    <x-slot:footer>
        <button type="button"
                x-show="$store.activeUi.errorHistory.length > 0"
                @click="$store.activeUi.clearErrorHistory()"
                class="aui-btn aui-btn-danger-soft aui-btn-sm">
            <i class="fas fa-trash-alt"></i>
            <span>Tout effacer</span>
        </button>
        <button type="button"
                @click="$store.activeUi.closeModal('activeui-error-history')"
                class="aui-btn aui-btn-secondary aui-btn-sm">
            Fermer
        </button>
    </x-slot:footer>
</x-ui.modal>
