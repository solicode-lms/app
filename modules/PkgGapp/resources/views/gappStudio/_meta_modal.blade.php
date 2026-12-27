<div x-data="gappStudioMetaModal">
    @include('PkgGapp::gappStudio.svg._group_svg')
    @include('PkgGapp::gappStudio.svg._subgroup_svg')
    @include('PkgGapp::gappStudio.svg._meta_svg')

    <template x-teleport="body">
        <div id="gapp-studio-meta-modal"
             x-show="isOpen"
             x-cloak
             @keydown.escape.window="if (isOpen) close()"
             class="fixed inset-0"
             :class="isOpen ? 'pointer-events-auto' : 'pointer-events-none'"
             :style="{ zIndex: 1050 }"
             role="dialog"
             aria-modal="true">

            {{-- Backdrop --}}
            <div x-show="isOpen"
                 x-transition.opacity.duration.150ms
                 @click="close()"
                 class="fixed inset-0 z-0"
                 style="background-color: var(--aui-backdrop);"></div>

            <div @click.self="close()" class="fixed inset-0 z-10 flex items-center justify-center p-3">
                <div x-show="isOpen"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-120"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative flex flex-col overflow-hidden border transition-all duration-150"
                     :class="isFullscreen ? 'gapp-modal-fullscreen rounded-lg' : 'max-h-[90vh] w-full max-w-6xl rounded-xl'"
                     style="background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">

                    {{-- Header Modale hauteur uniforme 32px + Sélecteur Champ --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2.5"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="aui-badge gapp-hdr-ctrl px-2.5"
                                  :class="metaModalScope === 'attribute' ? 'aui-badge-brand' : (metaModalScope === 'relation' ? 'aui-badge-warning' : 'aui-badge-info')"
                                  x-text="scopeBadgeLabel"></span>

                            <div class="flex items-center gap-1.5" x-show="metaModalScope === 'attribute' || metaModalScope === 'relation'">
                                <div class="w-64">
                                    <select x-ref="modalFieldSelect2" class="aui-select aui-select-sm select2" data-placeholder="{{ __('Choisir un attribut ou une relation...') }}">
                                        <template x-for="f in ($store.gappStudio.workspace?.fields || [])" :key="'mfopt-' + f.id">
                                            <option :value="f.id"
                                                    :selected="Number($store.gappStudio.selectedFieldId) === Number(f.id)"
                                                    x-text="f.translated_label + ' (' + f.name + ' · ' + f.data_type + ')'"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm gapp-hdr-ctrl"
                                            @click="navigateFieldModal(-1)"
                                            :disabled="!canNavigateField(-1)"
                                            title="{{ __('Précédent') }}">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm gapp-hdr-ctrl"
                                            @click="navigateFieldModal(1)"
                                            :disabled="!canNavigateField(1)"
                                            title="{{ __('Suivant') }}">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center gap-2" x-show="metaModalScope === 'entity'">
                                <h3 class="gapp-hdr-ctrl text-sm font-semibold" style="color: var(--aui-text);" x-text="$store.gappStudio.currentModel?.name || ''"></h3>
                                <code class="rounded px-1.5 py-0.5 text-xs" style="background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);" x-text="$store.gappStudio.currentModel?.table_name || ''"></code>
                            </div>

                            <div class="flex items-center gap-2" x-show="metaModalScope === 'project'">
                                <h3 class="gapp-hdr-ctrl text-sm font-semibold" style="color: var(--aui-text);">{{ __('Conventions globales') }}</h3>
                                <code class="rounded px-1.5 py-0.5 text-xs" style="background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">gapp/project.yaml</code>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="aui-segmented" role="group">
                                <button type="button" class="aui-segmented-btn gapp-hdr-ctrl"
                                        :class="{ 'is-active': metaModalFilterMode === 'all' }"
                                        @click="metaModalFilterMode = 'all'">{{ __('Toutes') }}</button>
                                <button type="button" class="aui-segmented-btn gapp-hdr-ctrl"
                                        :class="{ 'is-active': metaModalFilterMode === 'implemented' }"
                                        @click="metaModalFilterMode = 'implemented'">{{ __('Implémentées') }}</button>
                                <button type="button" class="aui-segmented-btn gapp-hdr-ctrl"
                                        :class="{ 'is-active': metaModalFilterMode === 'unimplemented' }"
                                        @click="metaModalFilterMode = 'unimplemented'">{{ __('Non implémentées') }}</button>
                            </div>

                            <div class="relative w-52">
                                <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs" style="color: var(--aui-text-muted);">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text"
                                       class="aui-input aui-input-sm gapp-hdr-ctrl pl-8"
                                       x-model="metaModalSearch"
                                       placeholder="{{ __('Chercher titre ou clé...') }}">
                            </div>

                            <button type="button"
                                    class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl"
                                    @click="toggleFullscreen()"
                                    :title="isFullscreen ? '{{ __('Réduire la modale') }}' : '{{ __('Plein écran') }}'">
                                <i class="fas" :class="isFullscreen ? 'fa-compress-arrows-alt' : 'fa-expand-arrows-alt'"></i>
                                <span x-text="isFullscreen ? '{{ __('Réduire') }}' : '{{ __('Plein écran') }}'"></span>
                            </button>

                            <button type="button"
                                    class="aui-btn aui-btn-danger-soft aui-btn-icon-sm gapp-hdr-ctrl"
                                    @click="close()"
                                    aria-label="{{ __('Fermer') }}"
                                    title="{{ __('Fermer') }}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Onglets Groupes SVG --}}
                    <div class="border-b px-4 py-2" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="tab in metaModalTabs" :key="'mtab-' + tab.key">
                                <button type="button"
                                        class="aui-btn aui-btn-sm gap-2"
                                        :class="metaModalTab === tab.key && !metaModalSearch.trim() ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                        :style="metaModalTab === tab.key && !metaModalSearch.trim() ? { borderColor: 'var(--aui-brand)' } : {}"
                                        @click="selectTab(tab.key)">
                                    <svg class="h-5 w-5 shrink-0" width="20" height="20" viewBox="0 0 48 48">
                                        <use :href="'#gapp-svg-group-' + tab.key"></use>
                                    </svg>
                                    <span class="text-xs" x-text="tab.short"></span>
                                    <span class="aui-badge aui-tabular text-[10px]"
                                          :class="tab.activeCount > 0 ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="tab.activeCount + '/' + tab.totalCount"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Corps 2 colonnes --}}
                    <div class="min-h-0 flex-1 overflow-hidden p-4">
                        <div class="grid h-full grid-cols-1 gap-4 lg:grid-cols-12">
                            {{-- Colonne gauche --}}
                            <div class="gapp-modal-scroll-col space-y-3 pr-1 lg:col-span-8">
                                {{-- Bannière Hero --}}
                                <div class="flex items-center gap-3 rounded-lg border p-2.5"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     x-show="activeMetaTabInfo">
                                    <svg class="h-11 w-11 shrink-0" width="44" height="44" viewBox="0 0 48 48" x-show="!metaModalSearch.trim()">
                                        <use :href="'#gapp-svg-group-' + (activeMetaTabInfo?.key || 'form')"></use>
                                    </svg>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <strong class="text-xs font-semibold" style="color: var(--aui-text);"
                                                    x-text="metaModalSearch.trim() ? ('Recherche multi-onglets : « ' + metaModalSearch + ' »') : (activeMetaTabInfo?.label || '')"></strong>
                                            <span class="aui-badge aui-badge-info aui-tabular"
                                                  x-text="visibleMetaModalDefinitions.length + ' affichée(s)'"></span>
                                        </div>
                                        <div class="mt-0.5 text-xs" style="color: var(--aui-text-muted);"
                                             x-text="metaModalSearch.trim() ? '{{ __('Résultats filtrés sur tous les groupes (actives et à saisir).') }}' : (activeMetaTabInfo?.description || '')"></div>
                                    </div>
                                </div>

                                {{-- Barre de Sous-Groupes SVG toujours visibles + <select> synchronisé --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-2"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface);"
                                     x-show="!metaModalSearch.trim()">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button"
                                                class="aui-btn aui-btn-xs"
                                                :class="metaModalSubgroup === 'active' ? 'aui-btn-success' : 'aui-btn-secondary'"
                                                @click="selectSubgroup('active')">
                                            <i class="fas fa-star"></i>
                                            <span x-text="'Actives (' + activeTabActiveCount + ')'"></span>
                                        </button>

                                        <template x-for="sg in availableSubgroups" :key="'sg-' + sg.key">
                                            <button type="button"
                                                    class="aui-btn aui-btn-xs gap-1.5"
                                                    :class="metaModalSubgroup === sg.key ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                    @click="selectSubgroup(sg.key)">
                                                <svg class="h-4 w-4 shrink-0" width="16" height="16" viewBox="0 0 36 36"
                                                     :style="{ color: metaModalSubgroup === sg.key ? '#ffffff' : (activeMetaTabInfo?.accent || 'var(--aui-brand)') }">
                                                    <use :href="'#gapp-svg-' + sg.svg"></use>
                                                </svg>
                                                <span x-text="sg.label"></span>
                                                <span class="aui-badge aui-tabular text-[10px]"
                                                      :class="sg.activeCount > 0 ? 'aui-badge-success' : 'aui-badge-neutral'"
                                                      x-text="sg.activeCount + '/' + sg.totalCount"></span>
                                            </button>
                                        </template>

                                        <button type="button"
                                                class="aui-btn aui-btn-xs"
                                                :class="metaModalSubgroup === 'all' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                @click="selectSubgroup('all')">
                                            <i class="fas fa-th-list"></i>
                                            <span x-text="'Tout (' + activeTabTotalCount + ')'"></span>
                                        </button>
                                    </div>

                                    <select class="aui-select aui-select-sm w-48"
                                            x-model="metaModalSubgroup"
                                            aria-label="{{ __('Filtrer par sous-groupe') }}">
                                        <option value="active" x-text="'★ Actives uniquement (' + activeTabActiveCount + ')'"></option>
                                        <template x-for="sg in availableSubgroups" :key="'sgopt-' + sg.key">
                                            <option :value="sg.key" x-text="sg.label + ' (' + sg.activeCount + '/' + sg.totalCount + ')'"></option>
                                        </template>
                                        <option value="all" x-text="'Tout le groupe (' + activeTabTotalCount + ')'"></option>
                                    </select>
                                </div>

                                {{-- Bloc SQL (Onglet Base SQL d'un Champ) --}}
                                <div class="rounded-xl border"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     x-show="metaModalScope === 'attribute' && metaModalTab === 'base_sql' && !metaModalSearch.trim() && $store.gappStudio.currentField">
                                    <div class="flex items-center justify-between gap-2 border-b px-3 py-2" style="border-color: var(--aui-border);">
                                        <strong class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                                            <i class="fas fa-database" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Attributs SQL & Eloquent (EDataField)') }}</span>
                                        </strong>
                                        <button type="button" class="aui-btn aui-btn-primary aui-btn-xs"
                                                @click="$store.gappStudio.saveFieldProps()"
                                                :disabled="$store.gappStudio.savingKey === ('field-sql:' + $store.gappStudio.currentField?.id)">
                                            <i class="fas fa-save"></i>
                                            <span>{{ __('Enregistrer SQL') }}</span>
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 gap-3 p-3 md:grid-cols-12">
                                        <div class="md:col-span-4">
                                            <label class="aui-label">{{ __('Nom technique') }}</label>
                                            <input type="text" class="aui-input aui-input-sm" x-model="$store.gappStudio.fieldForm.name">
                                        </div>
                                        <div class="md:col-span-4">
                                            <label class="aui-label">{{ __('Type') }}</label>
                                            <select class="aui-select aui-select-sm" x-model="$store.gappStudio.fieldForm.data_type">
                                                <template x-for="t in $store.gappStudio.fieldTypes" :key="'mft-' + t">
                                                    <option :value="t" x-text="t"></option>
                                                </template>
                                                <option value="ManyToOne">ManyToOne</option>
                                                <option value="HasMany">HasMany</option>
                                            </select>
                                        </div>
                                        <div class="md:col-span-4">
                                            <label class="aui-label">{{ __('Valeur par défaut') }}</label>
                                            <input type="text" class="aui-input aui-input-sm" x-model="$store.gappStudio.fieldForm.default_value" placeholder="null">
                                        </div>
                                        <div class="flex flex-wrap items-center gap-4 md:col-span-6">
                                            <label for="modal-f-nullable" class="inline-flex cursor-pointer items-center gap-1.5 text-xs" style="color: var(--aui-text);">
                                                <input type="checkbox" class="aui-switch" id="modal-f-nullable" x-model="$store.gappStudio.fieldForm.db_nullable">
                                                <span>db_nullable</span>
                                            </label>
                                            <label for="modal-f-unique" class="inline-flex cursor-pointer items-center gap-1.5 text-xs" style="color: var(--aui-text);">
                                                <input type="checkbox" class="aui-switch" id="modal-f-unique" x-model="$store.gappStudio.fieldForm.db_unique">
                                                <span>db_unique</span>
                                            </label>
                                            <label for="modal-f-calc" class="inline-flex cursor-pointer items-center gap-1.5 text-xs" style="color: var(--aui-text);">
                                                <input type="checkbox" class="aui-switch" id="modal-f-calc" x-model="$store.gappStudio.fieldForm.calculable">
                                                <span>{{ __('Calculable') }}</span>
                                            </label>
                                        </div>
                                        <div class="md:col-span-6">
                                            <input type="text" class="aui-input aui-input-sm" x-model="$store.gappStudio.fieldForm.description" placeholder="{{ __('Description métier du champ...') }}">
                                        </div>
                                        <div class="md:col-span-12" x-show="$store.gappStudio.fieldForm.calculable">
                                            <textarea class="aui-textarea font-mono text-xs" rows="2" x-model="$store.gappStudio.fieldForm.calculable_sql" placeholder="SELECT ..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Bloc Identité EModel (Onglet Identité d'un Modèle) --}}
                                <div class="rounded-xl border"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     x-show="metaModalScope === 'entity' && metaModalTab === 'identity' && !metaModalSearch.trim() && $store.gappStudio.currentModel">
                                    <div class="flex items-center justify-between gap-2 border-b px-3 py-2" style="border-color: var(--aui-border);">
                                        <strong class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                                            <i class="fas fa-cube" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Identité & Mode de Génération (EModel)') }}</span>
                                        </strong>
                                        <button type="button" class="aui-btn aui-btn-primary aui-btn-xs"
                                                @click="$store.gappStudio.saveEntityProps()"
                                                :disabled="$store.gappStudio.savingKey === 'entity:props'">
                                            <i class="fas fa-save"></i>
                                            <span>{{ __("Enregistrer l'entité") }}</span>
                                        </button>
                                    </div>
                                    <div class="space-y-2.5 p-3">
                                        <div class="grid grid-cols-2 gap-2 md:grid-cols-4">
                                            <template x-for="mode in $store.gappStudio.allowedGenerationModes" :key="'mmode-' + mode">
                                                <div class="gapp-genmode-card py-1.5 px-2.5"
                                                     :class="{ 'is-active': $store.gappStudio.currentModel?.generation_mode === mode }"
                                                     @click="$store.gappStudio.setGenerationMode(mode)">
                                                    <div class="flex items-center justify-between gap-1">
                                                        <code class="text-xs font-semibold" style="color: var(--aui-text);" x-text="mode"></code>
                                                        <i class="fas fa-check-circle text-xs" style="color: var(--aui-brand);" x-show="$store.gappStudio.currentModel?.generation_mode === mode"></i>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="grid grid-cols-1 items-center gap-2 md:grid-cols-12">
                                            <div class="flex items-center gap-1.5 md:col-span-4">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border text-xs"
                                                      style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-brand);">
                                                    <i class="fas" :class="$store.gappStudio.entityForm.icon_model || $store.gappStudio.currentModel?.icone || 'fa-table'"></i>
                                                </span>
                                                <input type="text" class="aui-input aui-input-sm flex-1" x-model="$store.gappStudio.entityForm.icon_model" placeholder="iconModel (fa-cubes)">
                                            </div>
                                            <div class="md:col-span-3">
                                                <label for="modal-m-pivot" class="inline-flex cursor-pointer items-center gap-1.5 text-xs" style="color: var(--aui-text);">
                                                    <input type="checkbox" class="aui-switch" id="modal-m-pivot" x-model="$store.gappStudio.entityForm.is_pivot_table">
                                                    <span>{{ __('Table pivot') }}</span>
                                                </label>
                                            </div>
                                            <div class="md:col-span-5">
                                                <input type="text" class="aui-input aui-input-sm" x-model="$store.gappStudio.entityForm.description" placeholder="{{ __('Description du modèle...') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tuiles Raccourcis Sous-Groupes quand 0 métadonnée active --}}
                                <div class="space-y-2.5 rounded-xl border p-3"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     x-show="!metaModalSearch.trim() && metaModalSubgroup === 'active' && visibleMetaModalDefinitions.length === 0">
                                    <div class="text-xs" style="color: var(--aui-text-muted);">
                                        <i class="fas fa-info-circle mr-1" style="color: var(--aui-brand);"></i>
                                        {{ __('Aucune directive appliquée dans cette catégorie pour le moment. Choisissez une catégorie ci-dessous pour en activer :') }}
                                    </div>
                                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                                        <template x-for="sg in availableSubgroups" :key="'empty-sg-' + sg.key">
                                            <button type="button"
                                                    class="flex items-center gap-3 rounded-lg border p-2.5 text-left transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                    style="border-color: var(--aui-border); background-color: var(--aui-surface);"
                                                    @click="selectSubgroup(sg.key)">
                                                <svg class="h-9 w-9 shrink-0" width="36" height="36" viewBox="0 0 36 36"
                                                     :style="{ color: activeMetaTabInfo?.accent || 'var(--aui-brand)' }">
                                                    <use :href="'#gapp-svg-' + sg.svg"></use>
                                                </svg>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-xs font-semibold" style="color: var(--aui-text);" x-text="sg.label"></div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);" x-text="sg.totalCount + ' option(s) disponibles →'"></div>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- GRILLE UNIFIÉE DES METADATA (Titre FR en gras + Clé technique + SVG 42x42 fixe) --}}
                                <div class="grid grid-cols-1 gap-2.5 md:grid-cols-12">
                                    <template x-for="def in visibleMetaModalDefinitions" :key="'mdef-' + def.id">
                                        <div :class="(def.type === 'Json' || def.type === 'Text' || def.type === 'Object') ? 'md:col-span-12' : 'md:col-span-6'">
                                            <div class="flex h-full flex-col justify-between rounded-xl border p-3 transition-shadow"
                                                 :style="{
                                                     backgroundColor: 'var(--aui-surface)',
                                                     borderColor: focusedMetaRef === def.reference
                                                         ? 'var(--aui-brand)'
                                                         : ($store.gappStudio.findActiveMetadatum(def.scope, def.reference) ? 'var(--aui-status-success-border)' : 'var(--aui-border)'),
                                                     boxShadow: focusedMetaRef === def.reference ? '0 0 0 2px var(--aui-brand-soft)' : 'none'
                                                 }"
                                                 @click="focusMetaDef(def)">
                                                <div class="mb-2 flex items-start justify-between gap-2">
                                                    <div class="flex min-w-0 items-start gap-2.5">
                                                        <div class="gapp-meta-svg-box">
                                                            <svg width="42" height="42" viewBox="0 0 40 40"
                                                                 :style="{ color: def.ui_tab_accent || 'var(--aui-brand)' }">
                                                                <use :href="'#gapp-svg-' + resolveMetaSvgId(def)"></use>
                                                            </svg>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="text-xs font-semibold leading-snug" style="color: var(--aui-text);" x-text="def.title_fr || def.reference"></div>
                                                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                                                <code class="text-[11px]" style="color: var(--aui-text-muted);" x-text="def.reference"></code>
                                                                <span class="aui-badge aui-badge-neutral text-[10px]" x-text="def.type"></span>
                                                                <span class="aui-badge text-[10px]"
                                                                      :class="def.is_implemented ? 'aui-badge-success' : 'aui-badge-warning'"
                                                                      x-text="def.is_implemented ? '{{ addslashes(__('Implémenté')) }}' : '{{ addslashes(__("N'est pas implémenté")) }}'"></span>
                                                                <span class="aui-badge aui-badge-warning text-[10px]"
                                                                      x-show="$store.gappStudio.isDraftDirty(def.scope, def.reference)">{{ __('Modifié') }}</span>
                                                            </div>
                                                            <div class="mt-1 text-[11px] leading-snug" style="color: var(--aui-text-muted);" x-text="def.description"></div>
                                                        </div>
                                                    </div>

                                                    <div class="flex shrink-0 items-center gap-1">
                                                        <button type="button"
                                                                class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                                                x-show="def.example_value"
                                                                @click.stop="focusMetaDef(def); $store.gappStudio.applyGuideExample(def)"
                                                                title="{{ __('Appliquer l\'exemple') }}">
                                                            <i class="fas fa-magic"></i>
                                                        </button>
                                                        <template x-if="$store.gappStudio.findActiveMetadatum(def.scope, def.reference)">
                                                            <button type="button"
                                                                    class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                                    @click.stop="$store.gappStudio.deleteMetadatum($store.gappStudio.findActiveMetadatum(def.scope, def.reference).id, def.reference)"
                                                                    title="{{ __('Effacer') }}">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>

                                                <div class="border-t pt-2" style="border-color: var(--aui-border);">
                                                    {{-- 1. Booléen (sauvegarde instantanée) --}}
                                                    <template x-if="def.type === 'Boolean'">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span class="text-[11px]" style="color: var(--aui-text-muted);">{{ __('État (sauvegarde auto)') }}</span>
                                                            <div class="inline-flex items-center gap-1">
                                                                <button type="button"
                                                                        class="aui-btn aui-btn-xs px-3"
                                                                        :class="Boolean($store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]) ? 'aui-btn-success' : 'aui-btn-secondary'"
                                                                        @click.stop="focusMetaDef(def); $store.gappStudio.saveDefinitionValue(def, true)">
                                                                    {{ __('Oui') }}
                                                                </button>
                                                                <button type="button"
                                                                        class="aui-btn aui-btn-xs px-3"
                                                                        :class="!Boolean($store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                        @click.stop="focusMetaDef(def); $store.gappStudio.saveDefinitionValue(def, false)">
                                                                    {{ __('Non') }}
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- 2. Choix unique strict par pilules (`chips_single`) --}}
                                                    <template x-if="directiveValueUi(def) === 'chips_single'">
                                                        <div class="space-y-2">
                                                            <div class="flex flex-wrap gap-1.5">
                                                                <template x-for="opt in resolveDirectiveOptions(def)" :key="'cs-' + def.id + '-' + opt.value">
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-xs"
                                                                            :class="String($store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)] ?? '') === opt.value ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                            @click.stop="focusMetaDef(def); selectSingleOption(def, opt.value)">
                                                                        <span x-text="opt.label"></span>
                                                                    </button>
                                                                </template>
                                                            </div>
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="text-[11px] font-medium"
                                                                      style="color: var(--aui-status-danger-text);"
                                                                      x-show="!validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty"
                                                                      x-text="validateDirectiveDraft(def).message"></span>
                                                                <button type="button"
                                                                        class="aui-btn aui-btn-primary aui-btn-xs ml-auto"
                                                                        @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                        :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference) || !validateDirectiveDraft(def).valid">
                                                                    <i class="fas fa-save"></i>
                                                                    <span>{{ __('Sauver') }}</span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- 3. Liste fermée stricte (`select`) --}}
                                                    <template x-if="directiveValueUi(def) === 'select'">
                                                        <div class="space-y-1.5">
                                                            <template x-if="resolveDirectiveOptions(def).length === 0">
                                                                <div class="rounded-lg border px-2.5 py-1.5 text-[11px]"
                                                                     style="border-color: var(--aui-status-warning-border); background-color: var(--aui-status-warning-soft); color: var(--aui-status-warning-text);">
                                                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                                                    <span x-text="'Aucune option disponible (' + (def.value_source || 'catalogue') + '). Configurez d’abord la directive parente sur l’entité.'"></span>
                                                                </div>
                                                            </template>
                                                            <template x-if="resolveDirectiveOptions(def).length > 0">
                                                                <div class="flex items-center gap-1.5">
                                                                    <select class="aui-select aui-select-sm flex-1"
                                                                            :class="{ 'aui-input-error': !validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty }"
                                                                            x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                                            @change="focusMetaDef(def); $store.gappStudio.markDraftDirty(def.scope, def.reference)"
                                                                            @focus="focusMetaDef(def)">
                                                                        <option value="">{{ __('— Choisir une valeur valide —') }}</option>
                                                                        <template x-for="opt in resolveDirectiveOptions(def)" :key="'sel-' + def.id + '-' + opt.value">
                                                                            <option :value="opt.value" x-text="opt.label"></option>
                                                                        </template>
                                                                    </select>
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-primary aui-btn-sm shrink-0"
                                                                            @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                            :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference) || !validateDirectiveDraft(def).valid">
                                                                        <i class="fas fa-save"></i>
                                                                        <span>{{ __('Sauver') }}</span>
                                                                    </button>
                                                                </div>
                                                            </template>
                                                            <p class="text-[11px] font-medium"
                                                               style="color: var(--aui-status-danger-text);"
                                                               x-show="!validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty"
                                                               x-text="validateDirectiveDraft(def).message"></p>
                                                        </div>
                                                    </template>

                                                    {{-- 4. Saisie guidée avec propositions filtrables + validation format (`combobox`) --}}
                                                    <template x-if="directiveValueUi(def) === 'combobox'">
                                                        <div class="relative space-y-1.5" @click.outside="if (openComboboxKey === $store.gappStudio.draftKey(def.scope, def.reference)) openComboboxKey = null">
                                                            <div class="flex items-center gap-1.5">
                                                                <span x-show="def.reference === 'icon'"
                                                                      class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border text-xs"
                                                                      style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-brand);">
                                                                    <i :class="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)] || 'fas fa-icons'"></i>
                                                                </span>
                                                                <input type="text"
                                                                       class="aui-input aui-input-sm flex-1"
                                                                       :class="{ 'aui-input-error': !validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty }"
                                                                       x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                                       @focus="focusMetaDef(def); openComboboxKey = $store.gappStudio.draftKey(def.scope, def.reference)"
                                                                       @input="$store.gappStudio.markDraftDirty(def.scope, def.reference); openComboboxKey = $store.gappStudio.draftKey(def.scope, def.reference)"
                                                                       :placeholder="def.example_value || def.default_value || ''">
                                                                <button type="button"
                                                                        class="aui-btn aui-btn-primary aui-btn-sm shrink-0"
                                                                        @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                        :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference) || !validateDirectiveDraft(def).valid">
                                                                    <i class="fas fa-save"></i>
                                                                    <span>{{ __('Sauver') }}</span>
                                                                </button>
                                                            </div>
                                                            <div x-show="openComboboxKey === $store.gappStudio.draftKey(def.scope, def.reference) && filteredDirectiveOptions(def).length > 0"
                                                                 x-cloak
                                                                 class="max-h-40 overflow-y-auto rounded-lg border p-1 shadow-md"
                                                                 style="border-color: var(--aui-border-strong); background-color: var(--aui-surface);">
                                                                <template x-for="opt in filteredDirectiveOptions(def)" :key="'cb-' + def.id + '-' + opt.value">
                                                                    <button type="button"
                                                                            class="flex w-full items-center gap-2 rounded px-2 py-1 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                                            style="color: var(--aui-text);"
                                                                            @click.stop="selectSingleOption(def, opt.value)">
                                                                        <i x-show="def.reference === 'icon'" :class="opt.value" class="w-4 text-center" style="color: var(--aui-brand);"></i>
                                                                        <span class="truncate font-mono text-[11px]" x-text="opt.label"></span>
                                                                    </button>
                                                                </template>
                                                            </div>
                                                            <p class="text-[11px] font-medium"
                                                               style="color: var(--aui-status-danger-text);"
                                                               x-show="!validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty"
                                                               x-text="validateDirectiveDraft(def).message"></p>
                                                        </div>
                                                    </template>

                                                    {{-- 5. Multi-sélection stricte par pilules (`chips_multi`) --}}
                                                    <template x-if="directiveValueUi(def) === 'chips_multi'">
                                                        <div class="space-y-2">
                                                            <template x-if="resolveDirectiveOptions(def).length === 0">
                                                                <div class="rounded-lg border px-2.5 py-1.5 text-[11px]"
                                                                     style="border-color: var(--aui-status-warning-border); background-color: var(--aui-status-warning-soft); color: var(--aui-status-warning-text);">
                                                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                                                    <span x-text="'Aucune option disponible (' + (def.value_source || 'catalogue') + ').'"></span>
                                                                </div>
                                                            </template>
                                                            <div class="flex flex-wrap gap-1.5" x-show="resolveDirectiveOptions(def).length > 0">
                                                                <template x-for="opt in resolveDirectiveOptions(def)" :key="'cm-' + def.id + '-' + opt.value">
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-xs gap-1"
                                                                            :class="isMultiSelected(def, opt.value) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                            @click.stop="focusMetaDef(def); toggleMultiOption(def, opt)">
                                                                        <i class="fas text-[10px]" :class="isMultiSelected(def, opt.value) ? 'fa-check' : 'fa-plus'"></i>
                                                                        <span x-text="opt.label"></span>
                                                                    </button>
                                                                </template>
                                                            </div>
                                                            <div x-show="isRawJsonOpen(def)">
                                                                <textarea class="aui-textarea resize-y font-mono text-xs"
                                                                          rows="3"
                                                                          :class="{ 'aui-input-error': !validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty }"
                                                                          x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                                          @input="$store.gappStudio.markDraftDirty(def.scope, def.reference)"
                                                                          @focus="focusMetaDef(def)"></textarea>
                                                            </div>
                                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                                <span class="text-[11px] font-medium"
                                                                      style="color: var(--aui-status-danger-text);"
                                                                      x-show="!validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty"
                                                                      x-text="validateDirectiveDraft(def).message"></span>
                                                                <div class="ml-auto flex items-center gap-1.5">
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-secondary aui-btn-xs"
                                                                            @click.stop="toggleRawJson(def)">
                                                                        <i class="fas fa-code"></i>
                                                                        <span x-text="isRawJsonOpen(def) ? '{{ __('Masquer JSON') }}' : '{{ __('JSON brut') }}'"></span>
                                                                    </button>
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-primary aui-btn-xs"
                                                                            @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                            :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference) || !validateDirectiveDraft(def).valid">
                                                                        <i class="fas fa-save"></i>
                                                                        <span>{{ __('Sauver') }}</span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- 6. JSON assisté / Text / Object --}}
                                                    <template x-if="!['boolean', 'chips_single', 'select', 'combobox', 'chips_multi'].includes(directiveValueUi(def)) && (def.type === 'Json' || def.type === 'Text' || def.type === 'Object')">
                                                        <div class="space-y-1.5">
                                                            <div class="flex flex-wrap items-center gap-1.5" x-show="resolveDirectiveOptions(def).length > 0">
                                                                <span class="text-[11px] font-medium" style="color: var(--aui-text-muted);">{{ __('Propositions :') }}</span>
                                                                <template x-for="opt in resolveDirectiveOptions(def)" :key="'js-' + def.id + '-' + opt.value">
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                                                            @click.stop="focusMetaDef(def); applyJsonQuickSuggestion(def, opt)">
                                                                        <i class="fas fa-plus text-[9px]"></i>
                                                                        <span x-text="opt.label"></span>
                                                                    </button>
                                                                </template>
                                                            </div>
                                                            <textarea class="aui-textarea resize-y font-mono text-xs"
                                                                      :rows="def.type === 'Json' ? 5 : 3"
                                                                      :class="{ 'aui-input-error': !validateDirectiveDraft(def).valid && !validateDirectiveDraft(def).empty }"
                                                                      x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                                      @input="$store.gappStudio.markDraftDirty(def.scope, def.reference)"
                                                                      @focus="focusMetaDef(def)"
                                                                      :placeholder="def.example_value || def.default_value || ''"></textarea>
                                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                                <div class="text-[11px]" x-show="!validateDirectiveDraft(def).empty">
                                                                    <span class="inline-flex items-center gap-1 font-medium"
                                                                          style="color: var(--aui-status-success-text);"
                                                                          x-show="validateDirectiveDraft(def).valid">
                                                                        <i class="fas fa-check-circle"></i>
                                                                        <span>{{ __('Valeur valide') }}</span>
                                                                    </span>
                                                                    <span class="inline-flex items-center gap-1 font-medium"
                                                                          style="color: var(--aui-status-danger-text);"
                                                                          x-show="!validateDirectiveDraft(def).valid">
                                                                        <i class="fas fa-exclamation-triangle"></i>
                                                                        <span x-text="validateDirectiveDraft(def).message"></span>
                                                                    </span>
                                                                </div>
                                                                <div class="ml-auto flex items-center gap-1.5">
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-secondary aui-btn-xs"
                                                                            x-show="def.type === 'Json'"
                                                                            @click.stop="formatJsonDraft(def)">
                                                                        <i class="fas fa-code"></i>
                                                                        <span>{{ __('Formater JSON') }}</span>
                                                                    </button>
                                                                    <button type="button"
                                                                            class="aui-btn aui-btn-primary aui-btn-xs"
                                                                            @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                            :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference) || !validateDirectiveDraft(def).valid">
                                                                        <i class="fas fa-save"></i>
                                                                        <span>{{ __('Sauver') }}</span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- 7. Saisie texte/nombre libre (libellés, placeholders, aides...) --}}
                                                    <template x-if="!['boolean', 'chips_single', 'select', 'combobox', 'chips_multi'].includes(directiveValueUi(def)) && def.type !== 'Json' && def.type !== 'Text' && def.type !== 'Object'">
                                                        <div class="flex items-center gap-1.5">
                                                            <input :type="(def.type === 'Integer' || def.type === 'Float') ? 'number' : 'text'"
                                                                   class="aui-input aui-input-sm flex-1"
                                                                   x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                                   @input="$store.gappStudio.markDraftDirty(def.scope, def.reference)"
                                                                   @focus="focusMetaDef(def)"
                                                                   :placeholder="def.example_value || def.default_value || ''">
                                                            <button type="button"
                                                                    class="aui-btn aui-btn-primary aui-btn-sm shrink-0"
                                                                    @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                    :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference)">
                                                                <i class="fas fa-save"></i>
                                                                <span>{{ __('Sauver') }}</span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <template x-if="(metaModalSearch.trim() || metaModalSubgroup !== 'active') && visibleMetaModalDefinitions.length === 0">
                                    <div class="rounded-lg border py-8 text-center text-xs"
                                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
                                        {{ __('Aucune directive ne correspond au filtre actif. Essayez « Toutes » ou modifiez la recherche.') }}
                                    </div>
                                </template>
                            </div>

                            {{-- Colonne droite : Panneau Guide & Exemple Contextuel --}}
                            <div class="gapp-modal-scroll-col lg:col-span-4">
                                <div class="h-full rounded-xl border p-3.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                    <template x-if="focusedMetaDef">
                                        <div class="space-y-3">
                                            <div class="flex items-center gap-2.5 border-b pb-2.5" style="border-color: var(--aui-border);">
                                                <div class="gapp-meta-svg-box">
                                                    <svg width="42" height="42" viewBox="0 0 40 40"
                                                         :style="{ color: focusedMetaDef.ui_tab_accent || 'var(--aui-brand)' }">
                                                        <use :href="'#gapp-svg-' + resolveMetaSvgId(focusedMetaDef)"></use>
                                                    </svg>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-xs font-semibold" style="color: var(--aui-text);" x-text="focusedMetaDef.title_fr || focusedMetaDef.reference"></div>
                                                    <div class="text-[11px]" style="color: var(--aui-text-muted);">
                                                        <code x-text="focusedMetaDef.reference"></code> ·
                                                        <span x-text="focusedMetaDef.type"></span> ·
                                                        <span x-text="focusedMetaDef.is_implemented ? '{{ addslashes(__('Implémenté')) }}' : '{{ addslashes(__("N'est pas implémenté")) }}'"></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <p class="text-xs leading-relaxed" style="color: var(--aui-text);" x-text="focusedMetaDef.description || '—'"></p>

                                            <div class="rounded-lg border p-2.5 text-xs" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                                <strong class="mb-1 block" style="color: var(--aui-text);">{{ __('Aide saisie :') }}</strong>
                                                <span style="color: var(--aui-text-muted);" x-text="focusedMetaDef.aide_saisie || '—'"></span>
                                            </div>

                                            <div x-show="resolveDirectiveOptions(focusedMetaDef).length > 0" class="space-y-1.5 rounded-lg border p-2.5 text-xs" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                                <div class="flex items-center justify-between gap-2">
                                                    <strong style="color: var(--aui-text);">{{ __('Valeurs proposées :') }}</strong>
                                                    <span class="aui-badge text-[10px]"
                                                          :class="focusedMetaDef.strict_values ? 'aui-badge-brand' : 'aui-badge-neutral'"
                                                          x-text="focusedMetaDef.strict_values ? '{{ __('Liste stricte') }}' : '{{ __('Suggestions') }}'"></span>
                                                </div>
                                                <div class="flex flex-wrap gap-1">
                                                    <template x-for="opt in resolveDirectiveOptions(focusedMetaDef)" :key="'gopt-' + opt.value">
                                                        <span class="aui-badge aui-badge-neutral font-mono text-[10px]" x-text="opt.value"></span>
                                                    </template>
                                                </div>
                                            </div>

                                            <div x-show="focusedMetaDef.example_value" class="space-y-2">
                                                <div class="text-xs font-semibold" style="color: var(--aui-text);">{{ __('Exemple prêt à appliquer :') }}</div>
                                                <pre class="max-h-56 overflow-y-auto rounded-lg border p-2.5 text-xs"
                                                     style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text);"
                                                     x-text="focusedMetaDef.example_value"></pre>
                                                <button type="button"
                                                        class="aui-btn aui-btn-primary aui-btn-sm w-full justify-center"
                                                        @click="$store.gappStudio.applyGuideExample(focusedMetaDef)">
                                                    <i class="fas fa-magic"></i>
                                                    <span>{{ __("Appliquer l'exemple") }}</span>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!focusedMetaDef">
                                        <div class="py-12 text-center text-xs" style="color: var(--aui-text-muted);">
                                            <i class="fas fa-mouse-pointer mb-2 block text-2xl opacity-60" style="color: var(--aui-brand);"></i>
                                            <div>{{ __('Cliquez sur une catégorie ou une directive à gauche pour afficher son schéma SVG, son aide à la saisie et son exemple.') }}</div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Pied Modale --}}
                    <div class="aui-modal-footer justify-between">
                        <div class="text-xs">
                            <span class="aui-badge aui-badge-warning" x-show="dirtyModalDraftCount > 0"
                                  x-text="dirtyModalDraftCount + ' modification(s) texte/JSON en brouillon'"></span>
                            <span x-show="dirtyModalDraftCount === 0" style="color: var(--aui-text-muted);">
                                <i class="fas fa-check-circle mr-1" style="color: var(--aui-status-success-text);"></i>{{ __('Les choix Oui / Non sont enregistrés instantanément.') }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl" @click="close()">{{ __('Fermer') }}</button>
                            <button type="button"
                                    class="aui-btn aui-btn-primary aui-btn-sm gapp-hdr-ctrl"
                                    @click="saveActiveModalTabBatch()"
                                    :disabled="$store.gappStudio.savingKey === 'modal-batch'">
                                <i class="fas fa-save"></i>
                                <span>{{ __("Enregistrer l'onglet") }}</span>
                            </button>
                            <button type="button"
                                    class="aui-btn aui-btn-sm gapp-hdr-ctrl"
                                    :class="$store.gappStudio.isModelDirty($store.gappStudio.currentModel?.id) ? 'aui-btn-success' : 'aui-btn-soft'"
                                    x-show="metaModalScope !== 'project' && $store.gappStudio.currentModel"
                                    @click="close(); $store.gappStudio.requestCli('make:crud')"
                                    :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning"
                                    :title="$store.gappStudio.canExecuteCli ? '{{ __('Exécuter gapp make:crud pour appliquer les directives YAML') }}' : '{{ __('Exécution CLI réservée aux rôles root ou gapp') }}'">
                                <i class="fas fa-bolt"></i>
                                <span x-text="'Générer ' + ($store.gappStudio.currentModel?.name || '') + ' (make:crud)'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
