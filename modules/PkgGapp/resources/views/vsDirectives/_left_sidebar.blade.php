{{-- ZONE 1 : ACTIVITY BAR (46px) + SIDEBAR GAUCHE (Explorateur | Palette SVG & Drag-Drop | Non Générées) --}}
<nav class="vsd-activity-bar flex w-[46px] shrink-0 flex-col items-center gap-1 border-r py-1.5 select-none">
    <button type="button"
            class="relative flex h-11 w-full items-center justify-center border-l-2 transition-colors"
            :style="leftView === 'explorer' && leftVisible ? { borderLeftColor: 'var(--aui-brand)', color: 'var(--aui-text)' } : { borderLeftColor: 'transparent', color: 'var(--aui-text-muted)' }"
            @click="leftView = 'explorer'; leftVisible = true"
            title="{{ __('Explorateur (Packages, Entités, Mixins)') }}">
        <i class="fas fa-folder-open text-base"></i>
    </button>
    <button type="button"
            class="relative flex h-11 w-full items-center justify-center border-l-2 transition-colors"
            :style="leftView === 'palette' && leftVisible ? { borderLeftColor: 'var(--aui-brand)', color: 'var(--aui-text)' } : { borderLeftColor: 'transparent', color: 'var(--aui-text-muted)' }"
            @click="leftView = 'palette'; leftVisible = true"
            title="{{ __('Palette des 152 Directives (SVG + Catégories + Ajout RAD)') }}">
        <i class="fas fa-th-large text-base"></i>
    </button>
    <button type="button"
            class="relative flex h-11 w-full items-center justify-center border-l-2 transition-colors"
            :style="leftView === 'changes' && leftVisible ? { borderLeftColor: 'var(--aui-brand)', color: 'var(--aui-text)' } : { borderLeftColor: 'transparent', color: 'var(--aui-text-muted)' }"
            @click="leftView = 'changes'; leftVisible = true"
            title="{{ __('Modifications non générées (Build Gapp)') }}">
        <i class="fas fa-hammer text-base"></i>
        <span x-show="(pendingChanges.total_changes || 0) > 0"
              x-text="pendingChanges.total_changes"
              class="absolute right-1.5 bottom-1.5 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full px-1 text-[10px] font-bold"
              style="background-color: var(--aui-brand); color: var(--aui-brand-fg);"></span>
    </button>
</nav>

<aside x-show="leftVisible"
       class="flex min-h-0 shrink-0 flex-col border-r"
       :style="{ width: leftWidth + 'px', backgroundColor: 'var(--aui-surface)', borderColor: 'var(--aui-border)' }">
    <div class="flex h-[35px] shrink-0 items-center justify-between border-b px-2.5 text-[11px] font-bold uppercase tracking-wider select-none"
         style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
        <span x-text="leftView === 'explorer' ? 'Explorateur' : (leftView === 'palette' ? 'Palette Directives (' + catalogue.length + ')' : 'Non Générées')"></span>
        <a href="{{ route('gappEntities.index') }}" class="aui-btn aui-btn-ghost aui-btn-icon-sm" title="{{ __('Gérer les entités (CRUD)') }}">
            <i class="fas fa-external-link-alt text-[10px]"></i>
        </a>
    </div>

    {{-- VUE 1.1 : EXPLORATEUR --}}
    <div x-show="leftView === 'explorer'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="space-y-1.5 border-b p-2" style="border-color: var(--aui-border);">
            <input type="text" class="aui-input aui-input-sm" x-model="explorerSearch" placeholder="{{ __('Filtrer packages / entités...') }}">
            <div class="flex items-center gap-1">
                <select class="aui-select aui-select-sm flex-1"
                        :value="explorerPinnedPkg"
                        @change="pinExplorerPackage($event.target.value)"
                        title="{{ __('Filtrer sur un package précis') }}">
                    <option value="">Tous les packages</option>
                    <template x-for="pkgName in availableExplorerPackages" :key="'epkg-' + pkgName">
                        <option :value="pkgName" :selected="explorerPinnedPkg === pkgName" x-text="pkgName"></option>
                    </template>
                </select>
                <button type="button"
                        x-show="explorerPinnedPkg"
                        x-cloak
                        class="aui-btn aui-btn-soft aui-btn-icon-sm shrink-0"
                        @click="unpinExplorerPackage()"
                        title="{{ __('Afficher tous les packages') }}">
                    <i class="fas fa-times text-[10px]"></i>
                </button>
            </div>
            <div x-show="explorerPinnedPkg" x-cloak class="flex items-center justify-between rounded border px-2 py-1 text-[10.5px]"
                 style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-soft-border); color: var(--aui-brand-soft-text);">
                <span class="truncate"><i class="fas fa-thumbtack mr-1 text-[9px]"></i><strong x-text="explorerPinnedPkg"></strong></span>
                <button type="button" class="ml-1 opacity-80 hover:opacity-100" @click="unpinExplorerPackage()" title="{{ __('Libérer le package') }}">×</button>
            </div>
            <div class="flex flex-wrap gap-1">
                <template x-for="f in [{k:'all',l:'Tous'},{k:'dirty',l:'Modifiés'},{k:'crud',l:'CRUD'},{k:'yaml',l:'YAML'},{k:'custom',l:'Custom'}]" :key="f.k">
                    <button type="button" class="aui-btn aui-btn-xs" :class="explorerFilter === f.k ? 'aui-btn-primary' : 'aui-btn-secondary'" @click="explorerFilter = f.k" x-text="f.l"></button>
                </template>
            </div>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto">
            <div class="border-b px-2.5 py-1.5 text-[10px] font-bold uppercase" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);">Projet Global</div>
            <button type="button" class="flex w-full items-center justify-between border-l-2 px-4 py-1.5 text-left hover:bg-[var(--aui-surface-hover)]"
                    :style="activeTabKey === 'project' ? { borderLeftColor: 'var(--aui-brand)', backgroundColor: 'var(--aui-brand-soft)' } : { borderLeftColor: 'transparent' }"
                    @click="openSpecialTab('project', null, 'Projet Global')">
                <span>Directives globales Projet</span>
                <span class="aui-badge aui-badge-neutral text-[10px]">Niv. 0</span>
            </button>

            <div class="border-y px-2.5 py-1.5 text-[10px] font-bold uppercase" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);">Packages & Entités</div>
            <template x-for="pkg in filteredExplorerPackages" :key="pkg.name">
                <div>
                    <div class="flex w-full items-center justify-between gap-1 px-2 py-1 hover:bg-[var(--aui-surface-hover)]">
                        <button type="button" class="flex min-w-0 flex-1 items-center gap-1.5 text-left font-semibold"
                                @click="togglePackageCollapse(pkg.name)">
                            <i class="fas text-[10px]" :class="collapsedPkgs[pkg.name] ? 'fa-chevron-right' : 'fa-chevron-down'"></i>
                            <span class="truncate" x-text="pkg.name"></span>
                        </button>
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button"
                                    class="aui-btn aui-btn-icon-sm h-5 w-5 text-[10px]"
                                    :class="explorerPinnedPkg === pkg.name ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                    @click.stop="explorerPinnedPkg === pkg.name ? unpinExplorerPackage() : pinExplorerPackage(pkg.name)"
                                    :title="explorerPinnedPkg === pkg.name ? '{{ __('Libérer ce package') }}' : '{{ __('Fixer ce package pour afficher toutes ses entités') }}'">
                                <i class="fas fa-thumbtack"></i>
                            </button>
                            <span class="text-[10px] aui-tabular" style="color: var(--aui-text-muted);" x-text="pkg.items.length"></span>
                        </div>
                    </div>
                    <div x-show="!collapsedPkgs[pkg.name]">
                        <template x-for="ent in pkg.items" :key="ent.id">
                            <button type="button"
                                    class="flex w-full items-center justify-between gap-1.5 border-l-2 py-1.5 pr-2 pl-5 text-left hover:bg-[var(--aui-surface-hover)]"
                                    :style="activeEntityId === Number(ent.id) ? { borderLeftColor: 'var(--aui-brand)', backgroundColor: 'var(--aui-brand-soft)', fontWeight: 600 } : { borderLeftColor: 'transparent' }"
                                    @click="openEntity(ent.id, ent.name)">
                                <span class="flex min-w-0 items-center gap-1.5 truncate">
                                    <span x-show="isEntityDirty(ent.id)" class="h-2 w-2 shrink-0 rounded-full" style="background-color: var(--aui-status-amber-text);"></span>
                                    <span class="truncate" x-text="ent.name"></span>
                                </span>
                                <span class="flex shrink-0 items-center gap-1">
                                    <span x-show="ent.storage_driver === 'yaml'" class="aui-badge aui-badge-info text-[9px]">YAML</span>
                                    <span class="aui-badge aui-badge-neutral text-[9px]" x-text="ent.generation === 'full_crud' ? 'CRUD' : ent.generation"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <div class="border-y px-2.5 py-1.5 text-[10px] font-bold uppercase" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-muted);">Mixins (<span x-text="mixins.length"></span>)</div>
            <template x-for="mx in mixins" :key="mx.id">
                <button type="button" class="flex w-full items-center justify-between px-4 py-1.5 text-left hover:bg-[var(--aui-surface-hover)]"
                        @click="openSpecialTab('mixin', mx.id, 'Mixin · ' + mx.slug)">
                    <code x-text="mx.slug"></code>
                    <span class="aui-badge aui-badge-neutral text-[9px]" x-text="(mx.used_by_count || 0) + ' ent.'"></span>
                </button>
            </template>
        </div>
    </div>

    {{-- VUE 1.2 : PALETTE DIRECTIVES RAD (PORTÉE/ÉTAT ➔ CATÉGORIES SVG ➔ CARTES COMPACTES + ANTI-DOUBLON + TOOLTIP GUIDE) --}}
    <div x-show="leftView === 'palette'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="space-y-1.5 border-b p-2" style="border-color: var(--aui-border);">
            <input type="text" class="aui-input aui-input-sm" x-model="paletteSearch" placeholder="{{ __('Chercher une directive...') }}">

            {{-- Repère contextuel RAD + bouton effacer contexte --}}
            <div class="flex items-center justify-between gap-1 rounded border px-2 py-1 text-[10.5px]"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text-secondary);">
                <span class="truncate"><i class="fas fa-crosshairs mr-1 text-[9px]" style="color: var(--aui-brand);"></i><strong x-text="activeRadTargetLabel"></strong></span>
                <button type="button"
                        x-show="hasActiveEditContext"
                        x-cloak
                        class="aui-btn aui-btn-ghost aui-btn-xs shrink-0 px-1"
                        @click="clearAllContext()"
                        title="{{ __('Effacer le contexte (entité / attribut / catégorie) pour choisir un autre élément') }}">
                    <i class="fas fa-times text-[10px]"></i>
                </button>
            </div>

            {{-- Barre de réduction / résumé des filtres Palette --}}
            <button type="button"
                    class="flex w-full items-center justify-between gap-1.5 rounded border px-2 py-1 text-[10.5px] transition-colors hover:border-[var(--aui-brand)]"
                    style="background-color: var(--aui-bg); border-color: var(--aui-border); color: var(--aui-text-secondary);"
                    @click="paletteFiltersCollapsed = !paletteFiltersCollapsed"
                    :title="paletteFiltersCollapsed ? '{{ __('Afficher Portée, État et Catégories') }}' : '{{ __('Réduire les filtres pour agrandir la liste des directives') }}'">
                <span class="flex min-w-0 items-center gap-1.5 truncate">
                    <i class="fas fa-filter text-[9px]" style="color: var(--aui-brand);"></i>
                    <span class="truncate font-medium" x-text="activePaletteSummaryLabel"></span>
                    <span class="aui-badge aui-badge-neutral px-1.5 py-0 text-[9px] aui-tabular" x-text="filteredPalette.length"></span>
                </span>
                <span class="flex shrink-0 items-center gap-1 text-[10px]" style="color: var(--aui-text-muted);">
                    <span x-text="paletteFiltersCollapsed ? 'Filtres' : 'Réduire'"></span>
                    <i class="fas text-[9px]" :class="paletteFiltersCollapsed ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
                </span>
            </button>

            <div x-show="!paletteFiltersCollapsed" x-cloak class="space-y-1.5">
                {{-- 1. Choix Portée & État (avant Catégories) --}}
                <div class="grid grid-cols-2 gap-1">
                    <select class="aui-select aui-select-sm"
                            :value="paletteScope"
                            @change="syncScope($event.target.value)">
                        <option value="all" :selected="paletteScope === 'all'">Toutes portées</option>
                        <option value="entity" :selected="paletteScope === 'entity'">Entité</option>
                        <option value="attribute" :selected="paletteScope === 'attribute'">Attribut</option>
                        <option value="relation" :selected="paletteScope === 'relation'">Relation</option>
                        <option value="project" :selected="paletteScope === 'project'">Projet</option>
                    </select>
                    <select class="aui-select aui-select-sm" x-model="paletteImplFilter">
                        <option value="all">Tous états</option>
                        <option value="impl">Implémentées</option>
                        <option value="todo">Non impl.</option>
                    </select>
                </div>

                {{-- 2. Sélecteur Catégorie SVG (synchronisé dans les deux sens + auto-réduction au choix) --}}
                <div class="grid grid-cols-2 gap-1">
                    <template x-for="cat in categoriesMeta" :key="'pcat-' + cat.key">
                        <button type="button"
                                class="flex items-center justify-between gap-1 rounded border px-1.5 py-1 text-[11px] transition-colors"
                                :style="paletteCategory === cat.key
                                    ? { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 }
                                    : { backgroundColor: 'var(--aui-bg)', borderColor: 'var(--aui-border)', color: 'var(--aui-text-secondary)' }"
                                @click="selectPaletteCategory(cat.key)">
                            <span class="flex min-w-0 items-center gap-1 truncate">
                                <svg width="15" height="15" viewBox="0 0 48 48" class="shrink-0"><use :href="'#gapp-svg-' + cat.svg"></use></svg>
                                <span class="truncate" x-text="cat.label"></span>
                            </span>
                            <span class="text-[10px] opacity-75 aui-tabular" x-text="categoryPaletteCount(cat.key)"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="min-h-0 flex-1 space-y-1 overflow-y-auto p-1.5" @scroll="hideGuideTooltip()">
            <template x-for="def in filteredPalette" :key="'pal-' + def.id">
                <div class="cursor-pointer rounded border border-l-2 px-2 py-1.5 transition-colors"
                     :class="isPaletteDirectiveApplied(def) ? 'opacity-75 hover:opacity-100' : 'hover:border-[var(--aui-brand)]'"
                     :style="{
                         backgroundColor: addingDirective?.def?.id === def.id ? 'var(--aui-brand-soft)' : 'var(--aui-bg)',
                         borderColor: addingDirective?.def?.id === def.id ? 'var(--aui-brand)' : 'var(--aui-border)',
                         borderLeftColor: isPaletteDirectiveApplied(def) ? 'var(--aui-status-success)' : (addingDirective?.def?.id === def.id ? 'var(--aui-brand)' : 'var(--aui-border)')
                     }"
                     @click="isPaletteDirectiveApplied(def) ? focusAppliedDirective(def) : openAddDirectiveForm(def)">
                    <div class="flex items-center gap-2">
                        <svg width="24" height="24" viewBox="0 0 40 40" class="shrink-0" style="color: var(--aui-brand);">
                            <use :href="'#gapp-svg-' + (def.svg_key || 'arch-text')"></use>
                        </svg>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-1">
                                <strong class="truncate text-[11.5px] leading-tight" x-text="def.title_fr || def.slug"></strong>
                                <div class="flex shrink-0 items-center gap-1">
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-xs px-1.5"
                                            @mouseenter="showGuideTooltip($event, def)"
                                            @mouseleave="hideGuideTooltip()"
                                            @focus="showGuideTooltip($event, def)"
                                            @blur="hideGuideTooltip()"
                                            @click.stop="hideGuideTooltip(); inspectGuide(def.slug)"
                                            title="{{ __('Guide de la directive') }}">Guide</button>
                                    <template x-if="!isPaletteDirectiveApplied(def)">
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-xs px-1.5 font-bold"
                                                @click.stop="openAddDirectiveForm(def)"
                                                title="{{ __('Ouvrir le formulaire d\'ajout dans l\'espace de travail') }}">+</button>
                                    </template>
                                    <template x-if="isPaletteDirectiveApplied(def)">
                                        <button type="button"
                                                class="aui-btn aui-btn-success-soft aui-btn-xs px-1.5"
                                                @click.stop="focusAppliedDirective(def)"
                                                title="{{ __('Déjà ajoutée dans ce contexte — cliquer pour voir') }}">✓</button>
                                    </template>
                                </div>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                <code class="truncate text-[10px]" style="color: var(--aui-brand-soft-text);" x-text="def.slug"></code>
                                <span class="aui-badge aui-badge-neutral px-1.5 py-0 text-[9px]" x-text="def.scope"></span>
                                <span class="aui-badge px-1.5 py-0 text-[9px]" :class="def.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'" x-text="def.is_implemented ? 'Impl.' : 'Non impl.'"></span>
                                <span x-show="isPaletteDirectiveApplied(def)" class="aui-badge aui-badge-success px-1.5 py-0 text-[9px]">Ajoutée</span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Tooltip flottant rapide au survol de "Guide" (téléporté en fixed, jamais coupé par overflow) --}}
        <div x-show="guideTooltip.visible && guideTooltip.def"
             x-cloak
             class="pointer-events-none fixed z-50 w-[300px] rounded-md border p-2.5 text-xs shadow-lg"
             :style="{
                 top: guideTooltip.top + 'px',
                 left: guideTooltip.left + 'px',
                 backgroundColor: 'var(--aui-surface)',
                 borderColor: 'var(--aui-border-strong)',
                 color: 'var(--aui-text)',
                 boxShadow: 'var(--aui-shadow-md)'
             }">
            <div class="flex items-center justify-between gap-2 border-b pb-1" style="border-color: var(--aui-border);">
                <strong class="truncate text-xs" x-text="guideTooltip.def?.title_fr || guideTooltip.def?.slug"></strong>
                <code class="shrink-0 text-[10px]" style="color: var(--aui-brand-soft-text);" x-text="guideTooltip.def?.slug"></code>
            </div>
            <p class="mt-1.5 text-[11px] leading-snug" style="color: var(--aui-text-secondary);" x-text="guideTooltip.def?.description || 'Aucune description.'"></p>
            <div x-show="guideTooltip.def?.example_value" class="mt-1.5 rounded border px-1.5 py-1 font-mono text-[10px]"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border); color: var(--aui-text);">
                <span style="color: var(--aui-text-muted);">Ex : </span>
                <span x-text="guideTooltip.def?.example_value"></span>
            </div>
        </div>
    </div>

    {{-- VUE 1.3 : MODIFICATIONS NON GÉNÉRÉES (SOURCE CONTROL GAPP) --}}
    <div x-show="leftView === 'changes'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex items-center justify-between border-b p-2" style="border-color: var(--aui-border);">
            <span class="text-[11px]" style="color: var(--aui-text-muted);" x-text="(pendingChanges.total_changes || 0) + ' modification(s)'"></span>
            <button type="button" class="aui-btn aui-btn-primary aui-btn-xs" :disabled="cliRunning || !dirtyEntityIds.length" @click="runBatchDirty()">
                <i class="fas fa-bolt"></i><span>Générer tout</span>
            </button>
        </div>
        <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-2">
            <template x-if="!(pendingChanges.total_changes > 0)">
                <div class="py-8 text-center text-xs" style="color: var(--aui-text-muted);">Tout est synchronisé.</div>
            </template>
            <template x-for="grp in (pendingChanges.groups || [])" :key="'pg-' + grp.entity_id">
                <div class="rounded border p-2" style="background-color: var(--aui-bg); border-color: var(--aui-border);">
                    <div class="mb-1.5 flex items-center justify-between border-b pb-1" style="border-color: var(--aui-border);">
                        <button type="button" class="font-semibold hover:underline" @click="openEntity(grp.entity_id, grp.entity_name)" x-text="grp.entity_name"></button>
                        <button type="button" class="aui-btn aui-btn-success-soft aui-btn-xs" :disabled="cliRunning" @click="runCli('make:crud', { entity_id: grp.entity_id })">Générer</button>
                    </div>
                    <template x-for="ch in grp.changes" :key="ch.change_key">
                        <div class="border-b py-1 text-[11px] last:border-b-0" style="border-color: var(--aui-border);">
                            <div class="flex items-center justify-between gap-1">
                                <code class="truncate" style="color: var(--aui-brand-soft-text);" x-text="ch.target_key ? (ch.target_key + '.' + ch.slug) : ch.slug"></code>
                                <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click="revertPending(ch.change_key)" title="Annuler via Service CRUD"><i class="fas fa-undo"></i></button>
                            </div>
                            <div class="mt-0.5 truncate font-mono text-[10px]" style="color: var(--aui-text-muted);">
                                <span x-text="ch.old_preview"></span> ➔ <strong style="color: var(--aui-text);" x-text="ch.new_preview"></strong>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>
</aside>
