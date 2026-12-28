{{-- ZONE 2 : WORKBENCH CENTRAL MULTI-ONGLETS + DROP ZONE PALETTE + 4 SOUS-VUES --}}
<section class="relative flex min-h-0 flex-1 flex-col overflow-hidden"
         style="background-color: var(--aui-bg);"
         @dragover="onCenterDragOver($event)"
         @dragleave="if (!$el.contains($event.relatedTarget)) centerDropActive = false"
         @drop="onCenterDrop($event)">

    {{-- Overlay visuel de dépôt depuis la Palette --}}
    <div x-show="centerDropActive" x-cloak
         class="pointer-events-none absolute inset-2 z-30 flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed text-center backdrop-blur-[2px]"
         style="border-color: var(--aui-brand); background-color: var(--aui-brand-soft);">
        <i class="fas fa-plus-circle text-2xl" style="color: var(--aui-brand);"></i>
        <strong class="text-sm" x-text="'Déposer pour appliquer : ' + (dragPaletteSlug || '')"></strong>
        <span class="text-xs" style="color: var(--aui-text-secondary);" x-text="currentEntity ? ('Cible : ' + currentEntity.name + (dirTargetFilter ? ' · ' + dirTargetFilter : '')) : 'Entité active'"></span>
    </div>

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

    {{-- SOUS-VUE 2.1 : ÉDITEUR DE DIRECTIVES STYLE VS CODE SETTINGS UI --}}
    <div x-show="activeSubtab === 'directives' || activeTab?.kind === 'project'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 border-b px-3.5 py-2" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
            <input type="text" class="aui-input aui-input-sm min-w-[200px] flex-1" x-model="dirSearch" placeholder="{{ __('Rechercher dans les directives (titre, clé, description)...') }}">
            <select x-show="activeTab?.kind === 'entity'" class="aui-select aui-select-sm w-56" x-model="dirTargetFilter" @change="onCenterTargetChange()">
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
                <button type="button" class="aui-btn aui-btn-xs" :class="dirOnlyActive ? 'aui-btn-success-soft' : 'aui-btn-secondary'" @click="dirOnlyActive = !dirOnlyActive">★ Actives</button>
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
        </div>

        <div class="flex min-h-0 flex-1 overflow-hidden">
            {{-- Sommaire Catégories à gauche (Settings TOC — synchronisé bidirectionnellement avec la Palette) --}}
            <div class="hidden w-40 shrink-0 overflow-y-auto border-r p-2 sm:block" style="border-color: var(--aui-border);">
                <div class="px-2 pb-1 text-[10px] font-bold uppercase" style="color: var(--aui-text-muted);">Catégories</div>
                <template x-for="cat in categoriesMeta" :key="'toc-' + cat.key">
                    <button type="button"
                            class="flex w-full items-center gap-1.5 rounded px-2 py-1.5 text-left text-xs"
                            :style="dirCatFilter === cat.key ? { backgroundColor: 'var(--aui-brand-soft)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 } : { color: 'var(--aui-text-secondary)' }"
                            @click="syncCategory(cat.key)">
                        <svg width="16" height="16" viewBox="0 0 48 48" class="shrink-0"><use :href="'#gapp-svg-' + cat.svg"></use></svg>
                        <span class="truncate" x-text="cat.label"></span>
                    </button>
                </template>
            </div>

            {{-- Liste Settings UI --}}
            <div class="min-h-0 flex-1 space-y-2.5 overflow-y-auto p-3.5">
                <template x-for="def in visibleSettingsDirectives" :key="'set-' + def.id + '-' + dirTargetFilter">
                    <div class="rounded-md border border-l-[3px] p-3 transition-colors"
                         :style="{
                             backgroundColor: 'var(--aui-surface)',
                             borderColor: focusedDirectiveSlug === def.slug ? 'var(--aui-brand)' : 'var(--aui-border)',
                             borderLeftColor: findAppliedDirective(def) ? 'var(--aui-status-success-text)' : 'transparent'
                         }"
                         @click="focusedDirectiveSlug = def.slug">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-start gap-2.5">
                                <svg width="36" height="36" viewBox="0 0 40 40" class="shrink-0" style="color: var(--aui-brand);">
                                    <use :href="'#gapp-svg-' + (def.svg_key || 'arch-text')"></use>
                                </svg>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong class="text-xs" x-text="def.title_fr || def.slug"></strong>
                                        <code class="text-[11px]" style="color: var(--aui-brand-soft-text);"
                                              x-text="def.scope + (resolveTargetForDef(def) ? '.' + resolveTargetForDef(def) : '') + '.' + def.slug"></code>
                                        <span class="aui-badge text-[10px]" :class="def.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'"
                                              x-text="def.is_implemented ? 'Implémenté' : 'Non impl.'"></span>
                                    </div>
                                    <p class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);" x-text="def.description"></p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" x-show="def.example_value" class="aui-btn aui-btn-soft aui-btn-xs" @click.stop="saveDirective(def, def.example_value)">Exemple</button>
                                <button type="button" x-show="findAppliedDirective(def)" class="aui-btn aui-btn-danger-soft aui-btn-xs" @click.stop="deleteDirective(def)">Effacer</button>
                                <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click.stop="inspectGuide(def.slug)">?</button>
                            </div>
                        </div>

                        <div class="mt-2.5 pl-[46px]">
                            {{-- Boolean --}}
                            <template x-if="def.value_ui === 'boolean'">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" class="aui-btn aui-btn-xs" :class="getDraftValue(def) === 'true' || getDraftValue(def) === '1' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click.stop="saveDirective(def, true)">Oui (true)</button>
                                    <button type="button" class="aui-btn aui-btn-xs" :class="getDraftValue(def) === 'false' || getDraftValue(def) === '0' ? 'aui-btn-primary' : 'aui-btn-secondary'" @click.stop="saveDirective(def, false)">Non (false)</button>
                                </div>
                            </template>

                            {{-- Chips single --}}
                            <template x-if="def.value_ui === 'chips_single'">
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="opt in (def.value_options || [])" :key="'cs-' + def.id + '-' + opt">
                                        <button type="button" class="aui-btn aui-btn-xs"
                                                :class="String(getDraftValue(def)) === String(opt) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                @click.stop="saveDirective(def, opt)" x-text="opt"></button>
                                    </template>
                                </div>
                            </template>

                            {{-- Chips multi --}}
                            <template x-if="def.value_ui === 'chips_multi'">
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="opt in (def.value_options || [])" :key="'cm-' + def.id + '-' + opt">
                                        <button type="button" class="aui-btn aui-btn-xs"
                                                :class="isMultiChipSelected(def, opt) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                                @click.stop="toggleMultiChip(def, opt)" x-text="(isMultiChipSelected(def, opt) ? '✓ ' : '') + opt"></button>
                                    </template>
                                </div>
                            </template>

                            {{-- Select contextuel --}}
                            <template x-if="def.value_ui === 'select'">
                                <div class="flex items-center gap-2">
                                    <select class="aui-select aui-select-sm max-w-xs" :value="getDraftValue(def)" @change="saveDirective(def, $event.target.value)">
                                        <option value="">— Choisir —</option>
                                        <template x-for="opt in (def.value_options || [])" :key="'so-' + def.id + '-' + opt">
                                            <option :value="opt" :selected="String(getDraftValue(def)) === String(opt)" x-text="opt"></option>
                                        </template>
                                    </select>
                                </div>
                            </template>

                            {{-- Text / JSON --}}
                            <template x-if="def.value_ui === 'text' || def.value_ui === 'json'">
                                <div class="flex items-start gap-2">
                                    <textarea rows="2" class="aui-textarea flex-1 font-mono text-xs"
                                              :value="getDraftValue(def)"
                                              @input="setDraftValue(def, $event.target.value)"
                                              :placeholder="def.example_value || def.default_value || ''"></textarea>
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-xs shrink-0" @click.stop="saveDirective(def)">Sauver</button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- SOUS-VUE 2.2 : ATTRIBUTS & TOGGLES RAPIDES + DROP CIBLE --}}
    <div x-show="activeTab?.kind === 'entity' && activeSubtab === 'attributes'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex items-center justify-between border-b px-3.5 py-2" style="background-color: var(--aui-surface); border-color: var(--aui-border);">
            <span class="text-[11px]" style="color: var(--aui-text-muted);">Glisser-déposer pour réordonner ou déposez une directive depuis la Palette sur une ligne.</span>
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
                            data-drop-target="attribute"
                            @dragstart="dragAttrId = a.id; dragPaletteSlug = null"
                            @dragover.prevent="$el.style.outline = '2px solid var(--aui-brand)'"
                            @dragleave="$el.style.outline = 'none'"
                            @drop="$el.style.outline = 'none'; onTargetRowDrop($event, a.name, 'attribute', a.id)">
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
                    <tr data-drop-target="relation"
                        @dragover.prevent="if (dragPaletteSlug) $el.style.outline = '2px solid var(--aui-brand)'"
                        @dragleave="$el.style.outline = 'none'"
                        @drop="$el.style.outline = 'none'; onTargetRowDrop($event, r.key, 'relation', null)">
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
