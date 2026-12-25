<div class="card card-outline card-info mb-0">
    <div class="card-header bg-white py-2 px-3">
        <template x-if="currentModel">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.5rem;">
                <div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                        <span class="badge badge-info" x-text="currentModel.package_name"></span>
                        <h5 class="mb-0 font-weight-bold">
                            <i class="fas mr-1 text-muted" :class="currentModel.icone || 'fa-table'"></i>
                            <span x-text="currentModel.name"></span>
                        </h5>
                        <code class="small text-muted" x-text="currentModel.table_name"></code>
                    </div>
                    <div class="mt-1 d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                        <span class="badge" :class="currentAudit.gapp_mode === 'V3' ? 'badge-success' : 'badge-warning text-dark'"
                              x-text="'Mode ' + currentAudit.gapp_mode + (currentAudit.gapp_version ? ' · ' + currentAudit.gapp_version : '')"></span>
                        <span class="badge badge-light border" x-text="'generationMode : ' + currentModel.generation_mode"></span>
                        <span class="badge" :class="(currentAudit.affichage_count + currentAudit.traitement_count) > 0 ? 'badge-warning text-dark' : 'badge-light border'"
                              x-text="(currentAudit.affichage_count + currentAudit.traitement_count) > 0 ? ((currentAudit.affichage_count + currentAudit.traitement_count) + ' custom/') : '100 % Natif'"></span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                    <a :href="'{{ route('eDataFields.index') }}?e_model_id=' + currentModel.id" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-external-link-alt mr-1"></i>{{ __('CRUD Champs') }}
                    </a>
                    <a :href="'{{ route('eMetadata.index') }}?e_model_id=' + currentModel.id" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-list-ul mr-1"></i>{{ __('CRUD Métadonnées') }}
                    </a>
                </div>
            </div>
        </template>
    </div>

    <div class="card-header p-0 border-bottom-0 bg-light">
        <ul class="nav nav-tabs px-2 pt-2">
            <li class="nav-item">
                <a href="#" class="nav-link small font-weight-bold" :class="{ 'active': activeTab === 'fields' }" @click.prevent="activeTab = 'fields'">
                    <i class="fas fa-th mr-1"></i>{{ __('Champs & Toggles') }}
                    <span class="badge badge-secondary ml-1" x-text="(workspace?.fields || []).length"></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link small font-weight-bold" :class="{ 'active': activeTab === 'model' }" @click.prevent="activeTab = 'model'">
                    <i class="fas fa-sliders-h mr-1"></i>{{ __('Entité & Métadonnées Modèle') }}
                    <span class="badge badge-secondary ml-1" x-text="(workspace?.model_metadata || []).length"></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link small font-weight-bold" :class="{ 'active': activeTab === 'relations' }" @click.prevent="activeTab = 'relations'">
                    <i class="fas fa-directions mr-1"></i>{{ __('Relations') }}
                    <span class="badge badge-secondary ml-1" x-text="(workspace?.relationships || []).length"></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link small font-weight-bold" :class="{ 'active': activeTab === 'audit' }" @click.prevent="activeTab = 'audit'">
                    <i class="fas fa-shield-alt mr-1"></i>{{ __('Audit Custom & Verrous') }}
                </a>
            </li>
        </ul>
    </div>

    <div class="card-body p-3 position-relative">
        <template x-if="loadingWorkspace">
            <div class="text-center py-4 text-muted small">
                <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Chargement du modèle...') }}
            </div>
        </template>

        <!-- ONGLET 1 : CHAMPS & TOGGLES + DRAG & DROP -->
        <div x-show="!loadingWorkspace && activeTab === 'fields'">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.5rem;">
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    </div>
                    <input type="text" class="form-control" x-model="fieldSearch" placeholder="{{ __('Filtrer les champs...') }}">
                </div>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <span class="small text-muted d-none d-md-inline">
                        <i class="fas fa-grip-vertical mr-1"></i>{{ __('Glisser-déposer les lignes pour modifier displayOrder') }}
                    </span>
                    <button type="button" class="btn btn-sm btn-success text-white font-weight-bold" @click="openNewFieldModal()" :disabled="!currentModel">
                        <i class="fas fa-plus mr-1"></i>{{ __('Nouveau Champ') }}
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light small">
                        <tr>
                            <th style="width: 58px;">#</th>
                            <th>{{ __('Champ') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="text-center">InTable <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('displayInTable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Form <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('displayInForm')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Sortable <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('sortable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Filter <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('filterable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Required <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('required')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-right">{{ __('Configuration') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(field, idx) in filteredFields" :key="field.id">
                            <tr class="gapp-dnd-row"
                                draggable="true"
                                @dragstart="onFieldDragStart($event, field)"
                                @dragover.prevent="onFieldDragOver($event, field)"
                                @dragleave="onFieldDragLeave(field)"
                                @drop.prevent="onFieldDrop($event, field)"
                                @dragend="onFieldDragEnd()"
                                :class="{
                                    'table-info': Number(selectedFieldId) === Number(field.id),
                                    'is-dragging': Number(dragFieldId) === Number(field.id),
                                    'is-drag-over': Number(dragOverFieldId) === Number(field.id)
                                }"
                                @click="selectField(field)">
                                <td class="text-nowrap small align-middle" style="cursor: grab;" title="{{ __('Glisser pour réordonner') }}">
                                    <i class="fas fa-grip-vertical text-muted mr-1"></i>
                                    <span class="font-weight-bold" x-text="field.display_order ?? (idx + 1)"></span>
                                </td>
                                <td class="align-middle">
                                    <div class="font-weight-bold small" x-text="field.translated_label"></div>
                                    <div class="small text-muted">
                                        <code x-text="field.name"></code>
                                        <template x-if="field.db_unique"><span class="badge badge-light border ml-1">Unique</span></template>
                                        <template x-if="field.calculable"><span class="badge badge-light border ml-1">Calculé</span></template>
                                        <template x-if="field.custom_ui?.has_custom"><span class="badge badge-info ml-1">Custom UI</span></template>
                                    </div>
                                </td>
                                <td class="align-middle"><span class="badge badge-light border" x-text="field.data_type"></span></td>
                                <template x-for="key in ['displayInTable', 'displayInForm', 'sortable', 'filterable', 'required']" :key="key">
                                    <td class="text-center align-middle">
                                        <button type="button"
                                                class="btn btn-xs"
                                                :class="field.toggles?.[key] ? 'btn-success text-white' : 'btn-outline-secondary'"
                                                @click.stop="toggleFieldBool(field, key)"
                                                x-text="field.toggles?.[key] ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></button>
                                    </td>
                                </template>
                                <td class="text-right align-middle text-nowrap">
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary font-weight-bold"
                                            @click.stop="openFieldInspector(field)">
                                        <i class="fas fa-sliders-h mr-1"></i>
                                        <span x-text="'Meta (' + (field.metadata || []).length + ')'"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ONGLET 2 : ENTITÉ & TOUTES LES MÉTADONNÉES MODEL -->
        <div x-show="!loadingWorkspace && activeTab === 'model'" x-cloak>
            <div class="card card-light border mb-3">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <strong class="small"><i class="fas fa-cube text-info mr-1"></i>{{ __('Identité & Comportement du Modèle') }}</strong>
                    <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold" @click="saveEntityProps()" :disabled="savingKey === 'entity:props'">
                        <i class="fas fa-save mr-1"></i>{{ __("Enregistrer l'entité") }}
                    </button>
                </div>
                <div class="card-body py-2">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small font-weight-bold">generationMode</span>
                            <button type="button" class="btn btn-xs btn-link p-0" @click="openGuide('generationMode')">
                                <i class="fas fa-book mr-1"></i>{{ __('Guide') }}
                            </button>
                        </div>
                        <div class="row">
                            <template x-for="mode in allowedGenerationModes" :key="mode">
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <div class="gapp-genmode-card" :class="{ 'is-active': currentModel?.generation_mode === mode }" @click="setGenerationMode(mode)">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <code class="font-weight-bold" x-text="mode"></code>
                                            <i class="fas fa-check-circle text-info" x-show="currentModel?.generation_mode === mode"></i>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="small font-weight-bold mb-1">iconModel (FontAwesome)</label>
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white"><i class="fas" :class="entityForm.icon_model || currentModel?.icone || 'fa-table'"></i></span>
                                </div>
                                <input type="text" class="form-control" x-model="entityForm.icon_model" placeholder="ex: fa-cubes">
                            </div>
                        </div>
                        <div class="col-md-3 mb-2 d-flex align-items-end pb-1">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-entity-pivot" x-model="entityForm.is_pivot_table">
                                <label class="custom-control-label small font-weight-bold" for="gapp-entity-pivot">{{ __('Table pivot') }}</label>
                            </div>
                        </div>
                        <div class="col-md-5 mb-2">
                            <label class="small font-weight-bold mb-1">{{ __('Description métier') }}</label>
                            <input type="text" class="form-control form-control-sm" x-model="entityForm.description" placeholder="{{ __('Description du modèle...') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.5rem;">
                <strong class="small">{{ __('Catalogue complet des métadonnées Model') }}</strong>
                <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                    <input type="text" class="form-control form-control-sm" style="width: 170px;" x-model="modelMetaSearch" placeholder="{{ __('Rechercher...') }}">
                    <select class="form-control form-control-sm" style="width: 140px;" x-model="modelMetaGroup">
                        <option value="all">{{ __('Tous groupes') }}</option>
                        <template x-for="g in modelDefGroups" :key="'mg-' + g">
                            <option :value="g" x-text="g"></option>
                        </template>
                    </select>
                    <div class="custom-control custom-switch ml-1">
                        <input type="checkbox" class="custom-control-input" id="gapp-show-all-model-defs" x-model="showAllModelDefs">
                        <label class="custom-control-label small" for="gapp-show-all-model-defs">{{ __('Non câblées V3') }}</label>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light small">
                        <tr>
                            <th style="width: 220px;">{{ __('Définition') }}</th>
                            <th>{{ __('Valeur') }}</th>
                            <th class="text-right" style="width: 200px;">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="def in filteredModelDefinitions" :key="'mdef-' + def.id">
                            <tr>
                                <td class="align-middle">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <code class="font-weight-bold small" x-text="def.reference"></code>
                                        <span class="badge" :class="def.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                                              x-text="def.supported_v3 ? 'V3' : 'Legacy'"></span>
                                    </div>
                                    <div class="small text-muted" x-text="def.groupe + ' · ' + def.type"></div>
                                </td>
                                <td class="align-middle">
                                    <template x-if="def.type === 'Boolean'">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox"
                                                   class="custom-control-input"
                                                   :id="'mmeta-' + def.id"
                                                   :checked="Boolean(draftMetaValues[draftKey('model', def.reference)])"
                                                   @change="saveDefinitionValue(def, $event.target.checked)">
                                            <label class="custom-control-label small" :for="'mmeta-' + def.id"
                                                   x-text="Boolean(draftMetaValues[draftKey('model', def.reference)]) ? '{{ __('Activé') }}' : '{{ __('Désactivé') }}'"></label>
                                        </div>
                                    </template>
                                    <template x-if="def.type === 'Json' || def.type === 'Text' || def.type === 'Object'">
                                        <textarea class="form-control form-control-sm font-monospace"
                                                  rows="2"
                                                  x-model="draftMetaValues[draftKey('model', def.reference)]"
                                                  :placeholder="def.example_value || def.default_value || ''"></textarea>
                                    </template>
                                    <template x-if="def.type !== 'Boolean' && def.type !== 'Json' && def.type !== 'Text' && def.type !== 'Object'">
                                        <input :type="(def.type === 'Integer' || def.type === 'Float') ? 'number' : 'text'"
                                               class="form-control form-control-sm"
                                               x-model="draftMetaValues[draftKey('model', def.reference)]"
                                               :placeholder="def.example_value || def.default_value || ''">
                                    </template>
                                </td>
                                <td class="align-middle text-right text-nowrap">
                                    <template x-if="def.type !== 'Boolean'">
                                        <button type="button"
                                                class="btn btn-xs btn-primary text-white mr-1"
                                                @click="saveDefinitionValue(def)"
                                                :disabled="savingKey === draftKey('model', def.reference)">
                                            <i class="fas fa-save mr-1"></i>{{ __('Sauver') }}
                                        </button>
                                    </template>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-info mr-1"
                                            x-show="def.example_value"
                                            @click="applyGuideExample(def)"
                                            title="{{ __('Appliquer l\'exemple') }}">
                                        <i class="fas fa-magic"></i>
                                    </button>
                                    <template x-if="findActiveMetadatum('model', def.reference)">
                                        <button type="button"
                                                class="btn btn-xs btn-outline-danger mr-1"
                                                @click="deleteMetadatum(findActiveMetadatum('model', def.reference).id, def.reference)"
                                                title="{{ __('Effacer cette métadonnée') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </template>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" @click="openGuide(def.reference)" title="Guide">
                                        <i class="fas fa-question"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ONGLET 3 : RELATIONS -->
        <div x-show="!loadingWorkspace && activeTab === 'relations'" x-cloak>
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light small">
                    <tr><th>{{ __('Relation') }}</th><th>{{ __('Type') }}</th><th>{{ __('Sens') }}</th><th>{{ __('Modèle lié') }}</th><th>EditHasMany</th></tr>
                </thead>
                <tbody>
                    <template x-if="(workspace?.relationships || []).length === 0">
                        <tr><td colspan="5" class="text-center text-muted small py-3">{{ __('Aucune relation détectée.') }}</td></tr>
                    </template>
                    <template x-for="rel in (workspace?.relationships || [])" :key="rel.id + '-' + rel.direction">
                        <tr>
                            <td class="font-weight-bold small" x-text="rel.name"></td>
                            <td><span class="badge badge-info text-white" x-text="rel.type"></span></td>
                            <td class="small" x-text="rel.direction"></td>
                            <td><code x-text="rel.related_model"></code></td>
                            <td>
                                <span class="badge" :class="rel.edit_has_many ? 'badge-success' : 'badge-light border'"
                                      x-text="rel.edit_has_many ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- ONGLET 4 : AUDIT CUSTOM & VERROUS -->
        <div x-show="!loadingWorkspace && activeTab === 'audit'" x-cloak>
            <div class="row">
                <div class="col-md-4 mb-2">
                    <div class="border rounded p-2 h-100 small">
                        <div class="font-weight-bold text-primary mb-1">{{ __('Affichage personnalisé') }} (<span x-text="currentAudit.affichage_count"></span>)</div>
                        <template x-if="(currentAudit.affichage_files || []).length === 0">
                            <span class="text-muted">{{ __('Natif (aucune surcharge custom/)') }}</span>
                        </template>
                        <ul class="pl-3 mb-0">
                            <template x-for="f in (currentAudit.affichage_files || [])" :key="f">
                                <li><code x-text="f"></code></li>
                            </template>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="border rounded p-2 h-100 small">
                        <div class="font-weight-bold text-info mb-1">{{ __('Traitement personnalisé') }} (<span x-text="currentAudit.traitement_count"></span>)</div>
                        <template x-if="(currentAudit.traitement_files || []).length === 0">
                            <span class="text-muted">{{ __('Natif (aucun fichier métier surchargé)') }}</span>
                        </template>
                        <ul class="pl-3 mb-0">
                            <template x-for="f in (currentAudit.traitement_files || [])" :key="f">
                                <li><code x-text="f"></code></li>
                            </template>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="border rounded p-2 h-100 small" :class="(currentAudit.unlocked_base_files || []).length > 0 ? 'border-danger bg-light' : 'bg-light'">
                        <div class="font-weight-bold mb-1">{{ __('Fichiers Base* déverrouillés') }} (<span x-text="(currentAudit.unlocked_base_files || []).length"></span>)</div>
                        <template x-if="(currentAudit.unlocked_base_files || []).length === 0">
                            <span class="text-muted">{{ __('Tous les verrous Base* sont intacts.') }}</span>
                        </template>
                        <ul class="pl-3 mb-0">
                            <template x-for="f in (currentAudit.unlocked_base_files || [])" :key="f">
                                <li><code x-text="f"></code></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
