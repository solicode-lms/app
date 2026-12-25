<div class="card card-outline card-info mb-0" x-data="gappStudioWorkspace">
    <div class="card-header bg-white py-2 px-3">
        <template x-if="$store.gappStudio.currentModel">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.5rem;">
                <div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                        <span class="badge badge-info" x-text="$store.gappStudio.currentModel.package_name"></span>
                        <h5 class="mb-0 font-weight-bold">
                            <i class="fas mr-1 text-muted" :class="$store.gappStudio.currentModel.icone || 'fa-table'"></i>
                            <span x-text="$store.gappStudio.currentModel.name"></span>
                        </h5>
                        <code class="small text-muted" x-text="$store.gappStudio.currentModel.table_name"></code>
                    </div>
                    <div class="mt-1 d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                        <span class="badge" :class="$store.gappStudio.currentAudit.gapp_mode === 'V3' ? 'badge-success' : 'badge-warning text-dark'"
                              x-text="'Mode ' + $store.gappStudio.currentAudit.gapp_mode + ($store.gappStudio.currentAudit.gapp_version ? ' · ' + $store.gappStudio.currentAudit.gapp_version : '')"></span>
                        <span class="badge badge-light border" x-text="'generationMode : ' + $store.gappStudio.currentModel.generation_mode"></span>
                        <span class="badge" :class="($store.gappStudio.currentAudit.affichage_count + $store.gappStudio.currentAudit.traitement_count) > 0 ? 'badge-warning text-dark' : 'badge-light border'"
                              x-text="($store.gappStudio.currentAudit.affichage_count + $store.gappStudio.currentAudit.traitement_count) > 0 ? (($store.gappStudio.currentAudit.affichage_count + $store.gappStudio.currentAudit.traitement_count) + ' custom/') : '100 % Natif'"></span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                    <button type="button"
                            class="btn btn-sm btn-primary text-white font-weight-bold gapp-hdr-ctrl"
                            @click="$store.gappStudio.openModelMetaModal('identity')">
                        <i class="fas fa-sliders-h mr-1"></i>
                        <span x-text="'Meta Modèle (' + ($store.gappStudio.workspace?.model_metadata || []).length + ')'"></span>
                    </button>
                    <a :href="'{{ route('eDataFields.index') }}?e_model_id=' + $store.gappStudio.currentModel.id" class="btn btn-sm btn-outline-secondary gapp-hdr-ctrl">
                        <i class="fas fa-external-link-alt mr-1"></i>{{ __('CRUD Champs') }}
                    </a>
                    <a :href="'{{ route('eMetadata.index') }}?e_model_id=' + $store.gappStudio.currentModel.id" class="btn btn-sm btn-outline-secondary gapp-hdr-ctrl">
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
                    <span class="badge badge-secondary ml-1" x-text="($store.gappStudio.workspace?.fields || []).length"></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link small font-weight-bold" :class="{ 'active': activeTab === 'model' }" @click.prevent="activeTab = 'model'">
                    <i class="fas fa-sliders-h mr-1"></i>{{ __('Entité & Métadonnées Modèle') }}
                    <span class="badge badge-secondary ml-1" x-text="($store.gappStudio.workspace?.model_metadata || []).length"></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link small font-weight-bold" :class="{ 'active': activeTab === 'relations' }" @click.prevent="activeTab = 'relations'">
                    <i class="fas fa-directions mr-1"></i>{{ __('Relations') }}
                    <span class="badge badge-secondary ml-1" x-text="($store.gappStudio.workspace?.relationships || []).length"></span>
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
        <template x-if="$store.gappStudio.loadingWorkspace">
            <div class="text-center py-4 text-muted small">
                <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Chargement du modèle...') }}
            </div>
        </template>

        <!-- ONGLET 1 : CHAMPS & TOGGLES + DRAG & DROP -->
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'fields'">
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
                    <button type="button" class="btn btn-sm btn-success text-white font-weight-bold gapp-hdr-ctrl" @click="openNewFieldModal()" :disabled="!$store.gappStudio.currentModel">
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
                            <th class="text-center">InTable <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="$store.gappStudio.openGuide('displayInTable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Form <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="$store.gappStudio.openGuide('displayInForm')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Sortable <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="$store.gappStudio.openGuide('sortable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Filter <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="$store.gappStudio.openGuide('filterable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
                            <th class="text-center">Required <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="$store.gappStudio.openGuide('required')" title="Guide"><i class="fas fa-question-circle text-info"></i></button></th>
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
                                    'table-info': Number($store.gappStudio.selectedFieldId) === Number(field.id),
                                    'is-dragging': Number(dragFieldId) === Number(field.id),
                                    'is-drag-over': Number(dragOverFieldId) === Number(field.id)
                                }"
                                @click="$store.gappStudio.selectField(field)">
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
                                                @click.stop="$store.gappStudio.toggleFieldBool(field, key)"
                                                x-text="field.toggles?.[key] ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></button>
                                    </td>
                                </template>
                                <td class="text-right align-middle text-nowrap">
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary font-weight-bold"
                                            @click.stop="$store.gappStudio.openFieldMetaModal(field)">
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

        <!-- ONGLET 2 : ENTITÉ & SYNTHÈSE MODÈLE -->
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'model'" x-cloak>
            <div class="card card-light border mb-3">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <strong class="small"><i class="fas fa-cube text-info mr-1"></i>{{ __('Identité & Comportement du Modèle') }}</strong>
                    <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold"
                            @click="$store.gappStudio.saveEntityProps()"
                            :disabled="$store.gappStudio.savingKey === 'entity:props'">
                        <i class="fas fa-save mr-1"></i>{{ __("Enregistrer l'entité") }}
                    </button>
                </div>
                <div class="card-body py-2">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small font-weight-bold">generationMode</span>
                            <button type="button" class="btn btn-xs btn-link p-0" @click="$store.gappStudio.openGuide('generationMode')">
                                <i class="fas fa-book mr-1"></i>{{ __('Guide') }}
                            </button>
                        </div>
                        <div class="row">
                            <template x-for="mode in $store.gappStudio.allowedGenerationModes" :key="mode">
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <div class="gapp-genmode-card"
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
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="small font-weight-bold mb-1">iconModel (FontAwesome)</label>
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white"><i class="fas" :class="$store.gappStudio.entityForm.icon_model || $store.gappStudio.currentModel?.icone || 'fa-table'"></i></span>
                                </div>
                                <input type="text" class="form-control" x-model="$store.gappStudio.entityForm.icon_model" placeholder="ex: fa-cubes">
                            </div>
                        </div>
                        <div class="col-md-3 mb-2 d-flex align-items-end pb-1">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="gapp-entity-pivot" x-model="$store.gappStudio.entityForm.is_pivot_table">
                                <label class="custom-control-label small font-weight-bold" for="gapp-entity-pivot">{{ __('Table pivot') }}</label>
                            </div>
                        </div>
                        <div class="col-md-5 mb-2">
                            <label class="small font-weight-bold mb-1">{{ __('Description métier') }}</label>
                            <input type="text" class="form-control form-control-sm" x-model="$store.gappStudio.entityForm.description" placeholder="{{ __('Description du modèle...') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.5rem;">
                <strong class="small">{{ __('Métadonnées actives du Modèle') }} (<span x-text="($store.gappStudio.workspace?.model_metadata || []).length"></span>)</strong>
                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" @click="$store.gappStudio.openModelMetaModal('form')">
                    <i class="fas fa-layer-group mr-1"></i>{{ __('Configurer par onglets dans la Modale') }}
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light small">
                        <tr>
                            <th>{{ __('Définition') }}</th>
                            <th>{{ __('Groupe') }}</th>
                            <th>{{ __('Valeur active') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="($store.gappStudio.workspace?.model_metadata || []).length === 0">
                            <tr>
                                <td colspan="4" class="text-center text-muted small py-3">
                                    {{ __('Aucune métadonnée spécifique active — utilisez le bouton ci-dessus pour configurer les onglets Form / Tableau / Show.') }}
                                </td>
                            </tr>
                        </template>
                        <template x-for="mm in ($store.gappStudio.workspace?.model_metadata || [])" :key="mm.id">
                            <tr>
                                <td class="align-middle">
                                    <div class="font-weight-bold small text-dark" x-text="mm.title_fr || mm.definition_reference"></div>
                                    <code class="small" x-text="mm.definition_reference"></code>
                                    <span class="badge ml-1" :class="mm.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                                          x-text="mm.supported_v3 ? 'V3' : 'Legacy'"></span>
                                </td>
                                <td class="align-middle small text-muted" x-text="mm.groupe"></td>
                                <td class="align-middle small"><code class="text-dark" x-text="typeof mm.value === 'object' ? JSON.stringify(mm.value) : (mm.value ?? '—')"></code></td>
                                <td class="align-middle text-right text-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-primary mr-1"
                                            @click="$store.gappStudio.openModelMetaModal(null, mm.definition_reference)">
                                        <i class="fas fa-edit mr-1"></i>{{ __('Modifier') }}
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger mr-1"
                                            @click="$store.gappStudio.deleteMetadatum(mm.id, mm.definition_reference)" title="{{ __('Effacer') }}">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" @click="$store.gappStudio.openGuide(mm.definition_reference)" title="Guide">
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
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'relations'" x-cloak>
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light small">
                    <tr><th>{{ __('Relation') }}</th><th>{{ __('Type') }}</th><th>{{ __('Sens') }}</th><th>{{ __('Modèle lié') }}</th><th>EditHasMany</th></tr>
                </thead>
                <tbody>
                    <template x-if="($store.gappStudio.workspace?.relationships || []).length === 0">
                        <tr><td colspan="5" class="text-center text-muted small py-3">{{ __('Aucune relation détectée.') }}</td></tr>
                    </template>
                    <template x-for="rel in ($store.gappStudio.workspace?.relationships || [])" :key="rel.id + '-' + rel.direction">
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
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'audit'" x-cloak>
            <div class="row">
                <div class="col-md-4 mb-2">
                    <div class="border rounded p-2 h-100 small">
                        <div class="font-weight-bold text-primary mb-1">{{ __('Affichage personnalisé') }} (<span x-text="$store.gappStudio.currentAudit.affichage_count"></span>)</div>
                        <template x-if="($store.gappStudio.currentAudit.affichage_files || []).length === 0">
                            <span class="text-muted">{{ __('Natif (aucune surcharge custom/)') }}</span>
                        </template>
                        <ul class="pl-3 mb-0">
                            <template x-for="f in ($store.gappStudio.currentAudit.affichage_files || [])" :key="f">
                                <li><code x-text="f"></code></li>
                            </template>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="border rounded p-2 h-100 small">
                        <div class="font-weight-bold text-info mb-1">{{ __('Traitement personnalisé') }} (<span x-text="$store.gappStudio.currentAudit.traitement_count"></span>)</div>
                        <template x-if="($store.gappStudio.currentAudit.traitement_files || []).length === 0">
                            <span class="text-muted">{{ __('Natif (aucun fichier métier surchargé)') }}</span>
                        </template>
                        <ul class="pl-3 mb-0">
                            <template x-for="f in ($store.gappStudio.currentAudit.traitement_files || [])" :key="f">
                                <li><code x-text="f"></code></li>
                            </template>
                        </ul>
                    </div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="border rounded p-2 h-100 small" :class="($store.gappStudio.currentAudit.unlocked_base_files || []).length > 0 ? 'border-danger bg-light' : 'bg-light'">
                        <div class="font-weight-bold mb-1">{{ __('Fichiers Base* déverrouillés') }} (<span x-text="($store.gappStudio.currentAudit.unlocked_base_files || []).length"></span>)</div>
                        <template x-if="($store.gappStudio.currentAudit.unlocked_base_files || []).length === 0">
                            <span class="text-muted">{{ __('Tous les verrous Base* sont intacts.') }}</span>
                        </template>
                        <ul class="pl-3 mb-0">
                            <template x-for="f in ($store.gappStudio.currentAudit.unlocked_base_files || [])" :key="f">
                                <li><code x-text="f"></code></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('PkgGapp::gappStudio._field_modal')
</div>
