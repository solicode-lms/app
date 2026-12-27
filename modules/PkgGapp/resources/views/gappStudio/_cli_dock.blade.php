<div x-data="gappStudioCliDock">
    {{-- Modale Génération Batch multi-modèles --}}
    <x-ui.modal
        id="gapp-studio-batch-modal"
        name="gapp-studio-batch-modal"
        :title="__('Génération par lot multi-modèles (make:crud)')"
        size="lg"
        :flush="true"
    >
        <div class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 space-y-3 overflow-y-auto p-5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="selectBatchPreset('dirty')">
                            <i class="fas fa-dot-circle"></i>
                            <span x-text="'Modèles modifiés (' + $store.gappStudio.dirtyCount + ')'"></span>
                        </button>
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="selectBatchPreset('crud')">{{ __('Tous les CRUDs') }}</button>
                        <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="selectBatchPreset('none')">{{ __('Tout décocher') }}</button>
                    </div>
                    <span class="aui-badge aui-badge-brand aui-tabular" x-text="selectedBatchModelIds.length + ' sélectionné(s)'"></span>
                </div>

                <div class="max-h-80 space-y-3 overflow-y-auto rounded-lg border p-3"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <template x-for="pkg in ($store.gappStudio.catalog || [])" :key="'batch-pkg-' + pkg.id">
                        <div class="space-y-1.5">
                            <div class="border-b pb-1 text-xs font-semibold" style="border-color: var(--aui-border); color: var(--aui-brand);" x-text="pkg.name"></div>
                            <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 md:grid-cols-3">
                                <template x-for="m in pkg.models" :key="'batch-m-' + m.id">
                                    <label :for="'batch-chk-' + m.id" class="inline-flex cursor-pointer items-center gap-1.5 py-0.5" style="color: var(--aui-text);">
                                        <input type="checkbox"
                                               class="aui-checkbox"
                                               :id="'batch-chk-' + m.id"
                                               :checked="selectedBatchModelIds.includes(Number(m.id))"
                                               @change="toggleBatchModel(m.id)">
                                        <span class="truncate" x-text="m.name"></span>
                                        <span class="aui-badge aui-badge-warning text-[10px]" x-show="$store.gappStudio.isModelDirty(m.id)">Modifié</span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <label for="gapp-batch-export-after" class="inline-flex cursor-pointer items-center gap-2 font-medium" style="color: var(--aui-text);">
                    <input type="checkbox" class="aui-checkbox" id="gapp-batch-export-after" x-model="exportAfterGenerate">
                    <span>{{ __('Synchroniser le schéma SQL (gapp sync .) avant la génération') }}</span>
                </label>
            </div>

            <div class="aui-modal-footer justify-end">
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="closeBatchModal()">{{ __('Annuler') }}</button>
                <button type="button"
                        class="aui-btn aui-btn-primary aui-btn-sm"
                        @click="runBatchGenerate()"
                        :disabled="selectedBatchModelIds.length === 0 || $store.gappStudio.cliRunning">
                    <i class="fas fa-bolt"></i>
                    <span x-text="'Lancer la génération (' + selectedBatchModelIds.length + ')'"></span>
                </button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Modale Avertissement fichiers custom avant make:crud --}}
    <x-ui.modal
        id="gapp-studio-custom-warn-modal"
        name="gapp-studio-custom-warn-modal"
        :title="__('Personnalisations détectées avant régénération')"
        size="md"
        :flush="true"
    >
        <div class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 space-y-3 overflow-y-auto p-5 text-xs">
                <div class="rounded-lg border p-3"
                     style="background-color: var(--aui-status-warning-bg); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);">
                    <i class="fas fa-exclamation-triangle mr-1.5"></i>
                    {{ __('Le modèle') }} <strong x-text="$store.gappStudio.currentModel?.name || ''"></strong>
                    {{ __('possède des fichiers personnalisés ou Base* déverrouillés :') }}
                </div>
                <ul class="list-disc space-y-1 pl-5" style="color: var(--aui-text);">
                    <template x-for="f in [...($store.gappStudio.currentAudit.affichage_files || []), ...($store.gappStudio.currentAudit.traitement_files || []), ...($store.gappStudio.currentAudit.unlocked_base_files || [])]" :key="f">
                        <li><code x-text="f"></code></li>
                    </template>
                </ul>
                <p style="color: var(--aui-text-muted);">{{ __('Confirmez-vous le lancement de gapp make:crud ?') }}</p>
            </div>

            <div class="aui-modal-footer justify-end">
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="closeWarnModal()">{{ __('Annuler') }}</button>
                <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="confirmPendingCli()">
                    <i class="fas fa-bolt"></i>
                    <span>{{ __('Confirmer make:crud') }}</span>
                </button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Console CLI persistante ancrée en bas de page et redimensionnable --}}
    <div class="gapp-studio-dock"
         :class="$store.activeUi.sidebarCollapsed ? 'lg:left-[4.5rem]' : 'lg:left-64'">
        <div class="gapp-console-resizer"
             x-show="$store.gappStudio.consoleOpen"
             @mousedown.prevent="startConsoleResize($event)"
             title="{{ __('Glisser pour ajuster la hauteur de la console') }}">
            <div class="gapp-console-resizer-bar"></div>
        </div>

        <div class="flex min-h-[38px] flex-wrap items-center justify-between gap-2 px-3 py-1">
            <div class="flex items-center gap-2">
                <button type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                        :class="$store.gappStudio.consoleOpen ? 'border-sky-500 bg-sky-600 text-white' : 'border-slate-600 bg-slate-800 text-slate-200 hover:bg-slate-700'"
                        @click="$store.gappStudio.consoleOpen = !$store.gappStudio.consoleOpen">
                    <i class="fas fa-terminal"></i>
                    <span>{{ __('Console CLI') }}</span>
                    <i class="fas text-[10px]" :class="$store.gappStudio.consoleOpen ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
                </button>
                <span class="text-xs text-slate-200" x-show="$store.gappStudio.cliRunning">
                    <i class="fas fa-spinner fa-spin mr-1 text-sky-400"></i>{{ __('Exécution CLI en cours...') }}
                </span>
                <span class="hidden text-xs text-slate-400 md:inline" x-show="!$store.gappStudio.cliRunning && $store.gappStudio.dirtyCount > 0">
                    <i class="fas fa-info-circle mr-1 text-amber-400"></i>
                    <span x-text="$store.gappStudio.dirtyCount + ' entité(s) modifiée(s) dans gapp/entities/ — cliquez Générer.'"></span>
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <div class="inline-flex items-center gap-0.5" x-show="$store.gappStudio.consoleOpen">
                    <button type="button" class="rounded border border-slate-600 px-1.5 py-0.5 text-[11px] text-slate-200 hover:bg-slate-700" @click="setConsoleHeight(180)">S</button>
                    <button type="button" class="rounded border border-slate-600 px-1.5 py-0.5 text-[11px] text-slate-200 hover:bg-slate-700" @click="setConsoleHeight(300)">M</button>
                    <button type="button" class="rounded border border-slate-600 px-1.5 py-0.5 text-[11px] text-slate-200 hover:bg-slate-700" @click="setConsoleHeight(440)">L</button>
                </div>
                <button type="button"
                        class="inline-flex items-center gap-1 rounded-md border border-emerald-500/70 bg-emerald-600/20 px-2.5 py-1 text-xs font-medium text-emerald-200 hover:bg-emerald-600/35 disabled:opacity-40"
                        x-show="$store.gappStudio.currentModel"
                        @click="requestCli('make:crud')"
                        :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning"
                        :title="$store.gappStudio.canExecuteCli ? '{{ __('Exécuter gapp make:crud') }}' : '{{ __('Exécution CLI réservée aux rôles root ou gapp') }}'">
                    <i class="fas fa-bolt"></i>
                    <span x-text="'make:crud ' + ($store.gappStudio.currentModel?.name || '')"></span>
                </button>
                <button type="button"
                        class="inline-flex items-center gap-1 rounded-md border border-sky-500/60 px-2 py-1 text-xs text-sky-300 hover:bg-sky-500/15 disabled:opacity-40"
                        @click="requestCli('sync')"
                        :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning">
                    <i class="fas fa-sync-alt"></i>
                    <span>gapp sync</span>
                </button>
                <button type="button"
                        class="rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-200 hover:bg-slate-700"
                        x-show="$store.gappStudio.consoleOpen"
                        @click="$store.gappStudio.cliLogs = ''">
                    {{ __('Vider') }}
                </button>
                <button type="button"
                        class="inline-flex items-center gap-1 rounded-md border border-slate-600 px-2 py-1 text-xs text-slate-200 hover:bg-slate-700"
                        x-show="$store.gappStudio.consoleOpen"
                        @click="$store.gappStudio.consoleOpen = false">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Masquer') }}</span>
                </button>
            </div>
        </div>

        <div class="gapp-studio-console-body"
             x-show="$store.gappStudio.consoleOpen"
             x-ref="cliConsole"
             :style="{ height: $store.gappStudio.consoleHeight + 'px' }"
             x-text="$store.gappStudio.cliLogs"></div>
    </div>
</div>
