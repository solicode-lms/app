@include('PkgGapp::gappStudio._group_svg')
@include('PkgGapp::gappStudio._meta_svg')

<div class="modal fade" id="gapp-studio-meta-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document" style="max-width: 1180px;">
        <div class="modal-content">
            <!-- En-tête Modale -->
            <div class="modal-header bg-white border-bottom py-2 px-3 align-items-center">
                <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                    <span class="badge"
                          :class="metaModalScope === 'field' ? 'badge-primary' : 'badge-info text-white'"
                          x-text="metaModalScope === 'field' ? '{{ __('Champ') }}' : '{{ __('Modèle') }}'"></span>

                    <h6 class="modal-title font-weight-bold mb-0"
                        x-text="metaModalScope === 'field' ? (currentField?.translated_label || currentField?.name || '') : (currentModel?.name || '')"></h6>

                    <code class="small text-muted"
                          x-text="metaModalScope === 'field' ? (currentField ? (currentField.name + ' · ' + currentField.data_type) : '') : (currentModel?.table_name || '')"></code>

                    <div class="btn-group btn-group-xs ml-1" x-show="metaModalScope === 'field'">
                        <button type="button"
                                class="btn btn-outline-secondary"
                                @click="navigateFieldModal(-1)"
                                :disabled="!canNavigateField(-1)"
                                title="{{ __('Champ précédent') }}">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button type="button"
                                class="btn btn-outline-secondary"
                                @click="navigateFieldModal(1)"
                                :disabled="!canNavigateField(1)"
                                title="{{ __('Champ suivant') }}">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                    <div class="btn-group btn-group-xs" role="group">
                        <button type="button" class="btn"
                                :class="metaModalFilterMode === 'v3' ? 'btn-success text-white font-weight-bold' : 'btn-outline-secondary'"
                                @click="metaModalFilterMode = 'v3'">{{ __('Natif V3') }}</button>
                        <button type="button" class="btn"
                                :class="metaModalFilterMode === 'active' ? 'btn-primary text-white font-weight-bold' : 'btn-outline-secondary'"
                                @click="metaModalFilterMode = 'active'">{{ __('Actives') }}</button>
                        <button type="button" class="btn"
                                :class="metaModalFilterMode === 'all' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'"
                                @click="metaModalFilterMode = 'all'">{{ __('Toutes') }}</button>
                    </div>

                    <div class="input-group input-group-sm" style="width: 210px;">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                        </div>
                        <input type="text"
                               class="form-control"
                               x-model="metaModalSearch"
                               placeholder="{{ __('Chercher MetaData...') }}">
                    </div>

                    <button type="button" class="close ml-1" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Barre d'onglets Groupes avec SVG Abstraits -->
            <div class="bg-light border-bottom px-3 py-2">
                <div class="d-flex flex-wrap" style="gap: 0.45rem;">
                    <template x-for="tab in metaModalTabs" :key="'mtab-' + tab.key">
                        <button type="button"
                                class="btn btn-sm d-flex align-items-center text-left"
                                style="gap: 0.45rem; border-radius: 0.5rem;"
                                :class="metaModalTab === tab.key && !metaModalSearch.trim() ? 'btn-white border-primary shadow-sm font-weight-bold' : 'btn-outline-secondary bg-white'"
                                @click="metaModalSearch = ''; metaModalTab = tab.key">
                            <svg style="width: 24px; height: 24px; flex: 0 0 24px;" viewBox="0 0 48 48">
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
                <div class="row">
                    <!-- Colonne gauche : Bannière Hero + Formulaires & Cartes SVG -->
                    <div class="col-lg-8 pr-lg-2" style="max-height: 62vh; overflow-y: auto;">
                        <!-- Bannière Hero du groupe actif -->
                        <div class="d-flex align-items-center p-2 mb-3 rounded border bg-light" style="gap: 0.75rem;" x-show="activeMetaTabInfo">
                            <svg style="width: 52px; height: 52px; flex: 0 0 52px;" viewBox="0 0 48 48" x-show="!metaModalSearch.trim()">
                                <use :href="'#gapp-svg-group-' + (activeMetaTabInfo?.key || 'form')"></use>
                            </svg>
                            <div class="min-w-0 flex-fill">
                                <div class="d-flex align-items-center" style="gap: 0.4rem;">
                                    <strong class="small"
                                            x-text="metaModalSearch.trim() ? ('Recherche multi-onglets : « ' + metaModalSearch + ' »') : (activeMetaTabInfo?.label || '')"></strong>
                                    <span class="badge badge-info text-white"
                                          x-text="visibleMetaModalDefinitions.length + ' option(s)'"></span>
                                </div>
                                <div class="small text-muted"
                                     x-text="metaModalSearch.trim() ? '{{ __('Résultats filtrés sur tous les groupes de métadonnées.') }}' : (activeMetaTabInfo?.description || '')"></div>
                            </div>
                        </div>

                        <!-- Bloc SQL (Onglet Base SQL d'un Champ) -->
                        <div class="card card-light border mb-3"
                             x-show="metaModalScope === 'field' && metaModalTab === 'base_sql' && !metaModalSearch.trim() && currentField">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <strong class="small"><i class="fas fa-database text-primary mr-1"></i>{{ __('Attributs SQL & Eloquent (EDataField)') }}</strong>
                                <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold"
                                        @click="saveFieldProps()"
                                        :disabled="savingKey === ('field-sql:' + currentField?.id)">
                                    <i class="fas fa-save mr-1"></i>{{ __('Enregistrer SQL') }}
                                </button>
                            </div>
                            <div class="card-body p-2 small">
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <label class="font-weight-bold mb-1">{{ __('Nom technique') }}</label>
                                        <input type="text" class="form-control form-control-sm" x-model="fieldForm.name">
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="font-weight-bold mb-1">{{ __('Type') }}</label>
                                        <select class="form-control form-control-sm" x-model="fieldForm.data_type">
                                            <template x-for="t in fieldTypes" :key="'mft-' + t">
                                                <option :value="t" x-text="t"></option>
                                            </template>
                                            <option value="ManyToOne">ManyToOne</option>
                                            <option value="HasMany">HasMany</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <label class="font-weight-bold mb-1">{{ __('Valeur par défaut') }}</label>
                                        <input type="text" class="form-control form-control-sm" x-model="fieldForm.default_value" placeholder="null">
                                    </div>
                                    <div class="col-md-6 mb-2 d-flex align-items-center" style="gap: 1rem;">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="modal-f-nullable" x-model="fieldForm.db_nullable">
                                            <label class="custom-control-label" for="modal-f-nullable">db_nullable</label>
                                        </div>
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="modal-f-unique" x-model="fieldForm.db_unique">
                                            <label class="custom-control-label" for="modal-f-unique">db_unique</label>
                                        </div>
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="modal-f-calc" x-model="fieldForm.calculable">
                                            <label class="custom-control-label" for="modal-f-calc">{{ __('Calculable') }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <input type="text" class="form-control form-control-sm" x-model="fieldForm.description" placeholder="{{ __('Description métier du champ...') }}">
                                    </div>
                                    <div class="col-12" x-show="fieldForm.calculable">
                                        <textarea class="form-control form-control-sm font-monospace" rows="2" x-model="fieldForm.calculable_sql" placeholder="SELECT ..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bloc Identité EModel (Onglet Identité d'un Modèle) -->
                        <div class="card card-light border mb-3"
                             x-show="metaModalScope === 'model' && metaModalTab === 'identity' && !metaModalSearch.trim() && currentModel">
                            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                <strong class="small"><i class="fas fa-cube text-info mr-1"></i>{{ __('Identité & Mode de Génération (EModel)') }}</strong>
                                <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold"
                                        @click="saveEntityProps()"
                                        :disabled="savingKey === 'entity:props'">
                                    <i class="fas fa-save mr-1"></i>{{ __("Enregistrer l'entité") }}
                                </button>
                            </div>
                            <div class="card-body p-2 small">
                                <div class="row mb-2">
                                    <template x-for="mode in allowedGenerationModes" :key="'mmode-' + mode">
                                        <div class="col-md-3 col-6 mb-1">
                                            <div class="gapp-genmode-card py-1 px-2"
                                                 :class="{ 'is-active': currentModel?.generation_mode === mode }"
                                                 @click="setGenerationMode(mode)">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <code class="font-weight-bold" x-text="mode"></code>
                                                    <i class="fas fa-check-circle text-info" x-show="currentModel?.generation_mode === mode"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-1">
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-white"><i class="fas" :class="entityForm.icon_model || currentModel?.icone || 'fa-table'"></i></span>
                                            </div>
                                            <input type="text" class="form-control" x-model="entityForm.icon_model" placeholder="iconModel (fa-cubes)">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-1 d-flex align-items-center">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="modal-m-pivot" x-model="entityForm.is_pivot_table">
                                            <label class="custom-control-label" for="modal-m-pivot">{{ __('Table pivot') }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-5 mb-1">
                                        <input type="text" class="form-control form-control-sm" x-model="entityForm.description" placeholder="{{ __('Description du modèle...') }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Grille 2 colonnes pour les options Booléennes -->
                        <div class="mb-3" x-show="visibleMetaModalBooleans.length > 0">
                            <div class="small font-weight-bold text-muted text-uppercase mb-2">{{ __('Options rapides (sauvegarde instantanée)') }}</div>
                            <div class="row">
                                <template x-for="def in visibleMetaModalBooleans" :key="'mbool-' + def.id">
                                    <div class="col-md-6 mb-2">
                                        <div class="border rounded p-2 h-100 d-flex align-items-center justify-content-between"
                                             style="gap: 0.5rem; cursor: pointer;"
                                             :class="Boolean(draftMetaValues[draftKey(def.scope, def.reference)]) ? 'border-success bg-light' : (focusedMetaRef === def.reference ? 'border-info' : 'bg-white')"
                                             @click="focusMetaDef(def)">
                                            <div class="d-flex align-items-center min-w-0" style="gap: 0.5rem;">
                                                <svg style="width: 34px; height: 34px; flex: 0 0 34px;" viewBox="0 0 40 40"
                                                     :style="'color:' + (def.ui_tab_accent || '#0ea5e9')">
                                                    <use :href="'#gapp-svg-' + resolveMetaSvgId(def)"></use>
                                                </svg>
                                                <div class="min-w-0">
                                                    <div class="d-flex align-items-center" style="gap: 0.3rem;">
                                                        <code class="small font-weight-bold text-truncate" x-text="def.reference"></code>
                                                        <span class="badge" :class="def.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                                                              style="font-size: 0.65rem;"
                                                              x-text="def.supported_v3 ? 'V3' : 'Legacy'"></span>
                                                    </div>
                                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;" x-text="def.description"></div>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-center text-nowrap" style="gap: 0.25rem;" @click.stop>
                                                <template x-if="findActiveMetadatum(def.scope, def.reference)">
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-danger"
                                                            @click="deleteMetadatum(findActiveMetadatum(def.scope, def.reference).id, def.reference)"
                                                            title="{{ __('Effacer') }}">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </template>
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox"
                                                           class="custom-control-input"
                                                           :id="'modal-sw-' + def.id"
                                                           :checked="Boolean(draftMetaValues[draftKey(def.scope, def.reference)])"
                                                           @change="focusMetaDef(def); saveDefinitionValue(def, $event.target.checked)">
                                                    <label class="custom-control-label" :for="'modal-sw-' + def.id"></label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Cartes Structurées pour Texte, Nombres, Enum & JSON -->
                        <div x-show="visibleMetaModalInputs.length > 0">
                            <div class="small font-weight-bold text-muted text-uppercase mb-2">{{ __('Paramètres avancés & JSON') }}</div>
                            <template x-for="def in visibleMetaModalInputs" :key="'minp-' + def.id">
                                <div class="border rounded p-2 mb-2 bg-white"
                                     :class="{ 'border-info shadow-sm': focusedMetaRef === def.reference }"
                                     @click="focusMetaDef(def)">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-1" style="gap: 0.4rem;">
                                        <div class="d-flex align-items-center min-w-0" style="gap: 0.5rem;">
                                            <svg style="width: 34px; height: 34px; flex: 0 0 34px;" viewBox="0 0 40 40"
                                                 :style="'color:' + (def.ui_tab_accent || '#0ea5e9')">
                                                <use :href="'#gapp-svg-' + resolveMetaSvgId(def)"></use>
                                            </svg>
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center" style="gap: 0.35rem;">
                                                    <code class="font-weight-bold small" x-text="def.reference"></code>
                                                    <span class="badge badge-light border" x-text="def.type"></span>
                                                    <span class="badge" :class="def.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                                                          x-text="def.supported_v3 ? 'V3' : 'Legacy'"></span>
                                                    <span class="badge badge-warning text-dark"
                                                          x-show="isDraftDirty(def.scope, def.reference)">{{ __('Non enregistré') }}</span>
                                                </div>
                                                <div class="text-muted" style="font-size: 0.74rem;" x-text="def.description"></div>
                                            </div>
                                        </div>

                                        <div class="text-nowrap">
                                            <button type="button"
                                                    class="btn btn-xs btn-outline-secondary mr-1"
                                                    x-show="def.type === 'Json'"
                                                    @click.stop="formatJsonDraft(def)"
                                                    title="{{ __('Indenter le JSON') }}">
                                                <i class="fas fa-code mr-1"></i>JSON
                                            </button>
                                            <button type="button"
                                                    class="btn btn-xs btn-outline-info mr-1"
                                                    x-show="def.example_value"
                                                    @click.stop="focusMetaDef(def); applyGuideExample(def)"
                                                    title="{{ __('Appliquer l\'exemple') }}">
                                                <i class="fas fa-magic mr-1"></i>{{ __('Exemple') }}
                                            </button>
                                            <template x-if="findActiveMetadatum(def.scope, def.reference)">
                                                <button type="button"
                                                        class="btn btn-xs btn-outline-danger mr-1"
                                                        @click.stop="deleteMetadatum(findActiveMetadatum(def.scope, def.reference).id, def.reference)"
                                                        title="{{ __('Effacer') }}">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </template>
                                            <button type="button"
                                                    class="btn btn-xs btn-primary text-white font-weight-bold"
                                                    @click.stop="saveDefinitionValue(def)"
                                                    :disabled="savingKey === draftKey(def.scope, def.reference)">
                                                <i class="fas fa-save mr-1"></i>{{ __('Sauver') }}
                                            </button>
                                        </div>
                                    </div>

                                    <template x-if="def.type === 'Json' || def.type === 'Text' || def.type === 'Object'">
                                        <textarea class="form-control form-control-sm font-monospace mt-1"
                                                  rows="3"
                                                  x-model="draftMetaValues[draftKey(def.scope, def.reference)]"
                                                  @input="markDraftDirty(def.scope, def.reference)"
                                                  @focus="focusMetaDef(def)"
                                                  :placeholder="def.example_value || def.default_value || ''"></textarea>
                                    </template>
                                    <template x-if="def.type !== 'Json' && def.type !== 'Text' && def.type !== 'Object'">
                                        <input :type="(def.type === 'Integer' || def.type === 'Float') ? 'number' : 'text'"
                                               class="form-control form-control-sm mt-1"
                                               x-model="draftMetaValues[draftKey(def.scope, def.reference)]"
                                               @input="markDraftDirty(def.scope, def.reference)"
                                               @focus="focusMetaDef(def)"
                                               :placeholder="def.example_value || def.default_value || ''">
                                    </template>
                                </div>
                            </template>
                        </div>

                        <template x-if="visibleMetaModalDefinitions.length === 0">
                            <div class="alert alert-light border text-center small text-muted py-4">
                                {{ __('Aucune métadonnée ne correspond au filtre actif. Essayez « Toutes » ou modifiez la recherche.') }}
                            </div>
                        </template>
                    </div>

                    <!-- Colonne droite : Panneau Guide & Exemple Contextuel -->
                    <div class="col-lg-4 mt-3 mt-lg-0">
                        <div class="border rounded bg-light p-3 h-100">
                            <template x-if="focusedMetaDef">
                                <div>
                                    <div class="d-flex align-items-center pb-2 mb-2 border-bottom" style="gap: 0.6rem;">
                                        <svg style="width: 40px; height: 40px; flex: 0 0 40px;" viewBox="0 0 40 40"
                                             :style="'color:' + (focusedMetaDef.ui_tab_accent || '#0ea5e9')">
                                            <use :href="'#gapp-svg-' + resolveMetaSvgId(focusedMetaDef)"></use>
                                        </svg>
                                        <div class="min-w-0 flex-fill">
                                            <code class="font-weight-bold d-block text-truncate" x-text="focusedMetaDef.reference"></code>
                                            <div class="small text-muted">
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
                                        <pre class="bg-white border p-2 rounded small mb-2" style="max-height: 180px; overflow-y: auto;" x-text="focusedMetaDef.example_value"></pre>
                                        <button type="button"
                                                class="btn btn-sm btn-info text-white btn-block font-weight-bold"
                                                @click="applyGuideExample(focusedMetaDef)">
                                            <i class="fas fa-magic mr-1"></i>{{ __("Appliquer l'exemple") }}
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!focusedMetaDef">
                                <div class="text-center text-muted small py-5">
                                    <i class="fas fa-mouse-pointer fa-2x mb-2 text-info"></i>
                                    <div>{{ __('Cliquez sur une métadonnée à gauche pour afficher son schéma SVG, son aide à la saisie et son exemple.') }}</div>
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
                        <i class="fas fa-check-circle text-success mr-1"></i>{{ __('Les interrupteurs Booléens sont enregistrés instantanément.') }}
                    </span>
                </div>
                <div class="d-flex align-items-center" style="gap: 0.4rem;">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">{{ __('Fermer') }}</button>
                    <button type="button"
                            class="btn btn-sm btn-primary text-white font-weight-bold"
                            @click="saveActiveModalTabBatch()"
                            :disabled="savingKey === 'modal-batch'">
                        <i class="fas fa-save mr-1"></i>{{ __("Enregistrer l'onglet") }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
