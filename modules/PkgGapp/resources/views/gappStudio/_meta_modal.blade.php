<div x-data="gappStudioMetaModal">
    @include('PkgGapp::gappStudio.svg._group_svg')
    @include('PkgGapp::gappStudio.svg._subgroup_svg')
    @include('PkgGapp::gappStudio.svg._meta_svg')

    <div class="modal fade" id="gapp-studio-meta-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div :class="isFullscreen ? 'modal-dialog modal-dialog-scrollable gapp-modal-fullscreen' : 'modal-dialog modal-xl modal-dialog-scrollable'"
             role="document"
             :style="isFullscreen ? '' : 'max-width: 1180px;'">
            <div class="modal-content">
                <!-- Header Modale hauteur uniforme 32px + Select2 Champ -->
                <div class="modal-header bg-white border-bottom py-2 px-3 align-items-center">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.45rem;">
                        <span class="badge gapp-hdr-ctrl px-2"
                              :class="metaModalScope === 'field' ? 'badge-primary' : 'badge-info text-white'"
                              x-text="metaModalScope === 'field' ? '{{ __('Champ') }}' : '{{ __('Modèle') }}'"></span>

                        <div class="d-flex align-items-center gapp-hdr-select" style="gap: 0.3rem;" x-show="metaModalScope === 'field'">
                            <select x-ref="modalFieldSelect2" class="form-control form-control-sm" style="width: 250px;">
                                <template x-for="f in ($store.gappStudio.workspace?.fields || [])" :key="'mfopt-' + f.id">
                                    <option :value="f.id"
                                            :selected="Number($store.gappStudio.selectedFieldId) === Number(f.id)"
                                            x-text="f.translated_label + ' (' + f.name + ' · ' + f.data_type + ')'"></option>
                                </template>
                            </select>
                            <div class="btn-group">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary gapp-hdr-ctrl"
                                        @click="navigateFieldModal(-1)"
                                        :disabled="!canNavigateField(-1)"
                                        title="{{ __('Champ précédent') }}">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary gapp-hdr-ctrl"
                                        @click="navigateFieldModal(1)"
                                        :disabled="!canNavigateField(1)"
                                        title="{{ __('Champ suivant') }}">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center" style="gap: 0.4rem;" x-show="metaModalScope === 'model'">
                            <h6 class="modal-title font-weight-bold mb-0 gapp-hdr-ctrl" x-text="$store.gappStudio.currentModel?.name || ''"></h6>
                            <code class="small text-muted" x-text="$store.gappStudio.currentModel?.table_name || ''"></code>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-sm gapp-hdr-ctrl"
                                    :class="metaModalFilterMode === 'all' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'"
                                    @click="metaModalFilterMode = 'all'">{{ __('Toutes') }}</button>
                            <button type="button" class="btn btn-sm gapp-hdr-ctrl"
                                    :class="metaModalFilterMode === 'v3' ? 'btn-success text-white font-weight-bold' : 'btn-outline-secondary'"
                                    @click="metaModalFilterMode = 'v3'">{{ __('Natif V3') }}</button>
                        </div>

                        <div class="input-group input-group-sm" style="width: 220px;">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white gapp-hdr-ctrl"><i class="fas fa-search"></i></span>
                            </div>
                            <input type="text"
                                   class="form-control gapp-hdr-ctrl"
                                   x-model="metaModalSearch"
                                   placeholder="{{ __('Chercher titre ou clé...') }}">
                        </div>

                        <button type="button"
                                class="btn btn-sm btn-outline-dark gapp-hdr-ctrl"
                                @click="toggleFullscreen()"
                                :title="isFullscreen ? '{{ __('Réduire la modale') }}' : '{{ __('Plein écran') }}'">
                            <i class="fas mr-1" :class="isFullscreen ? 'fa-compress-arrows-alt' : 'fa-expand-arrows-alt'"></i>
                            <span x-text="isFullscreen ? '{{ __('Réduire') }}' : '{{ __('Plein écran') }}'"></span>
                        </button>

                        <button type="button"
                                class="btn btn-sm btn-outline-danger gapp-hdr-ctrl"
                                data-dismiss="modal"
                                aria-label="Close"
                                title="{{ __('Fermer') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Onglets Groupes SVG -->
                <div class="bg-light border-bottom px-3 py-2">
                    <div class="d-flex flex-wrap" style="gap: 0.45rem;">
                        <template x-for="tab in metaModalTabs" :key="'mtab-' + tab.key">
                            <button type="button"
                                    class="btn btn-sm d-flex align-items-center text-left"
                                    style="gap: 0.45rem; border-radius: 0.45rem;"
                                    :class="metaModalTab === tab.key && !metaModalSearch.trim() ? 'btn-white border-primary shadow-sm font-weight-bold' : 'btn-outline-secondary bg-white'"
                                    @click="selectTab(tab.key)">
                                <svg style="width: 24px; height: 24px; min-width: 24px; flex: 0 0 24px;" width="24" height="24" viewBox="0 0 48 48">
                                    <use :href="'#gapp-svg-group-' + tab.key"></use>
                                </svg>
                                <span class="small" x-text="tab.short"></span>
                                <span class="badge"
                                      :class="tab.activeCount > 0 ? 'badge-success' : 'badge-light border'"
                                      x-text="tab.activeCount + '/' + tab.totalCount"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Corps 2 colonnes -->
                <div class="modal-body p-3">
                    <div class="row h-100">
                        <!-- Colonne gauche -->
                        <div class="col-lg-8 pr-lg-2 gapp-modal-scroll-col">
                            <!-- Bannière Hero -->
                            <div class="d-flex align-items-center p-2 mb-2 rounded border bg-light" style="gap: 0.75rem;" x-show="activeMetaTabInfo">
                                <svg style="width: 48px; height: 48px; min-width: 48px; flex: 0 0 48px;" width="48" height="48" viewBox="0 0 48 48" x-show="!metaModalSearch.trim()">
                                    <use :href="'#gapp-svg-group-' + (activeMetaTabInfo?.key || 'form')"></use>
                                </svg>
                                <div class="min-w-0 flex-fill">
                                    <div class="d-flex align-items-center" style="gap: 0.4rem;">
                                        <strong class="small"
                                                x-text="metaModalSearch.trim() ? ('Recherche multi-onglets : « ' + metaModalSearch + ' »') : (activeMetaTabInfo?.label || '')"></strong>
                                        <span class="badge badge-info text-white"
                                              x-text="visibleMetaModalDefinitions.length + ' affichée(s)'"></span>
                                    </div>
                                    <div class="small text-muted"
                                         x-text="metaModalSearch.trim() ? '{{ __('Résultats filtrés sur tous les groupes (actives et à saisir).') }}' : (activeMetaTabInfo?.description || '')"></div>
                                </div>
                            </div>

                            <!-- Barre de Sous-Groupes SVG toujours visibles + <select> synchronisé -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between p-2 mb-3 rounded border bg-white"
                                 style="gap: 0.45rem;"
                                 x-show="!metaModalSearch.trim()">
                                <div class="d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                                    <button type="button"
                                            class="btn btn-xs font-weight-bold d-inline-flex align-items-center"
                                            style="gap: 0.25rem;"
                                            :class="metaModalSubgroup === 'active' ? 'btn-success text-white' : 'btn-outline-success'"
                                            @click="selectSubgroup('active')">
                                        <i class="fas fa-star"></i>
                                        <span x-text="'Actives (' + activeTabActiveCount + ')'"></span>
                                    </button>

                                    <template x-for="sg in availableSubgroups" :key="'sg-' + sg.key">
                                        <button type="button"
                                                class="btn btn-xs d-inline-flex align-items-center"
                                                style="gap: 0.3rem;"
                                                :class="metaModalSubgroup === sg.key ? 'btn-primary text-white font-weight-bold' : 'btn-outline-secondary bg-light'"
                                                @click="selectSubgroup(sg.key)">
                                            <svg width="18" height="18" viewBox="0 0 36 36"
                                                 style="width: 18px; height: 18px; flex: 0 0 18px;"
                                                 :style="metaModalSubgroup === sg.key ? 'color:#ffffff' : ('color:' + (activeMetaTabInfo?.accent || '#0ea5e9'))">
                                                <use :href="'#gapp-svg-' + sg.svg"></use>
                                            </svg>
                                            <span x-text="sg.label"></span>
                                            <span class="badge"
                                                  :class="metaModalSubgroup === sg.key ? 'badge-light text-primary' : (sg.activeCount > 0 ? 'badge-success' : 'badge-light border')"
                                                  x-text="sg.activeCount + '/' + sg.totalCount"></span>
                                        </button>
                                    </template>

                                    <button type="button"
                                            class="btn btn-xs d-inline-flex align-items-center"
                                            :class="metaModalSubgroup === 'all' ? 'btn-dark text-white font-weight-bold' : 'btn-outline-secondary'"
                                            @click="selectSubgroup('all')">
                                        <i class="fas fa-th-list mr-1"></i>
                                        <span x-text="'Tout (' + activeTabTotalCount + ')'"></span>
                                    </button>
                                </div>

                                <select class="form-control form-control-sm"
                                        style="width: auto; min-width: 185px; height: 28px; font-size: 0.78rem;"
                                        x-model="metaModalSubgroup"
                                        aria-label="{{ __('Filtrer par sous-groupe') }}">
                                    <option value="active" x-text="'★ Actives uniquement (' + activeTabActiveCount + ')'"></option>
                                    <template x-for="sg in availableSubgroups" :key="'sgopt-' + sg.key">
                                        <option :value="sg.key" x-text="sg.label + ' (' + sg.activeCount + '/' + sg.totalCount + ')'"></option>
                                    </template>
                                    <option value="all" x-text="'Tout le groupe (' + activeTabTotalCount + ')'"></option>
                                </select>
                            </div>

                            <!-- Bloc SQL (Onglet Base SQL d'un Champ) -->
                            <div class="card card-light border mb-3"
                                 x-show="metaModalScope === 'field' && metaModalTab === 'base_sql' && !metaModalSearch.trim() && $store.gappStudio.currentField">
                                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                    <strong class="small"><i class="fas fa-database text-primary mr-1"></i>{{ __('Attributs SQL & Eloquent (EDataField)') }}</strong>
                                    <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold"
                                            @click="$store.gappStudio.saveFieldProps()"
                                            :disabled="$store.gappStudio.savingKey === ('field-sql:' + $store.gappStudio.currentField?.id)">
                                        <i class="fas fa-save mr-1"></i>{{ __('Enregistrer SQL') }}
                                    </button>
                                </div>
                                <div class="card-body p-2 small">
                                    <div class="row">
                                        <div class="col-md-4 mb-2">
                                            <label class="font-weight-bold mb-1">{{ __('Nom technique') }}</label>
                                            <input type="text" class="form-control form-control-sm" x-model="$store.gappStudio.fieldForm.name">
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <label class="font-weight-bold mb-1">{{ __('Type') }}</label>
                                            <select class="form-control form-control-sm" x-model="$store.gappStudio.fieldForm.data_type">
                                                <template x-for="t in $store.gappStudio.fieldTypes" :key="'mft-' + t">
                                                    <option :value="t" x-text="t"></option>
                                                </template>
                                                <option value="ManyToOne">ManyToOne</option>
                                                <option value="HasMany">HasMany</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <label class="font-weight-bold mb-1">{{ __('Valeur par défaut') }}</label>
                                            <input type="text" class="form-control form-control-sm" x-model="$store.gappStudio.fieldForm.default_value" placeholder="null">
                                        </div>
                                        <div class="col-md-6 mb-2 d-flex align-items-center" style="gap: 1rem;">
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="modal-f-nullable" x-model="$store.gappStudio.fieldForm.db_nullable">
                                                <label class="custom-control-label" for="modal-f-nullable">db_nullable</label>
                                            </div>
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="modal-f-unique" x-model="$store.gappStudio.fieldForm.db_unique">
                                                <label class="custom-control-label" for="modal-f-unique">db_unique</label>
                                            </div>
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="modal-f-calc" x-model="$store.gappStudio.fieldForm.calculable">
                                                <label class="custom-control-label" for="modal-f-calc">{{ __('Calculable') }}</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control form-control-sm" x-model="$store.gappStudio.fieldForm.description" placeholder="{{ __('Description métier du champ...') }}">
                                        </div>
                                        <div class="col-12" x-show="$store.gappStudio.fieldForm.calculable">
                                            <textarea class="form-control form-control-sm font-monospace" rows="2" x-model="$store.gappStudio.fieldForm.calculable_sql" placeholder="SELECT ..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bloc Identité EModel (Onglet Identité d'un Modèle) -->
                            <div class="card card-light border mb-3"
                                 x-show="metaModalScope === 'model' && metaModalTab === 'identity' && !metaModalSearch.trim() && $store.gappStudio.currentModel">
                                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                    <strong class="small"><i class="fas fa-cube text-info mr-1"></i>{{ __('Identité & Mode de Génération (EModel)') }}</strong>
                                    <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold"
                                            @click="$store.gappStudio.saveEntityProps()"
                                            :disabled="$store.gappStudio.savingKey === 'entity:props'">
                                        <i class="fas fa-save mr-1"></i>{{ __("Enregistrer l'entité") }}
                                    </button>
                                </div>
                                <div class="card-body p-2 small">
                                    <div class="row mb-2">
                                        <template x-for="mode in $store.gappStudio.allowedGenerationModes" :key="'mmode-' + mode">
                                            <div class="col-md-3 col-6 mb-1">
                                                <div class="gapp-genmode-card py-1 px-2"
                                                     :class="{ 'is-active': $store.gappStudio.currentModel?.generation_mode === mode }"
                                                     @click="$store.gappStudio.setGenerationMode(mode)">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <code class="font-weight-bold" x-text="mode"></code>
                                                        <i class="fas fa-check-circle text-info" x-show="$store.gappStudio.currentModel?.generation_mode === mode"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4 mb-1">
                                            <div class="input-group input-group-sm">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text bg-white"><i class="fas" :class="$store.gappStudio.entityForm.icon_model || $store.gappStudio.currentModel?.icone || 'fa-table'"></i></span>
                                                </div>
                                                <input type="text" class="form-control" x-model="$store.gappStudio.entityForm.icon_model" placeholder="iconModel (fa-cubes)">
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-1 d-flex align-items-center">
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="modal-m-pivot" x-model="$store.gappStudio.entityForm.is_pivot_table">
                                                <label class="custom-control-label" for="modal-m-pivot">{{ __('Table pivot') }}</label>
                                            </div>
                                        </div>
                                        <div class="col-md-5 mb-1">
                                            <input type="text" class="form-control form-control-sm" x-model="$store.gappStudio.entityForm.description" placeholder="{{ __('Description du modèle...') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tuiles Raccourcis Sous-Groupes quand 0 métadonnée active -->
                            <div class="border rounded p-3 mb-3 bg-light"
                                 x-show="!metaModalSearch.trim() && metaModalSubgroup === 'active' && visibleMetaModalDefinitions.length === 0">
                                <div class="small text-muted mb-2">
                                    <i class="fas fa-info-circle text-info mr-1"></i>
                                    {{ __('Aucune métadonnée active dans ce groupe pour le moment. Choisissez un sous-groupe ci-dessous pour en activer :') }}
                                </div>
                                <div class="row">
                                    <template x-for="sg in availableSubgroups" :key="'empty-sg-' + sg.key">
                                        <div class="col-md-6 mb-2">
                                            <button type="button"
                                                    class="btn btn-white border w-100 text-left p-2 d-flex align-items-center shadow-sm"
                                                    style="gap: 0.65rem;"
                                                    @click="selectSubgroup(sg.key)">
                                                <svg width="36" height="36" viewBox="0 0 36 36"
                                                     style="width: 36px; height: 36px; flex: 0 0 36px;"
                                                     :style="'color:' + (activeMetaTabInfo?.accent || '#0ea5e9')">
                                                    <use :href="'#gapp-svg-' + sg.svg"></use>
                                                </svg>
                                                <div class="min-w-0 flex-fill">
                                                    <div class="font-weight-bold small text-dark" x-text="sg.label"></div>
                                                    <div class="text-muted" style="font-size: 0.74rem;" x-text="sg.totalCount + ' option(s) disponibles →'"></div>
                                                </div>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- GRILLE UNIFIÉE DES METADATA (Titre FR en gras + Clé technique + SVG 42x42 fixe) -->
                            <div class="row">
                                <template x-for="def in visibleMetaModalDefinitions" :key="'mdef-' + def.id">
                                    <div :class="(def.type === 'Json' || def.type === 'Text' || def.type === 'Object') ? 'col-12 mb-2' : 'col-md-6 mb-2'">
                                        <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between bg-white"
                                             :class="{
                                                 'border-info shadow-sm': focusedMetaRef === def.reference,
                                                 'border-success': focusedMetaRef !== def.reference && $store.gappStudio.findActiveMetadatum(def.scope, def.reference)
                                             }"
                                             @click="focusMetaDef(def)">
                                            <div class="d-flex align-items-start justify-content-between mb-2" style="gap: 0.5rem;">
                                                <div class="d-flex align-items-start min-w-0" style="gap: 0.55rem;">
                                                    <div class="gapp-meta-svg-box">
                                                        <svg width="42" height="42" viewBox="0 0 40 40"
                                                             :style="'color:' + (def.ui_tab_accent || '#0ea5e9')">
                                                            <use :href="'#gapp-svg-' + resolveMetaSvgId(def)"></use>
                                                        </svg>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="font-weight-bold small text-dark" style="line-height: 1.25;" x-text="def.title_fr || def.reference"></div>
                                                        <div class="d-flex flex-wrap align-items-center mt-1" style="gap: 0.3rem;">
                                                            <code style="font-size: 0.72rem;" x-text="def.reference"></code>
                                                            <span class="badge badge-light border" style="font-size: 0.65rem;" x-text="def.type"></span>
                                                            <span class="badge"
                                                                  :class="def.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                                                                  style="font-size: 0.65rem;"
                                                                  x-text="def.supported_v3 ? 'V3' : 'Legacy'"></span>
                                                            <span class="badge badge-warning text-dark"
                                                                  style="font-size: 0.65rem;"
                                                                  x-show="$store.gappStudio.isDraftDirty(def.scope, def.reference)">{{ __('Modifié') }}</span>
                                                        </div>
                                                        <div class="text-muted mt-1" style="font-size: 0.73rem; line-height: 1.3;" x-text="def.description"></div>
                                                    </div>
                                                </div>

                                                <div class="text-nowrap">
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-info mr-1"
                                                            x-show="def.example_value"
                                                            @click.stop="focusMetaDef(def); $store.gappStudio.applyGuideExample(def)"
                                                            title="{{ __('Appliquer l\'exemple') }}">
                                                        <i class="fas fa-magic"></i>
                                                    </button>
                                                    <template x-if="$store.gappStudio.findActiveMetadatum(def.scope, def.reference)">
                                                        <button type="button"
                                                                class="btn btn-xs btn-outline-danger"
                                                                @click.stop="$store.gappStudio.deleteMetadatum($store.gappStudio.findActiveMetadatum(def.scope, def.reference).id, def.reference)"
                                                                title="{{ __('Effacer') }}">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="pt-1 border-top">
                                                <template x-if="def.type === 'Boolean'">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="small text-muted">{{ __('État (sauvegarde auto)') }}</span>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <button type="button"
                                                                    class="btn px-3"
                                                                    :class="Boolean($store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]) ? 'btn-success text-white font-weight-bold' : 'btn-outline-secondary'"
                                                                    @click.stop="focusMetaDef(def); $store.gappStudio.saveDefinitionValue(def, true)">
                                                                {{ __('Oui') }}
                                                            </button>
                                                            <button type="button"
                                                                    class="btn px-3"
                                                                    :class="!Boolean($store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]) ? 'btn-secondary text-white font-weight-bold' : 'btn-outline-secondary'"
                                                                    @click.stop="focusMetaDef(def); $store.gappStudio.saveDefinitionValue(def, false)">
                                                                {{ __('Non') }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </template>

                                                <template x-if="def.type === 'Json' || def.type === 'Text' || def.type === 'Object'">
                                                    <div>
                                                        <textarea class="form-control form-control-sm font-monospace mb-1"
                                                                  rows="2"
                                                                  x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                                  @input="$store.gappStudio.markDraftDirty(def.scope, def.reference)"
                                                                  @focus="focusMetaDef(def)"
                                                                  :placeholder="def.example_value || def.default_value || ''"></textarea>
                                                        <div class="d-flex justify-content-end" style="gap: 0.35rem;">
                                                            <button type="button"
                                                                    class="btn btn-xs btn-outline-secondary"
                                                                    x-show="def.type === 'Json'"
                                                                    @click.stop="formatJsonDraft(def)">
                                                                <i class="fas fa-code mr-1"></i>{{ __('Formater JSON') }}
                                                            </button>
                                                            <button type="button"
                                                                    class="btn btn-xs btn-primary text-white font-weight-bold"
                                                                    @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                    :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference)">
                                                                <i class="fas fa-save mr-1"></i>{{ __('Sauver') }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </template>

                                                <template x-if="def.type !== 'Boolean' && def.type !== 'Json' && def.type !== 'Text' && def.type !== 'Object'">
                                                    <div class="input-group input-group-sm">
                                                        <input :type="(def.type === 'Integer' || def.type === 'Float') ? 'number' : 'text'"
                                                               class="form-control"
                                                               x-model="$store.gappStudio.draftMetaValues[$store.gappStudio.draftKey(def.scope, def.reference)]"
                                                               @input="$store.gappStudio.markDraftDirty(def.scope, def.reference)"
                                                               @focus="focusMetaDef(def)"
                                                               :placeholder="def.example_value || def.default_value || ''">
                                                        <div class="input-group-append">
                                                            <button type="button"
                                                                    class="btn btn-primary text-white font-weight-bold"
                                                                    @click.stop="$store.gappStudio.saveDefinitionValue(def)"
                                                                    :disabled="$store.gappStudio.savingKey === $store.gappStudio.draftKey(def.scope, def.reference)">
                                                                <i class="fas fa-save mr-1"></i>{{ __('Sauver') }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <template x-if="(metaModalSearch.trim() || metaModalSubgroup !== 'active') && visibleMetaModalDefinitions.length === 0">
                                <div class="alert alert-light border text-center small text-muted py-4">
                                    {{ __('Aucune métadonnée ne correspond au filtre actif. Essayez « Toutes » ou modifiez la recherche.') }}
                                </div>
                            </template>
                        </div>

                        <!-- Colonne droite : Panneau Guide & Exemple Contextuel -->
                        <div class="col-lg-4 mt-3 mt-lg-0 gapp-modal-scroll-col">
                            <div class="border rounded bg-light p-3 h-100">
                                <template x-if="focusedMetaDef">
                                    <div>
                                        <div class="d-flex align-items-center pb-2 mb-2 border-bottom" style="gap: 0.6rem;">
                                            <div class="gapp-meta-svg-box">
                                                <svg width="42" height="42" viewBox="0 0 40 40"
                                                     :style="'color:' + (focusedMetaDef.ui_tab_accent || '#0ea5e9')">
                                                    <use :href="'#gapp-svg-' + resolveMetaSvgId(focusedMetaDef)"></use>
                                                </svg>
                                            </div>
                                            <div class="min-w-0 flex-fill">
                                                <div class="font-weight-bold small text-dark" x-text="focusedMetaDef.title_fr || focusedMetaDef.reference"></div>
                                                <div class="small text-muted">
                                                    <code x-text="focusedMetaDef.reference"></code> ·
                                                    <span x-text="focusedMetaDef.type"></span> ·
                                                    <span x-text="focusedMetaDef.supported_v3 ? 'Natif V3' : 'Legacy'"></span>
                                                </div>
                                            </div>
                                        </div>

                                        <p class="small mb-2" x-text="focusedMetaDef.description || '—'"></p>

                                        <div class="alert alert-white border small p-2 mb-2">
                                            <strong class="d-block mb-1">{{ __('Aide saisie :') }}</strong>
                                            <span class="text-muted" x-text="focusedMetaDef.aide_saisie || '—'"></span>
                                        </div>

                                        <div x-show="focusedMetaDef.example_value">
                                            <div class="small font-weight-bold mb-1">{{ __('Exemple prêt à appliquer :') }}</div>
                                            <pre class="bg-white border p-2 rounded small mb-2" style="max-height: 220px; overflow-y: auto;" x-text="focusedMetaDef.example_value"></pre>
                                            <button type="button"
                                                    class="btn btn-sm btn-info text-white btn-block font-weight-bold"
                                                    @click="$store.gappStudio.applyGuideExample(focusedMetaDef)">
                                                <i class="fas fa-magic mr-1"></i>{{ __("Appliquer l'exemple") }}
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!focusedMetaDef">
                                    <div class="text-center text-muted small py-5">
                                        <i class="fas fa-mouse-pointer fa-2x mb-2 text-info"></i>
                                        <div>{{ __('Cliquez sur un sous-groupe ou une métadonnée à gauche pour afficher son schéma SVG, son aide à la saisie et son exemple.') }}</div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pied Modale -->
                <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center">
                    <div class="small">
                        <span class="badge badge-warning text-dark" x-show="dirtyModalDraftCount > 0"
                              x-text="dirtyModalDraftCount + ' modification(s) texte/JSON en brouillon'"></span>
                        <span class="text-muted" x-show="dirtyModalDraftCount === 0">
                            <i class="fas fa-check-circle text-success mr-1"></i>{{ __('Les choix Oui / Non sont enregistrés instantanément.') }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 0.4rem;">
                        <button type="button" class="btn btn-sm btn-secondary gapp-hdr-ctrl" data-dismiss="modal">{{ __('Fermer') }}</button>
                        <button type="button"
                                class="btn btn-sm btn-primary text-white font-weight-bold gapp-hdr-ctrl"
                                @click="saveActiveModalTabBatch()"
                                :disabled="$store.gappStudio.savingKey === 'modal-batch'">
                            <i class="fas fa-save mr-1"></i>{{ __("Enregistrer l'onglet") }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
