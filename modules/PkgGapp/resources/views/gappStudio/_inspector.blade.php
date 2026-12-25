<div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
    <div class="btn-group btn-group-sm" role="group">
        <button type="button"
                class="btn"
                :class="drawerMode === 'field' ? 'btn-primary text-white font-weight-bold' : 'btn-outline-secondary'"
                @click="drawerMode = 'field'"
                :disabled="!currentField">
            <i class="fas fa-sliders-h mr-1"></i>
            <span x-text="currentField ? ('Champ : ' + currentField.name) : '{{ __('Champ') }}'"></span>
        </button>
        <button type="button"
                class="btn"
                :class="drawerMode === 'guide' ? 'btn-info text-white font-weight-bold' : 'btn-outline-secondary'"
                @click="drawerMode = 'guide'">
            <i class="fas fa-book mr-1"></i>{{ __('Guide MetaData') }}
        </button>
    </div>

    <button type="button" class="btn btn-xs btn-light border" @click="closeDrawer()" title="{{ __('Fermer') }}">
        <i class="fas fa-times"></i>
    </button>
</div>

<div class="p-3 gapp-guide-drawer-body">
    <!-- MODE 1 : CONFIGURER LE CHAMP COMPLET (SQL + ~60 MÉTADONNÉES) -->
    <div x-show="drawerMode === 'field' && currentField">
        <div class="card card-light border mb-3">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <strong class="small"><i class="fas fa-database text-primary mr-1"></i>{{ __('Attributs SQL & Eloquent') }}</strong>
                <button type="button" class="btn btn-xs btn-primary text-white font-weight-bold" @click="saveFieldProps()" :disabled="savingKey === ('field-sql:' + currentField?.id)">
                    <i class="fas fa-save mr-1"></i>{{ __('Enregistrer SQL') }}
                </button>
            </div>
            <div class="card-body p-2 small">
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="font-weight-bold mb-1">{{ __('Nom technique') }}</label>
                        <input type="text" class="form-control form-control-sm" x-model="fieldForm.name">
                    </div>
                    <div class="col-6 mb-2">
                        <label class="font-weight-bold mb-1">{{ __('Type') }}</label>
                        <select class="form-control form-control-sm" x-model="fieldForm.data_type">
                            <template x-for="t in fieldTypes" :key="'ft-' + t">
                                <option :value="t" x-text="t"></option>
                            </template>
                            <option value="ManyToOne">ManyToOne</option>
                            <option value="HasMany">HasMany</option>
                        </select>
                    </div>
                    <div class="col-6 mb-2">
                        <label class="font-weight-bold mb-1">{{ __('Valeur par défaut') }}</label>
                        <input type="text" class="form-control form-control-sm" x-model="fieldForm.default_value" placeholder="null">
                    </div>
                    <div class="col-6 mb-2 d-flex flex-column justify-content-end">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="gapp-f-nullable" x-model="fieldForm.db_nullable">
                            <label class="custom-control-label" for="gapp-f-nullable">db_nullable</label>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="gapp-f-unique" x-model="fieldForm.db_unique">
                            <label class="custom-control-label" for="gapp-f-unique">db_unique</label>
                        </div>
                    </div>
                    <div class="col-12 mb-2">
                        <div class="custom-control custom-switch mb-1">
                            <input type="checkbox" class="custom-control-input" id="gapp-f-calculable" x-model="fieldForm.calculable">
                            <label class="custom-control-label font-weight-bold" for="gapp-f-calculable">{{ __('Champ calculable (SQL)') }}</label>
                        </div>
                        <textarea x-show="fieldForm.calculable"
                                  class="form-control form-control-sm font-monospace"
                                  rows="2"
                                  x-model="fieldForm.calculable_sql"
                                  placeholder="SELECT ..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="font-weight-bold mb-1">{{ __('Description') }}</label>
                        <input type="text" class="form-control form-control-sm" x-model="fieldForm.description" placeholder="{{ __('Description du champ...') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-2">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="small">{{ __('Toutes les métadonnées du champ') }}</strong>
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="gapp-show-all-field-defs" x-model="showAllFieldDefs">
                    <label class="custom-control-label small" for="gapp-show-all-field-defs">{{ __('Non câblées V3') }}</label>
                </div>
            </div>
            <div class="row no-gutters mb-2" style="gap: 0.35rem;">
                <div class="col">
                    <input type="text" class="form-control form-control-sm" x-model="fieldMetaSearch" placeholder="{{ __('Filtrer métadonnée...') }}">
                </div>
                <div class="col-auto">
                    <select class="form-control form-control-sm" x-model="fieldMetaGroup">
                        <option value="all">{{ __('Tous groupes') }}</option>
                        <template x-for="g in fieldDefGroups" :key="'fg-' + g">
                            <option :value="g" x-text="g"></option>
                        </template>
                    </select>
                </div>
            </div>
        </div>

        <div class="list-group list-group-flush border rounded">
            <template x-for="def in filteredFieldDefinitions" :key="'fdef-' + def.id">
                <div class="list-group-item p-2 small">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div>
                            <code class="font-weight-bold" x-text="def.reference"></code>
                            <span class="badge ml-1" :class="def.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                                  x-text="def.supported_v3 ? 'V3' : 'Legacy'"></span>
                            <span class="text-muted ml-1" x-text="def.groupe + ' · ' + def.type"></span>
                        </div>
                        <div class="text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-info mr-1" x-show="def.example_value" @click="applyGuideExample(def)" title="{{ __('Exemple') }}">
                                <i class="fas fa-magic"></i>
                            </button>
                            <template x-if="findActiveMetadatum('field', def.reference)">
                                <button type="button" class="btn btn-xs btn-outline-danger mr-1" @click="deleteMetadatum(findActiveMetadatum('field', def.reference).id, def.reference)" title="{{ __('Effacer') }}">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </template>
                            <button type="button" class="btn btn-xs btn-outline-secondary" @click="openGuide(def.reference)" title="{{ __('Guide') }}">
                                <i class="fas fa-question"></i>
                            </button>
                        </div>
                    </div>

                    <template x-if="def.type === 'Boolean'">
                        <div class="custom-control custom-switch">
                            <input type="checkbox"
                                   class="custom-control-input"
                                   :id="'fmeta-' + def.id"
                                   :checked="Boolean(draftMetaValues[draftKey('field', def.reference)])"
                                   @change="saveDefinitionValue(def, $event.target.checked)">
                            <label class="custom-control-label" :for="'fmeta-' + def.id"
                                   x-text="Boolean(draftMetaValues[draftKey('field', def.reference)]) ? '{{ __('Activé') }}' : '{{ __('Désactivé') }}'"></label>
                        </div>
                    </template>

                    <template x-if="def.type === 'Json' || def.type === 'Text' || def.type === 'Object'">
                        <div class="mt-1">
                            <textarea class="form-control form-control-sm font-monospace mb-1"
                                      rows="2"
                                      x-model="draftMetaValues[draftKey('field', def.reference)]"
                                      :placeholder="def.example_value || def.default_value || ''"></textarea>
                            <button type="button" class="btn btn-xs btn-primary text-white" @click="saveDefinitionValue(def)" :disabled="savingKey === draftKey('field', def.reference)">
                                <i class="fas fa-save mr-1"></i>{{ __('Enregistrer') }}
                            </button>
                        </div>
                    </template>

                    <template x-if="def.type !== 'Boolean' && def.type !== 'Json' && def.type !== 'Text' && def.type !== 'Object'">
                        <div class="input-group input-group-sm mt-1">
                            <input :type="(def.type === 'Integer' || def.type === 'Float') ? 'number' : 'text'"
                                   class="form-control"
                                   x-model="draftMetaValues[draftKey('field', def.reference)]"
                                   :placeholder="def.example_value || def.default_value || ''">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-primary text-white" @click="saveDefinitionValue(def)" :disabled="savingKey === draftKey('field', def.reference)">
                                    {{ __('OK') }}
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- MODE 2 : GUIDE METADATA -->
    <div x-show="drawerMode === 'guide'">
        <div class="mb-2" x-show="currentField">
            <button type="button" class="btn btn-xs btn-outline-primary" @click="drawerMode = 'field'">
                <i class="fas fa-arrow-left mr-1"></i><span x-text="'Retour à ' + (currentField?.name || '')"></span>
            </button>
        </div>
        <template x-if="currentGuide">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <code class="font-weight-bold" style="font-size: 0.95rem;" x-text="currentGuide.name"></code>
                    <span class="badge" :class="currentGuide.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                          x-text="currentGuide.supported_v3 ? 'Natif V3' : 'Non câblé V3'"></span>
                </div>
                <div class="small text-muted mb-2" x-text="(currentGuide.scope || '') + ' · ' + (currentGuide.groupe || '') + ' · ' + (currentGuide.type || '')"></div>
                <p class="small mb-2" x-text="currentGuide.description || '—'"></p>
                <div class="alert alert-light border small py-2 px-2 mb-3">
                    <strong>{{ __('Aide saisie :') }}</strong>
                    <span x-text="currentGuide.aide_saisie || '—'"></span>
                </div>
                <div class="mb-2" x-show="currentGuide.example_value">
                    <div class="small font-weight-bold mb-1">{{ __('Exemple recommandé :') }}</div>
                    <pre class="bg-light border p-2 rounded small mb-2" x-text="currentGuide.example_value"></pre>
                    <button type="button" class="btn btn-sm btn-outline-info btn-block" @click="applyGuideExample()">
                        <i class="fas fa-magic mr-1"></i>{{ __("Appliquer l'exemple") }}
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
