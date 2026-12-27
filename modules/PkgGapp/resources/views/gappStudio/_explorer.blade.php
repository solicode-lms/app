<div class="aui-card overflow-hidden" x-data="gappStudioExplorer">
    <div class="space-y-2 border-b p-2.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">{{ __('Explorateur') }}</span>
            <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="$store.gappStudio.toggleExplorer()" title="{{ __('Replier') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="relative flex items-center">
            <span class="pointer-events-none absolute left-2.5 text-xs" style="color: var(--aui-text-muted);">
                <i class="fas fa-search"></i>
            </span>
            <input type="text" class="aui-input aui-input-sm pl-7" x-model="search" placeholder="{{ __('Filtrer...') }}">
        </div>

        <div class="grid grid-cols-3 gap-1" role="group">
            <button type="button" class="aui-btn aui-btn-xs justify-center" :class="explorerFilter === 'all' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = 'all'">{{ __('Tous') }}</button>
            <button type="button" class="aui-btn aui-btn-xs justify-center" :class="explorerFilter === 'crud' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = 'crud'" title="{{ __('Entités avec CRUD généré (full_crud / embedded_crud)') }}">CRUD</button>
            <button type="button" class="aui-btn aui-btn-xs justify-center" :class="explorerFilter === 'yaml' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = 'yaml'" title="{{ __('Entités stockées en YAML (storage_driver: yaml)') }}">YAML</button>
            <button type="button" class="aui-btn aui-btn-xs justify-center" :class="explorerFilter === 'view' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = 'view'" title="{{ __('Modèles avec Custom View Blade') }}">
                <i class="fas fa-palette text-[10px]"></i><span>View</span>
            </button>
            <button type="button" class="aui-btn aui-btn-xs justify-center" :class="explorerFilter === 'code' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = 'code'" title="{{ __('Modèles avec Custom Code PHP') }}">
                <i class="fas fa-cogs text-[10px]"></i><span>Code</span>
            </button>
            <button type="button" class="aui-btn aui-btn-xs justify-center" :class="explorerFilter === 'unlocked' ? 'aui-btn-danger' : 'aui-btn-secondary'" @click="explorerFilter = 'unlocked'" title="{{ __('Modèles avec verrou Base* ouvert') }}">
                <i class="fas fa-unlock-alt text-[10px]"></i><span>Lock</span>
            </button>
            <button type="button" class="aui-btn aui-btn-xs col-span-3 justify-center" :class="explorerFilter === 'dirty' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = 'dirty'">
                <i class="fas fa-dot-circle text-[10px]"></i>
                <span x-text="$store.gappStudio.dirtyCount > 0 ? ('Modifiés (' + $store.gappStudio.dirtyCount + ')') : '{{ __('Modifiés (0)') }}'"></span>
            </button>
        </div>
    </div>

    <div class="gapp-studio-scroll">
        <template x-if="filteredCatalog.length === 0">
            <div class="p-4 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun modèle correspondant.') }}</div>
        </template>

        <template x-for="pkg in filteredCatalog" :key="pkg.id">
            <div>
                <button type="button"
                        class="flex w-full items-center justify-between gap-2 border-b px-2.5 py-2 text-left text-xs font-semibold transition-colors hover:bg-[var(--aui-surface-hover)]"
                        style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                        @click="togglePackageCollapse(pkg.id)">
                    <span class="truncate">
                        <i class="fas mr-1.5 text-[10px]" style="color: var(--aui-text-muted);" :class="collapsedPackages[pkg.id] ? 'fa-chevron-right' : 'fa-chevron-down'"></i>
                        <span x-text="pkg.name"></span>
                    </span>
                    <span class="aui-badge aui-badge-neutral aui-tabular shrink-0 text-[10px]" x-text="pkg.gapp_version || ('(' + pkg.models_count + ')')"></span>
                </button>

                <div x-show="!collapsedPackages[pkg.id]">
                    <template x-for="m in pkg.models" :key="m.id">
                        <div class="gapp-studio-model-item flex items-center justify-between gap-1.5 border-b px-2.5 py-2 text-xs"
                             style="border-color: var(--aui-border); color: var(--aui-text);"
                             :class="{ 'is-active': Number($store.gappStudio.selectedModelId) === Number(m.id) }"
                             @click="$store.gappStudio.selectModel(m.id)">
                            <div class="min-w-0 truncate">
                                <span class="mr-1 inline-block h-2 w-2 rounded-full"
                                      style="background-color: var(--aui-status-warning-text);"
                                      x-show="$store.gappStudio.isModelDirty(m.id)"
                                      title="{{ __('Modifications non exportées') }}"></span>
                                <i class="fas mr-1 text-[11px]" style="color: var(--aui-text-muted);" :class="m.icone || 'fa-table'"></i>
                                <span x-text="m.name"></span>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <template x-if="(m.unlocked_count || 0) > 0">
                                    <span class="aui-badge aui-badge-danger aui-tabular text-[10px]" :title="m.unlocked_count + ' fichier(s) Base* déverrouillé(s)'">
                                        <i class="fas fa-unlock-alt"></i>
                                    </span>
                                </template>
                                <template x-if="(m.custom_view_count || 0) > 0">
                                    <span class="aui-badge aui-tabular text-[10px]"
                                          :class="m.affichage_all_validated ? 'aui-badge-success' : 'aui-badge-brand'"
                                          :title="m.custom_view_count + ' Custom View (Blade)'"
                                          x-text="'V:' + m.custom_view_count"></span>
                                </template>
                                <template x-if="(m.custom_code_count || 0) > 0">
                                    <span class="aui-badge aui-tabular text-[10px]"
                                          :class="m.traitement_all_validated ? 'aui-badge-success' : 'aui-badge-info'"
                                          :title="m.custom_code_count + ' Custom Code (PHP)'"
                                          x-text="'C:' + m.custom_code_count"></span>
                                </template>
                                <template x-if="m.storage_driver === 'yaml'">
                                    <span class="aui-badge aui-badge-info text-[10px]" title="{{ __('Stockage YAML natif') }}">YAML</span>
                                </template>
                                <span class="aui-badge text-[10px]"
                                      :class="m.generation_mode === 'full_crud' ? 'aui-badge-success' : (m.generation_mode === 'embedded_crud' ? 'aui-badge-brand' : 'aui-badge-neutral')"
                                      x-text="m.generation_mode === 'full_crud' ? 'CRUD' : (m.generation_mode === 'embedded_crud' ? 'Emb.' : (m.generation_mode === 'business_only' ? 'Métier' : '—'))"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
