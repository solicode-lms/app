{{-- ZONE 2 : WORKBENCH CENTRAL MULTI-ONGLETS + VUE TABLE/WIDGET ACTIVES + FORMULAIRE AJOUT --}}
<section class="relative flex min-h-0 flex-1 flex-col overflow-hidden"
         style="background-color: var(--aui-bg);">

    {{-- Barre d'onglets d'entités ouvertes --}}
    <div class="flex h-[35px] shrink-0 items-stretch overflow-x-auto border-b select-none"
         style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
        <template x-for="tab in openTabs" :key="tab.key">
            <div class="flex cursor-pointer items-center gap-2 border-r border-t-2 px-3 text-xs whitespace-nowrap"
                 :style="activeTabKey === tab.key
                    ? { backgroundColor: 'var(--aui-bg)', borderRightColor: 'var(--aui-border)', borderTopColor: 'var(--aui-brand)', color: 'var(--aui-text)', fontWeight: 600 }
                    : { backgroundColor: 'var(--aui-surface-subtle)', borderRightColor: 'var(--aui-border)', borderTopColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                 @click="tab.kind === 'entity' ? openEntity(tab.id, tab.label) : (activeTabKey = tab.key)">
                <span x-show="tab.kind === 'entity' && isEntityDirty(tab.id)" class="h-2 w-2 rounded-full" style="background-color: var(--aui-status-amber-text);"></span>
                <span x-text="tab.label"></span>
                <button type="button" class="rounded px-1 opacity-60 hover:bg-black/15 hover:opacity-100" @click.stop="closeTab(tab.key)">×</button>
            </div>
        </template>
    </div>

    {{-- Breadcrumb + Badges état entité --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-1.5" style="border-color: var(--aui-border);">
        <div class="flex flex-wrap items-center gap-1.5">
            <template x-if="currentEntity">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span style="color: var(--aui-text-muted);" x-text="currentEntity.package_name"></span>
                    <span style="color: var(--aui-text-muted);">›</span>
                    <strong x-text="currentEntity.name"></strong>
                    <code class="text-[11px]" style="color: var(--aui-text-muted);" x-text="'(' + (currentEntity.table_name || '') + ')'"></code>
                    <span x-show="dirTargetFilter" class="aui-badge aui-badge-brand">
                        <span x-text="'Cible : ' + dirTargetFilter"></span>
                        <button type="button" class="ml-1" @click="clearTargetContext()" title="{{ __('Retirer la cible pour choisir un autre élément') }}">×</button>
                    </span>
                </div>
            </template>
            <template x-if="!currentEntity">
                <strong x-text="activeTab?.label || 'Projet Global'"></strong>
            </template>
        </div>

        <template x-if="currentSnapshot">
            <div class="flex flex-wrap items-center gap-1">
                <span class="aui-badge aui-badge-info text-[10px]" x-text="'driver: ' + currentEntity.storage_driver"></span>
                <span class="aui-badge aui-badge-success text-[10px]" x-text="'Gapp ' + (currentSnapshot.audit?.gapp_version || '—')"></span>
                <span class="aui-badge aui-badge-neutral text-[10px]" x-text="currentEntity.generation"></span>
                <button type="button" class="aui-badge cursor-pointer text-[10px]"
                        :class="(currentSnapshot.audit?.custom_view_count || 0) > 0 ? 'aui-badge-brand' : 'aui-badge-success'"
                        @click="activeSubtab = 'audit'"
                        x-text="(currentSnapshot.audit?.custom_view_count || 0) > 0 ? ('Custom View (' + currentSnapshot.audit.custom_view_count + ')') : '100 % Natif'"></button>
                <button type="button" x-show="(currentSnapshot.audit?.custom_code_count || 0) > 0"
                        class="aui-badge aui-badge-info cursor-pointer text-[10px]"
                        @click="activeSubtab = 'audit'"
                        x-text="'Custom Code (' + currentSnapshot.audit.custom_code_count + ')'"></button>
                <span class="aui-badge text-[10px]"
                      :class="currentSnapshot.audit?.parent_executed ? 'aui-badge-success' : 'aui-badge-warning'"
                      x-text="currentSnapshot.audit?.status_label || 'Parent Gapp exécuté'"></span>
            </div>
        </template>
    </div>

    {{-- Sous-onglets d'entité --}}
    <div x-show="activeTab?.kind === 'entity'" class="flex shrink-0 items-center gap-1 border-b px-3 select-none"
         style="background-color: var(--aui-surface); border-color: var(--aui-border);">
        <template x-for="st in [
            {k:'directives', l:'Directives (' + (currentSnapshot?.directives?.length || 0) + ')'},
            {k:'attributes', l:'Attributs & Toggles (' + (currentSnapshot?.attributes?.length || 0) + ')'},
            {k:'relations', l:'Relations (' + (currentSnapshot?.relations?.length || 0) + ')'},
            {k:'audit', l:'Audit Custom (' + (currentSnapshot?.audit?.files?.length || 0) + ')'}
        ]" :key="st.k">
            <button type="button"
                    class="border-b-2 px-3 py-2 text-xs font-medium transition-colors"
                    :style="activeSubtab === st.k ? { borderBottomColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 } : { borderBottomColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                    @click="switchSubtab(st.k)"
                    x-text="st.l"></button>
        </template>
    </div>

    {{-- SOUS-VUE 2.1 : DIRECTIVES ACTIVES (VUE TABLE / VUE WIDGET) + FORMULAIRE D'AJOUT DEPUIS LA PALETTE --}}
    <div x-show="activeSubtab === 'directives' || activeTab?.kind === 'project'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 border-b px-3.5 py-2" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
            <input type="text" class="aui-input aui-input-sm min-w-[180px] flex-1" x-model="dirSearch" placeholder="{{ __('Filtrer les directives actives...') }}">
            <select x-show="activeTab?.kind === 'entity'" class="aui-select aui-select-sm w-52" x-model="dirTargetFilter" @change="onCenterTargetChange()">
                <option value="">— Toutes cibles (Entité / Attributs / Relations) —</option>
                <template x-for="a in (currentSnapshot?.attributes || [])" :key="'opt-a-' + a.id">
                    <option :value="a.name" x-text="'Attribut · ' + a.name + ' (' + a.data_type + ')'"></option>
                </template>
                <template x-for="r in (currentSnapshot?.relations || [])" :key="'opt-r-' + r.id">
                    <option :value="r.key" x-text="'Relation · ' + r.key + ' (' + r.type + ')'"></option>
                </template>
            </select>
            <div x-show="activeTab?.kind === 'entity'" class="flex items-center gap-1">
                <template x-for="sc in [{k:'all',l:'Tout'},{k:'entity',l:'Entité'},{k:'attribute',l:'Attribut'},{k:'relation',l:'Relation'}]" :key="sc.k">
                    <button type="button" class="aui-btn aui-btn-xs" :class="dirScopeFilter === sc.k ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="syncScope(sc.k)" x-text="sc.l"></button>
                </template>
            </div>

            {{-- Switcher Vue Table / Vue Widget --}}
            <div class="aui-segmented" role="group" aria-label="{{ __('Mode d\'affichage des directives actives') }}">
                <button type="button"
                        class="aui-segmented-btn"
                        :class="dirViewMode === 'table' ? 'is-active' : ''"
                        @click="dirViewMode = 'table'; addingDirective = null"
                        title="{{ __('Vue Table') }}">
                    <i class="fas fa-table text-[11px]"></i>
                    <span class="hidden sm:inline">Table</span>
                </button>
                <button type="button"
                        class="aui-segmented-btn"
                        :class="dirViewMode === 'widgets' ? 'is-active' : ''"
                        @click="dirViewMode = 'widgets'; addingDirective = null"
                        title="{{ __('Vue Widget') }}">
                    <i class="fas fa-th-large text-[11px]"></i>
                    <span class="hidden sm:inline">Widget</span>
                </button>
            </div>

            <button type="button"
                    x-show="hasActiveEditContext"
                    x-cloak
                    class="aui-btn aui-btn-warning-soft aui-btn-xs"
                    @click="clearAllContext()"
                    title="{{ __('Effacer le contexte (entité / attribut / catégorie) pour choisir un autre élément') }}">
                <i class="fas fa-times text-[10px]"></i>
                <span>Effacer contexte</span>
            </button>
        </div>

        <div class="flex min-h-0 flex-1 overflow-hidden">
            {{-- Sommaire Catégories à gauche (Settings TOC — synchronisé bidirectionnellement avec la Palette) --}}
            <div class="hidden w-44 shrink-0 overflow-y-auto border-r p-2 sm:block" style="border-color: var(--aui-border);">
                <div class="px-2 pb-1 text-[10px] font-bold uppercase" style="color: var(--aui-text-muted);">Catégories actives</div>
                <template x-for="cat in categoriesMeta" :key="'toc-' + cat.key">
                    <button type="button"
                            class="flex w-full items-center justify-between gap-1.5 rounded px-2 py-1.5 text-left text-xs"
                            :style="dirCatFilter === cat.key ? { backgroundColor: 'var(--aui-brand-soft)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 } : { color: 'var(--aui-text-secondary)' }"
                            @click="syncCategory(cat.key)">
                        <span class="flex min-w-0 items-center gap-1.5 truncate">
                            <svg width="16" height="16" viewBox="0 0 48 48" class="shrink-0"><use :href="'#gapp-svg-' + cat.svg"></use></svg>
                            <span class="truncate" x-text="cat.label"></span>
                        </span>
                        <span class="text-[10px] opacity-75 aui-tabular" x-text="activeCategoryCount(cat.key)"></span>
                    </button>
                </template>
            </div>

            {{-- ZONE PRINCIPALE : FORMULAIRE D'AJOUT OU LISTE DES DIRECTIVES ACTIVES (TABLE / WIDGET) --}}
            <div class="min-h-0 flex-1 overflow-y-auto p-3.5">

                {{-- 1. FORMULAIRE D'AJOUT DEPUIS LA PALETTE --}}
                <template x-if="addingDirective">
                    <div class="aui-card mx-auto max-w-2xl overflow-hidden">
                        <div class="aui-card-header">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <svg width="32" height="32" viewBox="0 0 40 40" class="shrink-0" style="color: var(--aui-brand);">
                                    <use :href="'#gapp-svg-' + (addingDirective.def.svg_key || 'arch-text')"></use>
                                </svg>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong class="text-sm" x-text="(addingDirective.mode === 'edit' ? 'Éditer : ' : 'Ajouter : ') + (addingDirective.def.title_fr || addingDirective.def.slug)"></strong>
                                        <code class="text-[11px]" style="color: var(--aui-brand-soft-text);" x-text="addingDirective.def.scope + (addingDirective.target ? '.' + addingDirective.target : '') + '.' + addingDirective.def.slug"></code>
                                        <span class="aui-badge text-[10px]" :class="addingDirective.def.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'"
                                              x-text="addingDirective.def.is_implemented ? 'Implémenté' : 'Non impl.'"></span>
                                    </div>
                                    <p class="mt-0.5 text-xs" style="color: var(--aui-text-muted);" x-text="addingDirective.def.description || ''"></p>
                                </div>
                            </div>
                            <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm shrink-0" @click="cancelAddDirective()" title="{{ __('Retour à la liste') }}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <div class="aui-card-body space-y-4">
                            {{-- Cible (Entité / Attribut / Relation / Projet) --}}
                            <div>
                                <label class="aui-label">{{ __('Cible d\'application') }}</label>
                                <template x-if="addingDirective.def.scope === 'attribute'">
                                    <select class="aui-select aui-select-sm max-w-md" x-model="addingDirective.target" :disabled="addingDirective.mode === 'edit'">
                                        <option value="">— Choisir un attribut —</option>
                                        <template x-for="a in (currentSnapshot?.attributes || [])" :key="'add-a-' + a.id">
                                            <option :value="a.name" :selected="addingDirective.target === a.name" x-text="a.name + ' (' + a.data_type + ')'"></option>
                                        </template>
                                    </select>
                                </template>
                                <template x-if="addingDirective.def.scope === 'relation'">
                                    <select class="aui-select aui-select-sm max-w-md" x-model="addingDirective.target" :disabled="addingDirective.mode === 'edit'">
                                        <option value="">— Choisir une relation —</option>
                                        <template x-for="r in (currentSnapshot?.relations || [])" :key="'add-r-' + r.id">
                                            <option :value="r.key" :selected="addingDirective.target === r.key" x-text="r.key + ' (' + r.type + ' → ' + r.target + ')'"></option>
                                        </template>
                                    </select>
                                </template>
                                <template x-if="addingDirective.def.scope === 'entity'">
                                    <div class="rounded border px-2.5 py-1.5 text-xs" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                                        <strong x-text="currentEntity?.name || 'Entité'"></strong>
                                        <span class="ml-1" style="color: var(--aui-text-muted);">(portée Entité)</span>
                                    </div>
                                </template>
                                <template x-if="addingDirective.def.scope === 'project'">
                                    <div class="rounded border px-2.5 py-1.5 text-xs" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                                        <strong>Projet Global</strong> <span style="color: var(--aui-text-muted);">(Niveau 0)</span>
                                    </div>
                                </template>
                            </div>

                            {{-- Alerte anti-doublon si déjà présente sur la cible choisie --}}
                            <div x-show="isAddingDirectiveDuplicate()" x-cloak
                                 class="flex items-center justify-between gap-2 rounded border px-3 py-2 text-xs"
                                 style="background-color: var(--aui-status-warning-soft); border-color: var(--aui-status-warning-border); color: var(--aui-status-warning-text);">
                                <span><i class="fas fa-exclamation-triangle mr-1"></i>Cette directive est déjà active sur cette cible. Choisissez une autre cible ou éditez-la dans la liste.</span>
                                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs shrink-0" @click="focusAppliedDirective(addingDirective.def)">Voir existante</button>
                            </div>

                            {{-- Saisie de valeur adaptée au type --}}
                            <div>
                                <div class="mb-1 flex items-center justify-between">
                                    <label class="aui-label mb-0">{{ __('Valeur de la directive') }}</label>
                                    <button type="button"
                                            x-show="addingDirective.def.example_value"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            @click="addingDirective.value = String(addingDirective.def.example_value)">
                                        Utiliser l'exemple
                                    </button>
                                </div>

                                <template x-if="addingDirective.def.value_ui === 'boolean'">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" class="aui-btn aui-btn-sm"
                                                :class="addingDirective.value === 'true' || addingDirective.value === true || addingDirective.value === '1' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                @click="addingDirective.value = 'true'">Oui (true)</button>
                                        <button type="button" class="aui-btn aui-btn-sm"
                                                :class="addingDirective.value === 'false' || addingDirective.value === false || addingDirective.value === '0' ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                @click="addingDirective.value = 'false'">Non (false)</button>
                                    </div>
                                </template>

                                <template x-if="addingDirective.def.value_ui === 'chips_single'">
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="opt in (addingDirective.def.value_options || [])" :key="'add-cs-' + opt">
                                            <button type="button" class="aui-btn aui-btn-sm"
                                                    :class="String(addingDirective.value) === String(opt) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                    @click="addingDirective.value = String(opt)" x-text="opt"></button>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="addingDirective.def.value_ui === 'chips_multi'">
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="opt in (addingDirective.def.value_options || [])" :key="'add-cm-' + opt">
                                            <button type="button" class="aui-btn aui-btn-sm"
                                                    :class="isAddingMultiChipSelected(opt) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                    @click="toggleAddingMultiChip(opt)" x-text="(isAddingMultiChipSelected(opt) ? '✓ ' : '') + opt"></button>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="addingDirective.def.value_ui === 'select'">
                                    <select class="aui-select aui-select-sm max-w-md" x-model="addingDirective.value">
                                        <option value="">— Choisir —</option>
                                        <template x-for="opt in (addingDirective.def.value_options || [])" :key="'add-so-' + opt">
                                            <option :value="opt" :selected="String(addingDirective.value) === String(opt)" x-text="opt"></option>
                                        </template>
                                    </select>
                                </template>

                                <template x-if="addingDirective.def.value_ui === 'text' || addingDirective.def.value_ui === 'json'">
                                    <textarea rows="4" class="aui-textarea font-mono text-xs"
                                              x-model="addingDirective.value"
                                              :placeholder="addingDirective.def.example_value || addingDirective.def.default_value || ''"></textarea>
                                </template>
                            </div>
                        </div>

                        <div class="aui-card-footer">
                            <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="cancelAddDirective()">
                                <i class="fas fa-arrow-left"></i>
                                <span>{{ __('Annuler') }}</span>
                            </button>
                            <button type="button"
                                    class="aui-btn aui-btn-primary aui-btn-sm"
                                    :disabled="Boolean(savingKey) || isAddingDirectiveDuplicate()"
                                    @click="submitAddDirective()">
                                <i class="fas fa-save"></i>
                                <span x-text="addingDirective.mode === 'edit' ? '{{ __('Enregistrer les modifications') }}' : '{{ __('Enregistrer la directive') }}'"></span>
                            </button>
                        </div>
                    </div>
                </template>

                {{-- 2. LISTE DES DIRECTIVES ACTIVES (SEULEMENT LES ÉLÉMENTS DÉJÀ AJOUTÉS) --}}
                <template x-if="!addingDirective">
                    <div>
                        {{-- État vide --}}
                        <template x-if="visibleActiveDirectives.length === 0">
                            <div class="rounded-lg border border-dashed py-12 text-center"
                                 style="border-color: var(--aui-border-strong); background-color: var(--aui-surface);">
                                <i class="fas fa-sliders-h mb-2 block text-xl opacity-50" style="color: var(--aui-text-muted);"></i>
                                <p class="text-xs font-medium" style="color: var(--aui-text);">Aucune directive active pour ce contexte.</p>
                                <p class="mt-1 text-[11px]" style="color: var(--aui-text-muted);">Sélectionnez une directive dans la Palette à gauche pour ouvrir son formulaire d'ajout.</p>
                                <div class="mt-3 flex items-center justify-center gap-2">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-xs" @click="leftView = 'palette'; leftVisible = true">
                                        <i class="fas fa-th-large"></i><span>Ouvrir la Palette</span>
                                    </button>
                                    <button type="button" x-show="hasActiveEditContext" class="aui-btn aui-btn-secondary aui-btn-xs" @click="clearAllContext()">
                                        Effacer les filtres
                                    </button>
                                </div>
                            </div>
                        </template>

                        {{-- VUE TABLE --}}
                        <template x-if="visibleActiveDirectives.length > 0 && dirViewMode === 'table'">
                            <div class="aui-table-wrap">
                                <table class="aui-table text-xs">
                                    <thead>
                                        <tr>
                                            <th class="w-[36%]">Directive</th>
                                            <th class="w-[48%]">Valeur (édition directe)</th>
                                            <th class="w-[16%] text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="entry in visibleActiveDirectives" :key="'tbl-' + entry.id">
                                            <tr :style="focusedDirectiveSlug === entry.def.slug ? { backgroundColor: 'var(--aui-brand-soft)' } : {}"
                                                @click="focusedDirectiveSlug = entry.def.slug">
                                                <td class="align-top whitespace-normal">
                                                    <div class="flex items-start gap-2">
                                                        <svg width="22" height="22" viewBox="0 0 40 40" class="mt-0.5 shrink-0" style="color: var(--aui-brand);">
                                                            <use :href="'#gapp-svg-' + (entry.def.svg_key || 'arch-text')"></use>
                                                        </svg>
                                                        <div class="min-w-0">
                                                            <strong class="block truncate text-xs" x-text="entry.def.title_fr || entry.def.slug"></strong>
                                                            <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                                                <code class="text-[10.5px]" style="color: var(--aui-brand-soft-text);"
                                                                      x-text="entry.scope + (entry.target ? '.' + entry.target : '') + '.' + entry.def.slug"></code>
                                                                <span class="aui-badge px-1.5 py-0 text-[9px]" :class="entry.def.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'"
                                                                      x-text="entry.def.is_implemented ? 'Impl.' : 'Non impl.'"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="align-top whitespace-normal">
                                                    <template x-if="entry.def.value_ui === 'boolean'">
                                                        <div class="inline-flex items-center gap-1">
                                                            <button type="button" class="aui-btn aui-btn-xs" :class="getDraftValue(entry.def, entry.target) === 'true' || getDraftValue(entry.def, entry.target) === '1' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click.stop="saveDirective(entry.def, true, entry.target)">Oui</button>
                                                            <button type="button" class="aui-btn aui-btn-xs" :class="getDraftValue(entry.def, entry.target) === 'false' || getDraftValue(entry.def, entry.target) === '0' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click.stop="saveDirective(entry.def, false, entry.target)">Non</button>
                                                        </div>
                                                    </template>
                                                    <template x-if="entry.def.value_ui === 'chips_single'">
                                                        <div class="flex flex-wrap gap-1">
                                                            <template x-for="opt in (entry.def.value_options || [])" :key="'tcs-' + entry.id + '-' + opt">
                                                                <button type="button" class="aui-btn aui-btn-xs"
                                                                        :class="String(getDraftValue(entry.def, entry.target)) === String(opt) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                        @click.stop="saveDirective(entry.def, opt, entry.target)" x-text="opt"></button>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <template x-if="entry.def.value_ui === 'chips_multi'">
                                                        <div class="flex flex-wrap gap-1">
                                                            <template x-for="opt in (entry.def.value_options || [])" :key="'tcm-' + entry.id + '-' + opt">
                                                                <button type="button" class="aui-btn aui-btn-xs"
                                                                        :class="isMultiChipSelected(entry.def, opt, entry.target) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                        @click.stop="toggleMultiChip(entry.def, opt, entry.target)" x-text="(isMultiChipSelected(entry.def, opt, entry.target) ? '✓ ' : '') + opt"></button>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <template x-if="entry.def.value_ui === 'select'">
                                                        <select class="aui-select aui-select-sm max-w-xs" :value="getDraftValue(entry.def, entry.target)" @change="saveDirective(entry.def, $event.target.value, entry.target)">
                                                            <option value="">— Choisir —</option>
                                                            <template x-for="opt in (entry.def.value_options || [])" :key="'tso-' + entry.id + '-' + opt">
                                                                <option :value="opt" :selected="String(getDraftValue(entry.def, entry.target)) === String(opt)" x-text="opt"></option>
                                                            </template>
                                                        </select>
                                                    </template>
                                                    <template x-if="entry.def.value_ui === 'text' || entry.def.value_ui === 'json'">
                                                        <div class="flex items-center gap-1.5">
                                                            <input type="text" class="aui-input aui-input-sm flex-1 font-mono text-xs"
                                                                   :value="getDraftValue(entry.def, entry.target)"
                                                                   @input="setDraftValue(entry.def, $event.target.value, entry.target)"
                                                                   @keydown.enter.prevent="saveDirective(entry.def, undefined, entry.target)">
                                                            <button type="button" class="aui-btn aui-btn-primary aui-btn-xs shrink-0" @click.stop="saveDirective(entry.def, undefined, entry.target)">Sauver</button>
                                                        </div>
                                                    </template>
                                                </td>
                                                <td class="crud-actions-cell text-right align-top">
                                                    <div class="inline-flex items-center justify-end gap-1">
                                                        <button type="button" class="aui-btn aui-btn-soft aui-btn-icon-sm" @click.stop="openEditDirectiveForm(entry)" title="{{ __('Core::msg.edit') }}"><i class="fas fa-pen"></i></button>
                                                        <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click.stop="inspectGuide(entry.def.slug)" title="Guide"><i class="far fa-question-circle"></i></button>
                                                        <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-icon-sm" @click.stop="deleteDirective(entry.def, entry.target)" title="Retirer cette directive"><i class="fas fa-trash-alt"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>

                        {{-- VUE WIDGET --}}
                        <template x-if="visibleActiveDirectives.length > 0 && dirViewMode === 'widgets'">
                            <div class="grid grid-cols-1 gap-2.5 xl:grid-cols-2">
                                <template x-for="entry in visibleActiveDirectives" :key="'wdg-' + entry.id">
                                    <div class="rounded-md border border-l-[3px] p-3 transition-colors"
                                         :style="{
                                             backgroundColor: 'var(--aui-surface)',
                                             borderColor: focusedDirectiveSlug === entry.def.slug ? 'var(--aui-brand)' : 'var(--aui-border)',
                                             borderLeftColor: 'var(--aui-status-success-text)'
                                         }"
                                         @click="focusedDirectiveSlug = entry.def.slug">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex min-w-0 items-start gap-2.5">
                                                <svg width="32" height="32" viewBox="0 0 40 40" class="shrink-0" style="color: var(--aui-brand);">
                                                    <use :href="'#gapp-svg-' + (entry.def.svg_key || 'arch-text')"></use>
                                                </svg>
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <strong class="text-xs" x-text="entry.def.title_fr || entry.def.slug"></strong>
                                                        <code class="text-[11px]" style="color: var(--aui-brand-soft-text);"
                                                              x-text="entry.scope + (entry.target ? '.' + entry.target : '') + '.' + entry.def.slug"></code>
                                                        <span class="aui-badge text-[10px]" :class="entry.def.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'"
                                                              x-text="entry.def.is_implemented ? 'Impl.' : 'Non impl.'"></span>
                                                    </div>
                                                    <p class="mt-0.5 line-clamp-2 text-[11px]" style="color: var(--aui-text-muted);" x-text="entry.def.description"></p>
                                                </div>
                                            </div>
                                            <div class="crud-actions-cell flex shrink-0 items-center gap-1">
                                                <button type="button" class="aui-btn aui-btn-soft aui-btn-icon-sm" @click.stop="openEditDirectiveForm(entry)" title="{{ __('Core::msg.edit') }}"><i class="fas fa-pen"></i></button>
                                                <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click.stop="inspectGuide(entry.def.slug)" title="Guide"><i class="far fa-question-circle"></i></button>
                                                <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-icon-sm" @click.stop="deleteDirective(entry.def, entry.target)" title="Retirer"><i class="fas fa-trash-alt"></i></button>
                                            </div>
                                        </div>

                                        <div class="mt-2.5 pl-[42px]">
                                            <template x-if="entry.def.value_ui === 'boolean'">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" class="aui-btn aui-btn-xs" :class="getDraftValue(entry.def, entry.target) === 'true' || getDraftValue(entry.def, entry.target) === '1' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click.stop="saveDirective(entry.def, true, entry.target)">Oui (true)</button>
                                                    <button type="button" class="aui-btn aui-btn-xs" :class="getDraftValue(entry.def, entry.target) === 'false' || getDraftValue(entry.def, entry.target) === '0' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click.stop="saveDirective(entry.def, false, entry.target)">Non (false)</button>
                                                </div>
                                            </template>
                                            <template x-if="entry.def.value_ui === 'chips_single'">
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="opt in (entry.def.value_options || [])" :key="'wcs-' + entry.id + '-' + opt">
                                                        <button type="button" class="aui-btn aui-btn-xs"
                                                                :class="String(getDraftValue(entry.def, entry.target)) === String(opt) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                @click.stop="saveDirective(entry.def, opt, entry.target)" x-text="opt"></button>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="entry.def.value_ui === 'chips_multi'">
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="opt in (entry.def.value_options || [])" :key="'wcm-' + entry.id + '-' + opt">
                                                        <button type="button" class="aui-btn aui-btn-xs"
                                                                :class="isMultiChipSelected(entry.def, opt, entry.target) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                                @click.stop="toggleMultiChip(entry.def, opt, entry.target)" x-text="(isMultiChipSelected(entry.def, opt, entry.target) ? '✓ ' : '') + opt"></button>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="entry.def.value_ui === 'select'">
                                                <select class="aui-select aui-select-sm max-w-xs" :value="getDraftValue(entry.def, entry.target)" @change="saveDirective(entry.def, $event.target.value, entry.target)">
                                                    <option value="">— Choisir —</option>
                                                    <template x-for="opt in (entry.def.value_options || [])" :key="'wso-' + entry.id + '-' + opt">
                                                        <option :value="opt" :selected="String(getDraftValue(entry.def, entry.target)) === String(opt)" x-text="opt"></option>
                                                    </template>
                                                </select>
                                            </template>
                                            <template x-if="entry.def.value_ui === 'text' || entry.def.value_ui === 'json'">
                                                <div class="flex items-start gap-2">
                                                    <textarea rows="2" class="aui-textarea flex-1 font-mono text-xs"
                                                              :value="getDraftValue(entry.def, entry.target)"
                                                              @input="setDraftValue(entry.def, $event.target.value, entry.target)"
                                                              :placeholder="entry.def.example_value || entry.def.default_value || ''"></textarea>
                                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-xs shrink-0" @click.stop="saveDirective(entry.def, undefined, entry.target)">Sauver</button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- SOUS-VUE 2.2 : ATTRIBUTS & TOGGLES RAPIDES --}}
    <div x-show="activeTab?.kind === 'entity' && activeSubtab === 'attributes'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex items-center justify-between border-b px-3.5 py-2" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
            <span class="text-[11px]" style="color: var(--aui-text-muted);">Glisser-déposer une ligne pour réordonner les attributs.</span>
            <button type="button" class="aui-btn aui-btn-primary aui-btn-xs" @click="newAttrOpen = !newAttrOpen">+ Nouvel Attribut</button>
        </div>

        <div x-show="newAttrOpen" x-cloak class="flex flex-wrap items-center gap-2 border-b px-3.5 py-2" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
            <input type="text" class="aui-input aui-input-sm w-44" x-model="newAttrForm.name" placeholder="nom_attribut">
            <select class="aui-select aui-select-sm w-32" x-model="newAttrForm.data_type">
                <option value="String">String</option><option value="Integer">Integer</option><option value="Float">Float</option><option value="Boolean">Boolean</option><option value="Text">Text</option>
            </select>
            <label class="inline-flex items-center gap-1 text-xs"><input type="checkbox" class="aui-checkbox" x-model="newAttrForm.calculable">Calculé</label>
            <button type="button" class="aui-btn aui-btn-primary aui-btn-xs" @click="submitNewAttribute()">Créer</button>
        </div>

        <div class="min-h-0 flex-1 overflow-auto">
            <table class="aui-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="w-12">#</th><th>Attribut</th><th>Type</th>
                        <th class="text-center">Table</th><th class="text-center">Form</th><th class="text-center">Tri</th><th class="text-center">Filtre</th><th class="text-center">Requis</th>
                        <th class="text-right">Directives</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(a, idx) in (currentSnapshot?.attributes || [])" :key="a.id">
                        <tr draggable="true"
                            @dragstart="dragAttrId = a.id"
                            @dragover.prevent="$el.style.outline = '2px solid var(--aui-brand)'"
                            @dragleave="$el.style.outline = 'none'"
                            @drop="$el.style.outline = 'none'; onAttributeRowDrop($event, a.id)">
                            <td class="cursor-grab font-mono" style="color: var(--aui-text-muted);" x-text="'⋮⋮ ' + (idx + 1)"></td>
                            <td>
                                <strong x-text="a.name"></strong>
                                <span x-show="a.calculable" class="aui-badge aui-badge-info ml-1 text-[9px]">Calculé</span>
                            </td>
                            <td><span class="aui-badge aui-badge-neutral text-[10px]" x-text="a.data_type"></span></td>
                            <template x-for="flag in ['table_visible','in_form','sortable','filterable','required']" :key="flag">
                                <td class="text-center">
                                    <button type="button" class="aui-btn aui-btn-xs" :class="a[flag] ? 'aui-btn-success-soft' : 'aui-btn-secondary'"
                                            @click="toggleAttributeFlag(a, flag)" x-text="a[flag] ? 'Oui' : 'Non'"></button>
                                </td>
                            </template>
                            <td class="text-right">
                                <button type="button" class="aui-btn aui-btn-soft aui-btn-xs"
                                        @click="selectTargetForDirectives('attribute', a.name)"
                                        x-text="'Directives (' + (a.directives_count || 0) + ') →'"></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- SOUS-VUE 2.3 : RELATIONS --}}
    <div x-show="activeTab?.kind === 'entity' && activeSubtab === 'relations'" class="min-h-0 flex-1 overflow-auto">
        <table class="aui-table w-full text-xs">
            <thead>
                <tr><th>Relation</th><th>Type</th><th>Cible</th><th>Mode display</th><th class="text-right">Directives</th></tr>
            </thead>
            <tbody>
                <template x-for="r in (currentSnapshot?.relations || [])" :key="r.id">
                    <tr>
                        <td><strong class="font-mono" x-text="r.key"></strong></td>
                        <td><span class="aui-badge aui-badge-info text-[10px]" x-text="r.type"></span></td>
                        <td><code x-text="r.target"></code></td>
                        <td class="w-48">
                            <select class="aui-select aui-select-sm" :value="r.display || ''" @change="updateRelationDisplay(r, $event.target.value)">
                                <option value="">— Défaut —</option>
                                <option value="searchable_select">searchable_select</option>
                                <option value="tags">tags</option>
                                <option value="repeater_table">repeater_table</option>
                                <option value="relation_manager_tab">relation_manager_tab</option>
                            </select>
                        </td>
                        <td class="text-right">
                            <button type="button" class="aui-btn aui-btn-soft aui-btn-xs"
                                    @click="selectTargetForDirectives('relation', r.key)"
                                    x-text="'Directives (' + (r.directives_count || 0) + ') →'"></button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- SOUS-VUE 2.4 : AUDIT CUSTOM & VERROUS (LECTURE SEULE) --}}
    <div x-show="activeTab?.kind === 'entity' && activeSubtab === 'audit'" class="flex min-h-0 flex-1 overflow-hidden">
        <div class="w-64 shrink-0 overflow-y-auto border-r" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
            <div class="border-b px-3 py-2 text-[11px] font-semibold" style="border-color: var(--aui-border);">Fichiers Custom & Verrous</div>
            <template x-if="!(currentSnapshot?.audit?.files?.length)">
                <div class="p-4 text-center text-xs" style="color: var(--aui-text-muted);">Modèle 100 % natif Gapp.</div>
            </template>
            <template x-for="f in (currentSnapshot?.audit?.files || [])" :key="f.path">
                <button type="button" class="flex w-full items-center justify-between gap-2 border-b px-3 py-2 text-left hover:bg-[var(--aui-surface-hover)]"
                        :style="selectedAuditPath === f.path ? { backgroundColor: 'var(--aui-brand-soft)' } : {}"
                        style="border-color: var(--aui-border);"
                        @click="loadAuditFile(f.path)">
                    <span class="min-w-0 truncate" x-text="f.basename"></span>
                    <span class="aui-badge shrink-0 text-[9px]" :class="f.category === 'unlocked' ? 'aui-badge-danger' : 'aui-badge-success'" x-text="f.badge_label"></span>
                </button>
            </template>
        </div>
        <div class="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
            <div class="flex items-center justify-between border-b px-3 py-1.5" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                <code class="truncate text-[11px]" x-text="auditFileData?.full_relative_path || 'Sélectionnez un fichier à gauche (lecture seule)'"></code>
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="auditWrap = !auditWrap" x-text="auditWrap ? 'Wrap: ON' : 'Wrap: OFF'"></button>
            </div>
            <pre class="vsd-terminal min-h-0 flex-1 overflow-auto p-3 text-xs leading-relaxed"
                 :class="auditWrap ? 'whitespace-pre-wrap break-words' : 'whitespace-pre'"
                 x-text="auditFileLoading ? 'Chargement...' : (auditFileData?.content || 'Inspection lecture seule des fichiers Custom View, Custom Code et Base*.')"></pre>
        </div>
    </div>
</section>
