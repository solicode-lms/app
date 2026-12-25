<div class="card card-outline card-info mb-0" x-data="gappStudioExplorer">
    <div class="card-header p-2 bg-light">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="small font-weight-bold text-muted text-uppercase">{{ __('Explorateur') }}</span>
            <button type="button" class="btn btn-xs btn-light border" @click="$store.gappStudio.toggleExplorer()" title="{{ __('Replier') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="input-group input-group-sm mb-2">
            <div class="input-group-prepend">
                <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
            </div>
            <input type="text" class="form-control" x-model="search" placeholder="{{ __('Filtrer...') }}">
        </div>
        <div class="d-flex flex-wrap" style="gap: 0.25rem;" role="group">
            <button type="button" class="btn btn-xs" style="flex: 1 1 auto;" :class="explorerFilter === 'all' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'" @click="explorerFilter = 'all'">{{ __('Tous') }}</button>
            <button type="button" class="btn btn-xs" style="flex: 1 1 auto;" :class="explorerFilter === 'V3' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'" @click="explorerFilter = 'V3'">V3</button>
            <button type="button" class="btn btn-xs" style="flex: 1 1 auto;" :class="explorerFilter === 'V1' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'" @click="explorerFilter = 'V1'">V1</button>
            <button type="button" class="btn btn-xs" style="flex: 1 1 auto;" :class="explorerFilter === 'custom' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'" @click="explorerFilter = 'custom'">Custom</button>
            <button type="button" class="btn btn-xs" style="flex: 1 1 100%;" :class="explorerFilter === 'dirty' ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-secondary'" @click="explorerFilter = 'dirty'">
                <i class="fas fa-dot-circle mr-1" style="font-size: 0.65rem;"></i>
                <span x-text="$store.gappStudio.dirtyCount > 0 ? ('Modifiés (' + $store.gappStudio.dirtyCount + ')') : '{{ __('Modifiés (0)') }}'"></span>
            </button>
        </div>
    </div>

    <div class="card-body p-0 gapp-studio-scroll">
        <template x-if="filteredCatalog.length === 0">
            <div class="p-3 text-center text-muted small">{{ __('Aucun modèle correspondant.') }}</div>
        </template>

        <template x-for="pkg in filteredCatalog" :key="pkg.id">
            <div>
                <button type="button"
                        class="btn btn-light btn-sm btn-block text-left d-flex justify-content-between align-items-center border-bottom rounded-0 font-weight-bold px-2 py-2"
                        @click="togglePackageCollapse(pkg.id)">
                    <span class="text-truncate">
                        <i class="fas mr-1 text-muted" :class="collapsedPackages[pkg.id] ? 'fa-chevron-right' : 'fa-chevron-down'"></i>
                        <span x-text="pkg.name"></span>
                    </span>
                    <span class="badge badge-light border" x-text="pkg.gapp_version || ('(' + pkg.models_count + ')')"></span>
                </button>

                <div x-show="!collapsedPackages[pkg.id]">
                    <template x-for="m in pkg.models" :key="m.id">
                        <div class="gapp-studio-model-item d-flex justify-content-between align-items-center px-2 py-2 border-bottom small"
                             :class="{ 'is-active': Number($store.gappStudio.selectedModelId) === Number(m.id) }"
                             @click="$store.gappStudio.selectModel(m.id)">
                            <div class="text-truncate mr-1">
                                <span class="d-inline-block rounded-circle mr-1"
                                      style="width: 8px; height: 8px; background: #f59e0b;"
                                      x-show="$store.gappStudio.isModelDirty(m.id)"
                                      title="{{ __('Modifications non exportées') }}"></span>
                                <i class="fas mr-1 text-muted" :class="m.icone || 'fa-table'"></i>
                                <span x-text="m.name"></span>
                                <template x-if="m.affichage_custom || m.traitement_custom">
                                    <i class="fas fa-sliders-h text-info ml-1" title="{{ __('Personnalisations custom/') }}"></i>
                                </template>
                            </div>
                            <span class="badge"
                                  :class="m.gapp_mode === 'V3' ? 'badge-success' : (m.gapp_mode === 'V1' ? 'badge-warning text-dark' : 'badge-secondary')"
                                  x-text="m.gapp_mode"></span>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
