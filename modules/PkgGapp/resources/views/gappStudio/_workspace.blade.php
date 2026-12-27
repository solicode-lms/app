<div class="aui-card overflow-hidden" x-data="gappStudioWorkspace">
    {{-- En-tête Modèle actif --}}
    <div class="aui-card-header flex-wrap">
        <template x-if="$store.gappStudio.currentModel">
            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="aui-badge aui-badge-brand" x-text="$store.gappStudio.currentModel.package_name"></span>
                        <h2 class="flex items-center gap-1.5 text-base font-semibold" style="color: var(--aui-text);">
                            <i class="fas text-xs" style="color: var(--aui-text-muted);" :class="$store.gappStudio.currentModel.icone || 'fa-table'"></i>
                            <span x-text="$store.gappStudio.currentModel.name"></span>
                        </h2>
                        <code class="rounded px-1.5 py-0.5 text-xs" style="background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);" x-text="$store.gappStudio.currentModel.table_name"></code>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="aui-badge" :class="$store.gappStudio.currentAudit.gapp_mode === 'V3' ? 'aui-badge-success' : 'aui-badge-warning'"
                              x-text="'Mode ' + $store.gappStudio.currentAudit.gapp_mode + ($store.gappStudio.currentAudit.gapp_version ? ' · ' + $store.gappStudio.currentAudit.gapp_version : '')"></span>
                        <span class="aui-badge aui-badge-neutral" x-text="'generation : ' + $store.gappStudio.currentModel.generation_mode"></span>

                        <template x-if="auditCategoryCount('affichage') === 0 && auditCategoryCount('traitement') === 0 && auditCategoryCount('unlocked') === 0">
                            <span class="aui-badge aui-badge-success">
                                <i class="fas fa-check-circle mr-1"></i>
                                <span>{{ __('100 % Natif · CRUD Gapp exécuté') }}</span>
                            </span>
                        </template>

                        <template x-if="auditCategoryCount('affichage') > 0">
                            <button type="button"
                                    class="aui-badge cursor-pointer"
                                    :class="($store.gappStudio.currentAudit.execution_stats?.view_replaces_parent || 0) > 0
                                        ? 'aui-badge-warning'
                                        : ($store.gappStudio.currentAudit.affichage_all_validated ? 'aui-badge-success' : 'aui-badge-brand')"
                                    @click="openAuditWithFilter('affichage')"
                                    :title="($store.gappStudio.currentAudit.execution_stats?.view_keeps_parent || 0) + ' garde parent · ' + ($store.gappStudio.currentAudit.execution_stats?.view_replaces_parent || 0) + ' remplace parent · ' + ($store.gappStudio.currentAudit.execution_stats?.view_orphan || 0) + ' non exécuté(s)'">
                                <i class="fas fa-palette mr-1"></i>
                                <span x-text="auditCategoryCount('affichage') + ' Custom View'"></span>
                            </button>
                        </template>

                        <template x-if="auditCategoryCount('traitement') > 0">
                            <button type="button"
                                    class="aui-badge cursor-pointer"
                                    :class="$store.gappStudio.currentAudit.traitement_all_validated ? 'aui-badge-success' : 'aui-badge-info'"
                                    @click="openAuditWithFilter('traitement')"
                                    :title="($store.gappStudio.currentAudit.execution_stats?.code_keeps_parent || 0) + ' override + Base* · ' + ($store.gappStudio.currentAudit.execution_stats?.code_replaces_methods || 0) + ' remplace méthode(s) Base*'">
                                <i class="fas fa-cogs mr-1"></i>
                                <span x-text="auditCategoryCount('traitement') + ' Custom Code'"></span>
                            </button>
                        </template>

                        <template x-if="auditCategoryCount('unlocked') > 0">
                            <button type="button"
                                    class="aui-badge aui-badge-danger cursor-pointer"
                                    @click="openAuditWithFilter('unlocked')"
                                    title="{{ __('Fichiers natifs/Base* dont le verrou Gapp a été retiré') }}">
                                <i class="fas fa-unlock-alt mr-1"></i>
                                <span x-text="auditCategoryCount('unlocked') + ' Lock ouvert'"></span>
                            </button>
                        </template>

                        <template x-if="auditCategoryCount('affichage') > 0 || auditCategoryCount('traitement') > 0 || auditCategoryCount('unlocked') > 0">
                            <button type="button"
                                    class="aui-badge cursor-pointer"
                                    :class="(() => {
                                        const st = $store.gappStudio.currentAudit.crud_execution_summary?.status;
                                        if (st === 'unlocked_warning') return 'aui-badge-danger';
                                        if (st === 'shadowed_by_custom' || st === 'partial_gapp') return 'aui-badge-warning';
                                        return 'aui-badge-success';
                                    })()"
                                    @click="openAuditWithFilter('blocked')">
                                <i class="fas mr-1"
                                   :class="($store.gappStudio.currentAudit.crud_execution_summary?.gapp_parent_executed ?? true) ? 'fa-play-circle' : 'fa-ban'"></i>
                                <span x-text="$store.gappStudio.currentAudit.crud_execution_summary?.label || 'Parent Gapp exécuté'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button"
                            class="aui-btn aui-btn-primary aui-btn-sm gapp-hdr-ctrl"
                            @click="$store.gappStudio.openModelMetaModal('identity')">
                        <i class="fas fa-sliders-h"></i>
                        <span x-text="'Directives Entité (' + ($store.gappStudio.workspace?.model_metadata || []).length + ')'"></span>
                    </button>
                    <a :href="'{{ route('eDataFields.index') }}?e_model_id=' + $store.gappStudio.currentModel.id" class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl">
                        <i class="fas fa-external-link-alt"></i>
                        <span>{{ __('CRUD Champs') }}</span>
                    </a>
                    <a :href="'{{ route('eMetadata.index') }}?e_model_id=' + $store.gappStudio.currentModel.id" class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl">
                        <i class="fas fa-list-ul"></i>
                        <span>{{ __('CRUD Métadonnées') }}</span>
                    </a>
                </div>
            </div>
        </template>
    </div>

    {{-- Onglets Workspace --}}
    <div class="aui-tabs px-4 pt-1" style="background-color: var(--aui-surface-subtle);">
        <button type="button" class="aui-tab" :class="{ 'is-active': activeTab === 'fields' }" @click="activeTab = 'fields'">
            <i class="fas fa-th mr-1.5"></i>
            <span>{{ __('Champs & Toggles') }}</span>
            <span class="aui-badge aui-badge-neutral aui-tabular ml-1.5 text-[10px]" x-text="($store.gappStudio.workspace?.fields || []).length"></span>
        </button>
        <button type="button" class="aui-tab" :class="{ 'is-active': activeTab === 'model' }" @click="activeTab = 'model'">
            <i class="fas fa-sliders-h mr-1.5"></i>
            <span>{{ __('Entité & Directives appliquées') }}</span>
            <span class="aui-badge aui-badge-neutral aui-tabular ml-1.5 text-[10px]" x-text="($store.gappStudio.workspace?.model_metadata || []).length"></span>
        </button>
        <button type="button" class="aui-tab" :class="{ 'is-active': activeTab === 'relations' }" @click="activeTab = 'relations'">
            <i class="fas fa-directions mr-1.5"></i>
            <span>{{ __('Relations') }}</span>
            <span class="aui-badge aui-badge-neutral aui-tabular ml-1.5 text-[10px]" x-text="($store.gappStudio.workspace?.relationships || []).length"></span>
        </button>
        <button type="button" class="aui-tab" :class="{ 'is-active': activeTab === 'audit' }" @click="activeTab = 'audit'">
            <i class="fas fa-shield-alt mr-1.5"></i>
            <span>{{ __('Audit Custom & Verrous') }}</span>
            <span class="aui-badge aui-badge-neutral aui-tabular ml-1.5 text-[10px]" x-show="totalAuditFiles > 0" x-text="totalAuditFiles"></span>
        </button>
    </div>

    <div class="aui-card-body relative space-y-4">
        <template x-if="$store.gappStudio.loadingWorkspace">
            <div class="flex items-center justify-center gap-2 py-8 text-xs" style="color: var(--aui-text-muted);">
                <span class="aui-spinner"></span>
                <span>{{ __('Chargement du modèle...') }}</span>
            </div>
        </template>

        {{-- ONGLET 1 : CHAMPS & TOGGLES + DRAG & DROP --}}
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'fields'" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="relative w-full max-w-xs">
                    <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs" style="color: var(--aui-text-muted);">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" class="aui-input aui-input-sm pl-8" x-model="fieldSearch" placeholder="{{ __('Filtrer les champs...') }}">
                </div>
                <div class="flex items-center gap-2">
                    <span class="hidden text-xs md:inline" style="color: var(--aui-text-muted);">
                        <i class="fas fa-grip-vertical mr-1"></i>{{ __('Glisser-déposer les lignes pour modifier display_order') }}
                    </span>
                    <button type="button" class="aui-btn aui-btn-success aui-btn-sm gapp-hdr-ctrl" @click="openNewFieldModal()" :disabled="!$store.gappStudio.currentModel">
                        <i class="fas fa-plus"></i>
                        <span>{{ __('Nouveau Champ') }}</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border" style="border-color: var(--aui-border);">
                <table class="aui-table w-full">
                    <thead>
                        <tr>
                            <th class="w-14">#</th>
                            <th>{{ __('Champ') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="text-center">InTable <button type="button" class="ml-1 opacity-75 hover:opacity-100" style="color: var(--aui-brand);" @click.stop="$store.gappStudio.openGuide('table_visible')" title="Guide"><i class="fas fa-question-circle"></i></button></th>
                            <th class="text-center">Form <button type="button" class="ml-1 opacity-75 hover:opacity-100" style="color: var(--aui-brand);" @click.stop="$store.gappStudio.openGuide('hidden_on')" title="Guide"><i class="fas fa-question-circle"></i></button></th>
                            <th class="text-center">Sortable <button type="button" class="ml-1 opacity-75 hover:opacity-100" style="color: var(--aui-brand);" @click.stop="$store.gappStudio.openGuide('sortable')" title="Guide"><i class="fas fa-question-circle"></i></button></th>
                            <th class="text-center">Filter <button type="button" class="ml-1 opacity-75 hover:opacity-100" style="color: var(--aui-brand);" @click.stop="$store.gappStudio.openGuide('filterable')" title="Guide"><i class="fas fa-question-circle"></i></button></th>
                            <th class="text-center">Required <button type="button" class="ml-1 opacity-75 hover:opacity-100" style="color: var(--aui-brand);" @click.stop="$store.gappStudio.openGuide('required')" title="Guide"><i class="fas fa-question-circle"></i></button></th>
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
                                :style="Number($store.gappStudio.selectedFieldId) === Number(field.id) ? { backgroundColor: 'var(--aui-brand-soft)' } : {}"
                                :class="{
                                    'is-dragging': Number(dragFieldId) === Number(field.id),
                                    'is-drag-over': Number(dragOverFieldId) === Number(field.id)
                                }"
                                @click="$store.gappStudio.selectField(field)">
                                <td class="cursor-grab whitespace-nowrap text-xs aui-tabular" title="{{ __('Glisser pour réordonner') }}">
                                    <i class="fas fa-grip-vertical mr-1" style="color: var(--aui-text-muted);"></i>
                                    <span class="font-semibold" x-text="field.display_order ?? (idx + 1)"></span>
                                </td>
                                <td>
                                    <div class="text-xs font-semibold" style="color: var(--aui-text);" x-text="field.translated_label"></div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1 text-[11px]" style="color: var(--aui-text-muted);">
                                        <code x-text="field.name"></code>
                                        <template x-if="field.db_unique"><span class="aui-badge aui-badge-neutral text-[10px]">Unique</span></template>
                                        <template x-if="field.calculable"><span class="aui-badge aui-badge-neutral text-[10px]">Calculé</span></template>
                                        <template x-if="field.custom_ui?.has_custom">
                                            <button type="button"
                                                    class="aui-badge aui-badge-info cursor-pointer text-[10px]"
                                                    @click.stop="openAuditFileFromField(field)"
                                                    title="{{ __('Inspecter le code custom dans Audit Custom & Verrous') }}">Custom UI</button>
                                        </template>
                                    </div>
                                </td>
                                <td><span class="aui-badge aui-badge-neutral" x-text="field.data_type"></span></td>
                                <template x-for="key in ['table_visible', 'in_form', 'sortable', 'filterable', 'required']" :key="key">
                                    <td class="text-center">
                                        <button type="button"
                                                class="aui-btn aui-btn-xs"
                                                :class="field.toggles?.[key] ? 'aui-btn-success' : 'aui-btn-secondary'"
                                                @click.stop="$store.gappStudio.toggleFieldBool(field, key)"
                                                x-text="field.toggles?.[key] ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></button>
                                    </td>
                                </template>
                                <td class="whitespace-nowrap text-right">
                                    <button type="button"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            @click.stop="$store.gappStudio.openFieldMetaModal(field)">
                                        <i class="fas fa-sliders-h"></i>
                                        <span x-text="'Directives (' + (field.metadata || []).length + ')'"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ONGLET 2 : ENTITÉ & SYNTHÈSE MODÈLE --}}
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'model'" x-cloak class="space-y-4">
            <div class="rounded-xl border" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="flex items-center justify-between gap-2 border-b px-3.5 py-2.5" style="border-color: var(--aui-border);">
                    <strong class="flex items-center gap-1.5 text-xs font-semibold" style="color: var(--aui-text);">
                        <i class="fas fa-cube" style="color: var(--aui-brand);"></i>
                        <span>{{ __('Identité & Comportement du Modèle') }}</span>
                    </strong>
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-xs"
                            @click="$store.gappStudio.saveEntityProps()"
                            :disabled="$store.gappStudio.savingKey === 'entity:props'">
                        <i class="fas fa-save"></i>
                        <span>{{ __("Enregistrer l'entité") }}</span>
                    </button>
                </div>

                <div class="space-y-3 p-3.5">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-xs font-semibold" style="color: var(--aui-text);">generation</span>
                            <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="$store.gappStudio.openGuide('generation')">
                                <i class="fas fa-book"></i>
                                <span>{{ __('Guide') }}</span>
                            </button>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-4">
                            <template x-for="mode in $store.gappStudio.allowedGenerationModes" :key="mode">
                                <div class="gapp-genmode-card"
                                     :class="{ 'is-active': $store.gappStudio.currentModel?.generation_mode === mode }"
                                     @click="$store.gappStudio.setGenerationMode(mode)">
                                    <div class="flex items-center justify-between gap-2">
                                        <code class="text-xs font-semibold" style="color: var(--aui-text);" x-text="mode"></code>
                                        <i class="fas fa-check-circle text-xs" style="color: var(--aui-brand);" x-show="$store.gappStudio.currentModel?.generation_mode === mode"></i>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
                        <div class="md:col-span-4">
                            <label class="aui-label">iconModel (FontAwesome)</label>
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border text-xs"
                                      style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-brand);">
                                    <i class="fas" :class="$store.gappStudio.entityForm.icon_model || $store.gappStudio.currentModel?.icone || 'fa-table'"></i>
                                </span>
                                <input type="text" class="aui-input aui-input-sm flex-1" x-model="$store.gappStudio.entityForm.icon_model" placeholder="ex: fa-cubes">
                            </div>
                        </div>
                        <div class="pb-1 md:col-span-3">
                            <label for="gapp-entity-pivot" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium" style="color: var(--aui-text);">
                                <input type="checkbox" class="aui-switch" id="gapp-entity-pivot" x-model="$store.gappStudio.entityForm.is_pivot_table">
                                <span>{{ __('Table pivot') }}</span>
                            </label>
                        </div>
                        <div class="md:col-span-5">
                            <label class="aui-label">{{ __('Description métier') }}</label>
                            <input type="text" class="aui-input aui-input-sm" x-model="$store.gappStudio.entityForm.description" placeholder="{{ __('Description du modèle...') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <strong class="text-xs font-semibold" style="color: var(--aui-text);">
                    {{ __('Directives appliquées sur l’Entité') }} (<span x-text="($store.gappStudio.workspace?.model_metadata || []).length"></span>)
                </strong>
                <button type="button" class="aui-btn aui-btn-soft aui-btn-sm" @click="$store.gappStudio.openModelMetaModal('form')">
                    <i class="fas fa-layer-group"></i>
                    <span>{{ __('Ouvrir le Catalogue de directives') }}</span>
                </button>
            </div>

            <div class="overflow-x-auto rounded-lg border" style="border-color: var(--aui-border);">
                <table class="aui-table w-full">
                    <thead>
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
                                <td colspan="4" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Aucune métadonnée spécifique active — utilisez le bouton ci-dessus pour configurer les onglets Form / Tableau / Show.') }}
                                </td>
                            </tr>
                        </template>
                        <template x-for="mm in ($store.gappStudio.workspace?.model_metadata || [])" :key="mm.id">
                            <tr>
                                <td>
                                    <div class="text-xs font-semibold" style="color: var(--aui-text);" x-text="mm.title_fr || mm.definition_reference"></div>
                                    <div class="mt-0.5 flex items-center gap-1.5">
                                        <code class="text-[11px]" style="color: var(--aui-text-muted);" x-text="mm.definition_reference"></code>
                                        <span class="aui-badge text-[10px]" :class="mm.is_implemented ? 'aui-badge-success' : 'aui-badge-warning'"
                                              x-text="mm.is_implemented ? '{{ addslashes(__('Implémenté')) }}' : '{{ addslashes(__("N'est pas implémenté")) }}'"></span>
                                    </div>
                                </td>
                                <td class="text-xs" style="color: var(--aui-text-muted);" x-text="mm.groupe"></td>
                                <td class="text-xs">
                                    <code class="inline-block max-w-md truncate align-bottom"
                                          style="color: var(--aui-text);"
                                          :title="typeof mm.value === 'object' ? JSON.stringify(mm.value) : (mm.value ?? '')"
                                          x-text="mm.value_preview ?? (typeof mm.value === 'object' ? JSON.stringify(mm.value) : (mm.value ?? '—'))"></code>
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" class="aui-btn aui-btn-soft aui-btn-xs"
                                                @click="$store.gappStudio.openModelMetaModal(null, mm.definition_reference)">
                                            <i class="fas fa-edit"></i>
                                            <span>{{ __('Modifier') }}</span>
                                        </button>
                                        <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                @click="$store.gappStudio.deleteMetadatum(mm.id, mm.definition_reference)" title="{{ __('Effacer') }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="$store.gappStudio.openGuide(mm.definition_reference)" title="Guide">
                                            <i class="fas fa-question"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ONGLET 3 : RELATIONS --}}
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'relations'" x-cloak>
            <div class="overflow-x-auto rounded-lg border" style="border-color: var(--aui-border);">
                <table class="aui-table w-full">
                    <thead>
                        <tr>
                            <th>{{ __('Relation') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Sens') }}</th>
                            <th>{{ __('Entité liée') }}</th>
                            <th>{{ __('Sous-grille') }}</th>
                            <th class="text-right">{{ __('Directives') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="($store.gappStudio.workspace?.relationships || []).length === 0">
                            <tr><td colspan="6" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune relation détectée.') }}</td></tr>
                        </template>
                        <template x-for="rel in ($store.gappStudio.workspace?.relationships || [])" :key="rel.key + '-' + rel.direction">
                            <tr>
                                <td class="text-xs font-semibold" style="color: var(--aui-text);" x-text="rel.key || rel.name"></td>
                                <td><span class="aui-badge aui-badge-info" x-text="rel.type"></span></td>
                                <td class="text-xs" style="color: var(--aui-text-muted);" x-text="rel.direction"></td>
                                <td><code class="text-xs" style="color: var(--aui-text);" x-text="rel.related_model"></code></td>
                                <td>
                                    <span class="aui-badge" :class="rel.edit_has_many ? 'aui-badge-success' : 'aui-badge-neutral'"
                                          x-text="rel.edit_has_many ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    <button type="button"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            x-show="rel.id > 0"
                                            @click="$store.gappStudio.openRelationMetaModal(rel)">
                                        <i class="fas fa-sliders-h"></i>
                                        <span x-text="'Directives (' + (rel.directives || []).length + ')'"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ONGLET 4 : AUDIT CUSTOM & VERROUS (Explorateur + Visionneuse) --}}
        <div x-show="!$store.gappStudio.loadingWorkspace && activeTab === 'audit'" x-cloak>
            @include('PkgGapp::gappStudio._audit_tab')
        </div>
    </div>

    @include('PkgGapp::gappStudio._field_modal')
</div>
