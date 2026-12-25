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
                            <span x-text="'Modèles modifiés (' + dirtyCount + ')'"></span>
                        </button>
                        <button type="button" class="btn btn-outline-info" @click="selectBatchPreset('v3')">
                            {{ __('Tous les V3') }}
                        </button>
                        <button type="button" class="btn btn-outline-secondary" @click="selectBatchPreset('none')">
                            {{ __('Tout décocher') }}
                        </button>
                    </div>
                    <span class="badge badge-primary" x-text="selectedBatchModelIds.length + ' sélectionné(s)'"></span>
                </div>

                <div class="border rounded p-2" style="max-height: 320px; overflow-y: auto;">
                    <template x-for="pkg in catalog" :key="'batch-pkg-' + pkg.id">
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
                                                <span class="badge badge-warning text-dark ml-1" x-show="isModelDirty(m.id)">Modifié</span>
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
                        :disabled="selectedBatchModelIds.length === 0 || cliRunning">
                    <i class="fas fa-bolt mr-1"></i>
                    <span x-text="'Lancer la génération (' + selectedBatchModelIds.length + ')'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
