<div x-data="gappStudioCliDock">
    <div class="modal fade" id="gapp-studio-batch-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title font-weight-bold mb-0">
                        <i class="fas fa-layer-group mr-2"></i>{{ __('Génération par lot multi-modèles (make:crud)') }}
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body small">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.4rem;">
                        <div class="btn-group btn-group-xs">
                            <button type="button" class="btn btn-outline-warning text-dark font-weight-bold" @click="selectBatchPreset('dirty')">
                                <i class="fas fa-dot-circle mr-1"></i>
                                <span x-text="'Modèles modifiés (' + $store.gappStudio.dirtyCount + ')'"></span>
                            </button>
                            <button type="button" class="btn btn-outline-info" @click="selectBatchPreset('v3')">{{ __('Tous les V3') }}</button>
                            <button type="button" class="btn btn-outline-secondary" @click="selectBatchPreset('none')">{{ __('Tout décocher') }}</button>
                        </div>
                        <span class="badge badge-primary" x-text="selectedBatchModelIds.length + ' sélectionné(s)'"></span>
                    </div>

                    <div class="border rounded p-2" style="max-height: 320px; overflow-y: auto;">
                        <template x-for="pkg in ($store.gappStudio.catalog || [])" :key="'batch-pkg-' + pkg.id">
                            <div class="mb-2">
                                <div class="font-weight-bold text-info border-bottom pb-1 mb-1" x-text="pkg.name"></div>
                                <div class="row no-gutters">
                                    <template x-for="m in pkg.models" :key="'batch-m-' + m.id">
                                        <div class="col-md-4 col-sm-6 pr-2 py-1">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox"
                                                       class="custom-control-input"
                                                       :id="'batch-chk-' + m.id"
                                                       :checked="selectedBatchModelIds.includes(Number(m.id))"
                                                       @change="toggleBatchModel(m.id)">
                                                <label class="custom-control-label" :for="'batch-chk-' + m.id">
                                                    <span x-text="m.name"></span>
                                                    <span class="badge badge-warning text-dark ml-1" x-show="$store.gappStudio.isModelDirty(m.id)">Modifié</span>
                                                </label>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="custom-control custom-checkbox mt-3">
                        <input type="checkbox" class="custom-control-input" id="gapp-batch-export-after" x-model="exportAfterGenerate">
                        <label class="custom-control-label font-weight-bold" for="gapp-batch-export-after">
                            {{ __('Exporter db_schemas/ (gapp meta:export .) après la génération') }}
                        </label>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="button"
                            class="btn btn-sm btn-primary text-white font-weight-bold"
                            @click="runBatchGenerate()"
                            :disabled="selectedBatchModelIds.length === 0 || $store.gappStudio.cliRunning">
                        <i class="fas fa-bolt mr-1"></i>
                        <span x-text="'Lancer la génération (' + selectedBatchModelIds.length + ')'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="gapp-studio-custom-warn-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning py-2">
                    <h6 class="modal-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-exclamation-triangle mr-2"></i>{{ __('Personnalisations détectées avant régénération') }}
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body small">
                    <p class="mb-2">
                        {{ __('Le modèle') }} <strong x-text="$store.gappStudio.currentModel?.name || ''"></strong>
                        {{ __('possède des fichiers personnalisés ou Base* déverrouillés :') }}
                    </p>
                    <ul class="mb-2 pl-3">
                        <template x-for="f in [...($store.gappStudio.currentAudit.affichage_files || []), ...($store.gappStudio.currentAudit.traitement_files || []), ...($store.gappStudio.currentAudit.unlocked_base_files || [])]" :key="f">
                            <li><code x-text="f"></code></li>
                        </template>
                    </ul>
                    <p class="text-muted mb-0">{{ __('Confirmez-vous le lancement de gapp make:crud ?') }}</p>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold" @click="confirmPendingCli()">
                        {{ __('Confirmer make:crud') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Console CLI persistante ancrée en bas de page et redimensionnable -->
    <div class="gapp-studio-dock">
        <div class="gapp-console-resizer"
             x-show="$store.gappStudio.consoleOpen"
             @mousedown.prevent="startConsoleResize($event)"
             title="{{ __('Glisser pour ajuster la hauteur de la console') }}">
            <div class="gapp-console-resizer-bar"></div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between px-3 py-1" style="min-height: 38px; gap: 0.4rem;">
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <button type="button"
                        class="btn btn-xs"
                        :class="$store.gappStudio.consoleOpen ? 'btn-info text-white' : 'btn-outline-light'"
                        @click="$store.gappStudio.consoleOpen = !$store.gappStudio.consoleOpen">
                    <i class="fas fa-terminal mr-1"></i>{{ __('Console CLI') }}
                    <i class="fas ml-1" :class="$store.gappStudio.consoleOpen ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
                </button>
                <span class="small text-light" x-show="$store.gappStudio.cliRunning">
                    <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Exécution CLI en cours...') }}
                </span>
                <span class="small text-muted d-none d-md-inline" x-show="!$store.gappStudio.cliRunning && $store.gappStudio.dirtyCount > 0">
                    <i class="fas fa-info-circle text-warning mr-1"></i>
                    <span x-text="$store.gappStudio.dirtyCount + ' modèle(s) modifié(s) en base — cliquez Exporter ou Générer.'"></span>
                </span>
            </div>

            <div class="d-flex align-items-center" style="gap: 0.3rem;">
                <div class="btn-group btn-group-xs mr-1" x-show="$store.gappStudio.consoleOpen">
                    <button type="button" class="btn btn-xs btn-outline-light" @click="setConsoleHeight(180)">S</button>
                    <button type="button" class="btn btn-xs btn-outline-light" @click="setConsoleHeight(300)">M</button>
                    <button type="button" class="btn btn-xs btn-outline-light" @click="setConsoleHeight(440)">L</button>
                </div>
                <button type="button"
                        class="btn btn-xs btn-outline-info"
                        @click="requestCli('meta:status')"
                        :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning">
                    <i class="fas fa-sync-alt mr-1"></i>meta:status
                </button>
                <button type="button" class="btn btn-xs btn-outline-light" x-show="$store.gappStudio.consoleOpen" @click="$store.gappStudio.cliLogs = ''">
                    {{ __('Vider') }}
                </button>
                <button type="button" class="btn btn-xs btn-outline-light" x-show="$store.gappStudio.consoleOpen" @click="$store.gappStudio.consoleOpen = false">
                    <i class="fas fa-times mr-1"></i>{{ __('Masquer') }}
                </button>
            </div>
        </div>

        <div class="gapp-studio-console-body"
             x-show="$store.gappStudio.consoleOpen"
             x-ref="cliConsole"
             :style="'height:' + $store.gappStudio.consoleHeight + 'px'"
             x-text="$store.gappStudio.cliLogs"></div>
    </div>
</div>
