<div class="card card-outline card-info mb-0">
    <div class="card-header bg-white py-2 px-3">
        <template x-if="currentModel">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.5rem;">
                <div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                        <span class="badge badge-info" x-text="currentModel.package_name"></span>
                        <h5 class="mb-0 font-weight-bold" x-text="currentModel.name"></h5>
                        <code class="small text-muted" x-text="currentModel.table_name"></code>
                    </div>
                    <div class="mt-1 d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                        <span class="badge" :class="currentAudit.gapp_mode === 'V3' ? 'badge-success' : 'badge-warning'"
                              x-text="'Mode ' + currentAudit.gapp_mode + (currentAudit.gapp_version ? ' · ' + currentAudit.gapp_version : '')"></span>
                        <span class="badge badge-light border" x-text="'generationMode : ' + currentModel.generation_mode"></span>
                        <span class="badge" :class="(currentAudit.affichage_count + currentAudit.traitement_count) > 0 ? 'badge-warning' : 'badge-light border'"
                              x-text="(currentAudit.affichage_count + currentAudit.traitement_count) > 0 ? ((currentAudit.affichage_count + currentAudit.traitement_count) + ' custom/') : '100 % Natif'"></span>
                    </div>
                </div>

                <!-- Actions CLI directement dans la barre d'outils -->
                <div class="d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                    <a :href="'{{ route('eDataFields.index') }}?e_model_id=' + currentModel.id" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-external-link-alt mr-1"></i>{{ __('CRUD Champs') }}
                    </a>
                    <button type="button"
                            class="btn btn-sm btn-outline-info"
                            @click="requestCli('meta:status')"
                            :disabled="!canExecuteCli || cliRunning">
                        <i class="fas fa-sync-alt mr-1"></i><code>meta:status</code>
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-outline-primary"
                            @click="requestCli('meta:export')"
                            :disabled="!canExecuteCli || cliRunning">
                        <i class="fas fa-file-export mr-1"></i><code>meta:export</code>
                    </button>
                    <button type="button"
                            class="btn btn-sm btn-info"
                            @click="requestCli('make:crud')"
                            :disabled="!canExecuteCli || cliRunning || !currentModel">
                        <i class="fas fa-bolt mr-1"></i><code>make:crud</code>
                    </button>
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
                    <i class="fas fa-sliders-h mr-1"></i>{{ __('Paramètres & generationMode') }}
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

        <div x-show="!loadingWorkspace && activeTab === 'fields'">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light small">
                        <tr>
                            <th style="width: 74px;">#</th>
                            <th>{{ __('Champ') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="text-center">
                                InTable
                                <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('displayInTable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button>
                            </th>
                            <th class="text-center">
                                Form
                                <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('displayInForm')" title="Guide"><i class="fas fa-question-circle text-info"></i></button>
                            </th>
                            <th class="text-center">
                                Sortable
                                <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('sortable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button>
                            </th>
                            <th class="text-center">
                                Filter
                                <button type="button" class="btn btn-xs btn-link p-0 ml-1" @click.stop="openGuide('filterable')" title="Guide"><i class="fas fa-question-circle text-info"></i></button>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(field, idx) in (workspace?.fields || [])" :key="field.id">
                            <tr :class="{ 'table-info': Number(selectedFieldId) === Number(field.id) }" @click="selectField(field)">
                                <td class="text-nowrap small">
                                    <button type="button" class="btn btn-xs btn-link p-0 mr-1" :disabled="idx === 0" @click.stop="moveFieldOrder(field, -1)" title="Monter">
                                        <i class="fas fa-arrow-up"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-link p-0 mr-1" :disabled="idx === (workspace?.fields || []).length - 1" @click.stop="moveFieldOrder(field, 1)" title="Descendre">
                                        <i class="fas fa-arrow-down"></i>
                                    </button>
                                    <span x-text="field.display_order ?? (idx + 1)"></span>
                                </td>
                                <td>
                                    <div class="font-weight-bold small" x-text="field.translated_label"></div>
                                    <div class="small text-muted">
                                        <code x-text="field.name"></code>
                                        <template x-if="field.custom_ui?.has_custom">
                                            <span class="badge badge-info ml-1">Custom UI</span>
                                        </template>
                                    </div>
                                </td>
                                <td><span class="badge badge-light border" x-text="field.data_type"></span></td>
                                <template x-for="key in ['displayInTable', 'displayInForm', 'sortable', 'filterable']" :key="key">
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-xs"
                                                :class="field.toggles?.[key] ? 'btn-success' : 'btn-outline-secondary'"
                                                @click.stop="toggleFieldBool(field, key)"
                                                x-text="field.toggles?.[key] ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></button>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="!loadingWorkspace && activeTab === 'model'" x-cloak>
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small">{{ __('Mode de génération (generationMode)') }}</strong>
                    <button type="button" class="btn btn-xs btn-outline-info" @click="openGuide('generationMode')">
                        <i class="fas fa-book mr-1"></i>{{ __('Ouvrir guide') }}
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

            <strong class="small d-block mb-2">{{ __('Métadonnées de portée Model') }}</strong>
            <table class="table table-sm table-bordered mb-0">
                <thead class="thead-light small">
                    <tr><th>{{ __('Définition') }}</th><th>{{ __('Valeur') }}</th><th class="text-right">{{ __('Aide') }}</th></tr>
                </thead>
                <tbody>
                    <template x-if="(workspace?.model_metadata || []).length === 0">
                        <tr><td colspan="3" class="text-center text-muted small py-3">{{ __('Aucune métadonnée de modèle configurée.') }}</td></tr>
                    </template>
                    <template x-for="mm in (workspace?.model_metadata || [])" :key="mm.id">
                        <tr>
                            <td><code x-text="mm.definition_reference"></code></td>
                            <td class="small" x-text="mm.value ?? '—'"></td>
                            <td class="text-right">
                                <button type="button" class="btn btn-xs btn-outline-info" @click="openGuide(mm.definition_reference)">Guide</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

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
                            <td><span class="badge badge-info" x-text="rel.type"></span></td>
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

    <!-- Console CLI escamotable (masquée au repos) -->
    <div class="card-footer bg-light p-2" x-show="consoleOpen" x-cloak>
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small font-weight-bold">
                <i class="fas fa-terminal mr-1"></i>{{ __('Console CLI Gapp') }}
                <span class="text-muted font-weight-normal" x-show="cliRunning">({{ __('Exécution en cours...') }})</span>
            </span>
            <div>
                <button type="button" class="btn btn-xs btn-outline-secondary mr-1" @click="cliLogs = ''">
                    {{ __('Vider') }}
                </button>
                <button type="button" class="btn btn-xs btn-outline-secondary" @click="consoleOpen = false">
                    <i class="fas fa-times"></i> {{ __('Masquer') }}
                </button>
            </div>
        </div>
        <div class="gapp-studio-console" x-ref="cliConsole" x-text="cliLogs"></div>
    </div>
</div>
