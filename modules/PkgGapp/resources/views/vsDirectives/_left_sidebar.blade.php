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
            title="{{ __('Palette des 152 Directives (SVG + Catégories + Glisser-déposer)') }}">
        <i class="fas fa-th-large text-base"></i>
    </button>
    <button type="button"
            class="relative flex h-11 w-full items-center justify-center border-l-2 transition-colors"
            :style="leftView === 'changes' && leftVisible ? { borderLeftColor: 'var(--aui-brand)', color: 'var(--aui-text)' } : { borderLeftColor: 'transparent', color: 'var(--aui-text-muted)' }"
            @click="leftView = 'changes'; leftVisible = true"
            title="{{ __('Modifications non générées (Source Control Gapp)') }}">
        <i class="fas fa-code-branch text-base"></i>
        <span x-show="(pendingChanges.total_changes || 0) > 0"
              x-text="pendingChanges.total_changes"
              class="absolute right-1.5 bottom-1.5 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full px-1 text-[10px] font-bold"
              style="background-color: var(--aui-brand); color: var(--aui-text-inverse);"></span>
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
                    <button type="button" class="flex w-full items-center justify-between px-2.5 py-1.5 text-left font-semibold hover:bg-[var(--aui-surface-hover)]"
                            @click="collapsedPkgs[pkg.name] = !collapsedPkgs[pkg.name]">
                        <span><i class="fas mr-1.5 text-[10px]" :class="collapsedPkgs[pkg.name] ? 'fa-chevron-right' : 'fa-chevron-down'"></i><span x-text="pkg.name"></span></span>
                        <span class="text-[10px]" style="color: var(--aui-text-muted);" x-text="pkg.items.length"></span>
                    </button>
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

    {{-- VUE 1.2 : PALETTE DIRECTIVES (SVG + SÉLECTEUR CATÉGORIE + GLISSER-DÉPOSER) --}}
    <div x-show="leftView === 'palette'" class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="space-y-2 border-b p-2" style="border-color: var(--aui-border);">
            <input type="text" class="aui-input aui-input-sm" x-model="paletteSearch" placeholder="{{ __('Chercher une directive...') }}">

            {{-- Sélecteur Catégorie avec SVGs existants --}}
            <div class="grid grid-cols-2 gap-1">
                <template x-for="cat in categoriesMeta" :key="'pcat-' + cat.key">
                    <button type="button"
                            class="flex items-center justify-between gap-1 rounded border px-1.5 py-1 text-[11px] transition-colors"
                            :style="paletteCategory === cat.key
                                ? { backgroundColor: 'var(--aui-brand-soft)', borderColor: 'var(--aui-brand)', color: 'var(--aui-brand-soft-text)', fontWeight: 600 }
                                : { backgroundColor: 'var(--aui-bg)', borderColor: 'var(--aui-border)', color: 'var(--aui-text-secondary)' }"
                            @click="paletteCategory = cat.key">
                        <span class="flex min-w-0 items-center gap-1 truncate">
                            <svg width="16" height="16" viewBox="0 0 48 48" class="shrink-0"><use :href="'#gapp-svg-' + cat.svg"></use></svg>
                            <span class="truncate" x-text="cat.label"></span>
                        </span>
                        <span class="text-[10px] opacity-75" x-text="categoryPaletteCount(cat.key)"></span>
                    </button>
                </template>
            </div>

            <div class="grid grid-cols-2 gap-1">
                <select class="aui-select aui-select-sm" x-model="paletteScope">
                    <option value="all">Toutes portées</option>
                    <option value="entity">Entité</option>
                    <option value="attribute">Attribut</option>
                    <option value="relation">Relation</option>
                    <option value="project">Projet</option>
                </select>
                <select class="aui-select aui-select-sm" x-model="paletteImplFilter">
                    <option value="all">Tous états</option>
                    <option value="impl">Implémentées</option>
                    <option value="todo">Non impl.</option>
                </select>
            </div>
            <p class="text-[10px]" style="color: var(--aui-text-muted);">Glissez une directive vers l'éditeur (ou cliquez +) pour l'appliquer.</p>
        </div>

        <div class="min-h-0 flex-1 space-y-1.5 overflow-y-auto p-2">
            <template x-for="def in filteredPalette" :key="'pal-' + def.id">
                <div class="cursor-grab rounded border p-2 transition-colors hover:border-[var(--aui-brand)]"
                     style="background-color: var(--aui-bg); border-color: var(--aui-border);"
                     draggable="true"
                     @dragstart="onPaletteDragStart($event, def)"
                     @dragend="onPaletteDragEnd()">
                    <div class="flex items-start gap-2">
                        <svg width="34" height="34" viewBox="0 0 40 40" class="shrink-0" style="color: var(--aui-brand);">
                            <use :href="'#gapp-svg-' + (def.svg_key || 'arch-text')"></use>
                        </svg>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-1">
                                <strong class="truncate text-xs" x-text="def.title_fr || def.slug"></strong>
                                <button type="button" class="aui-btn aui-btn-soft aui-btn-xs shrink-0" @click.stop="applyFromPalette(def)" title="Appliquer en 1 clic">+</button>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                <code class="text-[10px]" style="color: var(--aui-brand-soft-text);" x-text="def.slug"></code>
                                <span class="aui-badge aui-badge-neutral text-[9px]" x-text="def.scope"></span>
                                <span class="aui-badge text-[9px]" :class="def.is_implemented ? 'aui-badge-success' : 'aui-badge-amber'" x-text="def.is_implemented ? 'Impl.' : 'Non impl.'"></span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-[10.5px]" style="color: var(--aui-text-muted);" x-text="def.description"></p>
                            <div class="mt-1 flex items-center justify-between">
                                <span class="text-[10px]" style="color: var(--aui-text-muted);">⋮⋮ Glisser</span>
                                <button type="button" class="aui-btn aui-btn-ghost aui-btn-xs" @click.stop="inspectGuide(def.slug)">? Guide</button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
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
