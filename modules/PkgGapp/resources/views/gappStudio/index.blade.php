@extends('layouts.admin-tw')

@section('title', __('Gapp Studio — PkgGapp'))

@section('content')
@php
    $studioConfig = [
        'catalog' => $catalog,
        'initialWorkspace' => $initialWorkspace,
        'initialPendingChanges' => $initialPendingChanges ?? null,
        'projectMetadata' => $projectMetadata ?? [],
        'definitionsCatalog' => $definitionsCatalog,
        'uiTabsConfig' => $uiTabsConfig,
        'metadataGuides' => $metadataGuides,
        'canExecuteCli' => $canExecuteCli,
        'appEnv' => $appEnv,
        'allowedGenerationModes' => $allowedGenerationModes,
        'fieldTypes' => $fieldTypes,
        'urls' => [
            'workspace' => route('gappStudio.workspace', ['id' => ':id']),
            'auditFile' => route('gappStudio.auditFile', ['id' => ':id']),
            'toggleMetadata' => route('gappStudio.toggleMetadata'),
            'deleteMetadata' => route('gappStudio.deleteMetadata', ['id' => ':id']),
            'pendingChanges' => route('gappStudio.pendingChanges'),
            'revertPendingChange' => route('gappStudio.revertPendingChange'),
            'clearPendingChanges' => route('gappStudio.clearPendingChanges'),
            'saveEntity' => route('gappStudio.saveEntity', ['id' => ':id']),
            'saveField' => route('gappStudio.saveField', ['id' => ':id']),
            'createField' => route('gappStudio.createField', ['modelId' => ':modelId']),
            'reorderField' => route('gappStudio.reorderField'),
            'runCommand' => route('gappStudio.runCommand'),
            'runBatch' => route('gappStudio.runBatch'),
        ],
    ];
@endphp

@once
<style>
    #gapp-studio-app { padding-bottom: 64px; }
    .gapp-studio-layout { display: flex; align-items: flex-start; gap: 0.75rem; }
    .gapp-studio-explorer-col { width: 256px; flex: 0 0 256px; }
    .gapp-studio-workspace-col { flex: 1 1 auto; min-width: 0; }
    @media (max-width: 1023.98px) {
        .gapp-studio-layout { flex-direction: column; }
        .gapp-studio-explorer-col { width: 100%; flex: 0 0 auto; }
    }
    .gapp-studio-scroll { max-height: calc(100vh - 260px); overflow-y: auto; }
    .gapp-studio-model-item { cursor: pointer; border-left: 3px solid transparent; transition: background-color 0.12s ease; }
    .gapp-studio-model-item:hover { background-color: var(--aui-surface-hover); }
    .gapp-studio-model-item.is-active { background-color: var(--aui-brand-soft); border-left-color: var(--aui-brand); font-weight: 600; }
    .gapp-dnd-row { transition: background-color 0.1s ease; }
    .gapp-dnd-row.is-dragging { opacity: 0.45; background-color: var(--aui-surface-subtle); }
    .gapp-dnd-row.is-drag-over { border-top: 2px solid var(--aui-brand) !important; background-color: var(--aui-brand-soft); }
    .gapp-genmode-card {
        cursor: pointer;
        border: 1px solid var(--aui-border);
        background-color: var(--aui-surface);
        border-radius: var(--aui-radius-md);
        padding: 0.5rem 0.75rem;
        transition: border-color 0.12s ease, background-color 0.12s ease;
    }
    .gapp-genmode-card:hover { border-color: var(--aui-border-strong); }
    .gapp-genmode-card.is-active { border-color: var(--aui-brand); background-color: var(--aui-brand-soft); }

    /* Hauteur uniforme des contrôles de Header (32px strict) */
    .gapp-hdr-ctrl {
        height: 32px;
        min-height: 32px;
        padding-top: 0;
        padding-bottom: 0;
        display: inline-flex;
        align-items: center;
        font-size: 0.8rem;
        line-height: 1.2;
    }

    /* SVG MetaData taille strictement identique */
    .gapp-meta-svg-box {
        width: 42px;
        height: 42px;
        min-width: 42px;
        min-height: 42px;
        flex: 0 0 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .gapp-modal-fullscreen {
        width: 96vw;
        max-width: 96vw;
        height: 94vh;
    }
    .gapp-modal-scroll-col { max-height: 64vh; overflow-y: auto; }
    .gapp-modal-fullscreen .gapp-modal-scroll-col { max-height: calc(94vh - 190px); height: calc(94vh - 190px); }

    /* Console dockée persistante (toujours sombre type terminal) */
    .gapp-studio-dock {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 35;
        background: #0f172a;
        color: #e2e8f0;
        border-top: 2px solid #1e293b;
        box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.25);
        transition: left 0.2s ease-in-out;
    }
    .gapp-console-resizer { height: 6px; cursor: ns-resize; background: #1e293b; display: flex; align-items: center; justify-content: center; }
    .gapp-console-resizer:hover { background: #334155; }
    .gapp-console-resizer-bar { width: 44px; height: 2px; background: #64748b; border-radius: 2px; }
    .gapp-studio-console-body {
        background: #020617;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.76rem;
        line-height: 1.48;
        padding: 0.65rem 0.9rem;
        overflow-y: auto;
        white-space: pre-wrap;
    }

    /* Visionneuse de code Audit Custom (100 % local, zéro CDN) */
    .gapp-audit-code-panel {
        background: #0f172a;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.76rem;
        line-height: 1.55;
    }
    .gapp-audit-code-line {
        display: flex;
        min-width: max-content;
    }
    .gapp-audit-code-panel.is-wrapped .gapp-audit-code-line {
        min-width: 0;
    }
    .gapp-audit-code-line:hover {
        background: rgba(148, 163, 184, 0.08);
    }
    .gapp-audit-line-num {
        width: 3.25rem;
        min-width: 3.25rem;
        padding: 0 0.65rem 0 0.5rem;
        text-align: right;
        color: #64748b;
        background: #0b1220;
        border-right: 1px solid #1e293b;
        user-select: none;
        flex-shrink: 0;
    }
    .gapp-audit-line-text {
        padding: 0 0.85rem;
        white-space: pre;
        flex: 1 1 auto;
    }
    .gapp-audit-code-panel.is-wrapped .gapp-audit-line-text {
        white-space: pre-wrap;
        word-break: break-word;
    }
    .gapp-code-kw { color: #93c5fd; font-weight: 600; }
    .gapp-code-str { color: #86efac; }
    .gapp-code-cmt { color: #94a3b8; font-style: italic; }
    .gapp-code-var { color: #fcd34d; }
    .gapp-code-blade { color: #f9a8d4; font-weight: 600; }
</style>
@endonce

<div id="gapp-studio-app"
     class="space-y-4"
     x-data='gappStudioShell(@json($studioConfig))'
     @keydown.escape.window="$store.gappStudio.closeDrawer()"
     x-cloak>
    {{-- Barre supérieure Studio --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    class="aui-btn aui-btn-soft aui-btn-sm gapp-hdr-ctrl"
                    @click="$store.gappStudio.toggleExplorer()"
                    :title="$store.gappStudio.explorerOpen ? '{{ __('Masquer l\'explorateur') }}' : '{{ __('Afficher l\'explorateur') }}'">
                <i class="fas" :class="$store.gappStudio.explorerOpen ? 'fa-angle-double-left' : 'fa-folder-open'"></i>
                <span class="hidden sm:inline" x-text="$store.gappStudio.explorerOpen ? '{{ __('Focus 100 %') }}' : '{{ __('Packages') }}'"></span>
            </button>

            <h1 class="gapp-hdr-ctrl inline-flex items-center gap-1.5 text-base font-semibold" style="color: var(--aui-text);">
                <i class="fas fa-cubes" style="color: var(--aui-brand);"></i>
                <span>{{ __('Gapp Studio') }}</span>
            </h1>

            <div class="w-64" wire:ignore>
                <select x-ref="modelSelect2" class="aui-select aui-select-sm select2" data-placeholder="{{ __('Rechercher un modèle...') }}">
                    @foreach($catalog as $pkg)
                        <optgroup label="{{ $pkg['name'] }}">
                            @foreach($pkg['models'] as $m)
                                <option value="{{ $m['id'] }}" @selected(($initialWorkspace['model']['id'] ?? null) == $m['id'])>
                                    {{ $m['name'] }} ({{ $m['generation_mode'] }} · {{ $pkg['name'] }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <span class="aui-badge gapp-hdr-ctrl px-2.5"
                  :class="$store.gappStudio.canExecuteCli ? 'aui-badge-success' : 'aui-badge-neutral'">
                <i class="fas fa-terminal mr-1"></i>env={{ $appEnv }} · {{ $canExecuteCli ? __('CLI actif') : __('Lecture seule') }}
            </span>

            <span class="aui-badge aui-badge-info gapp-hdr-ctrl px-2.5">
                <i class="fas fa-file-code mr-1"></i>YAML SSOT
            </span>

            <button type="button"
                    class="aui-btn aui-btn-sm gapp-hdr-ctrl"
                    :class="$store.gappStudio.pendingTotalCount > 0 ? 'aui-btn-warning' : 'aui-btn-secondary'"
                    @click="$store.gappStudio.openPendingDrawer()"
                    title="{{ __('Afficher les directives modifiées et non encore générées') }}">
                <i class="fas" :class="$store.gappStudio.pendingTotalCount > 0 ? 'fa-history' : 'fa-check-circle'"></i>
                <span x-text="$store.gappStudio.pendingTotalCount > 0 ? ('Non générées (' + $store.gappStudio.pendingTotalCount + ')') : '{{ __('Synchronisé') }}'"></span>
            </button>

            <button type="button"
                    class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl"
                    @click="$store.gappStudio.openProjectMetaModal()"
                    title="{{ __('Directives globales du projet (gapp/project.yaml)') }}">
                <i class="fas fa-globe"></i>
                <span>{{ __('Projet') }}</span>
            </button>

            <button type="button"
                    class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl"
                    @click="$store.gappStudio.requestCli('sync')"
                    :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning"
                    title="{{ __('Introspecter MySQL et mettre à jour gapp/schemas/ sans toucher gapp/entities/ (gapp sync .)') }}">
                <i class="fas fa-sync-alt"></i>
                <span>{{ __('Synchroniser schéma SQL') }}</span>
            </button>

            <div class="relative inline-flex items-center" x-data="{ genMenuOpen: false }" @click.outside="genMenuOpen = false">
                <button type="button"
                        class="aui-btn aui-btn-sm gapp-hdr-ctrl rounded-r-none"
                        :class="$store.gappStudio.isModelDirty($store.gappStudio.currentModel?.id) ? 'aui-btn-success' : 'aui-btn-primary'"
                        @click="$store.gappStudio.requestCli('make:crud')"
                        :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning || !$store.gappStudio.currentModel"
                        :title="$store.gappStudio.canExecuteCli ? '{{ __('Exécuter gapp make:crud sur cette entité') }}' : '{{ __('Exécution CLI réservée aux rôles root ou gapp') }}'">
                    <i class="fas fa-bolt"></i>
                    <span x-text="$store.gappStudio.currentModel ? ('Générer ' + $store.gappStudio.currentModel.name) : '{{ __('Générer') }}'"></span>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-primary aui-btn-sm gapp-hdr-ctrl rounded-l-none border-l border-white/25 px-2"
                        @click="genMenuOpen = !genMenuOpen"
                        :aria-expanded="genMenuOpen ? 'true' : 'false'"
                        :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning"
                        aria-label="{{ __('Actions de génération') }}">
                    <i class="fas fa-chevron-down text-[10px]"></i>
                </button>

                <div x-show="genMenuOpen"
                     x-cloak
                     x-transition.opacity.duration.120ms
                     class="absolute right-0 top-full z-40 mt-1.5 w-64 overflow-hidden rounded-lg border py-1"
                     style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-md);">
                    <button type="button"
                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                            style="color: var(--aui-text);"
                            @click="genMenuOpen = false; $store.gappStudio.requestCli('make:crud')">
                        <i class="fas fa-bolt" style="color: var(--aui-brand);"></i>
                        <span>{{ __('Générer le modèle actif (make:crud)') }}</span>
                    </button>
                    <button type="button"
                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                            style="color: var(--aui-text);"
                            @click="genMenuOpen = false; $store.gappStudio.openBatchModal()">
                        <i class="fas fa-layer-group" style="color: var(--aui-status-info-text);"></i>
                        <span>{{ __('Générer plusieurs modèles (Batch)...') }}</span>
                    </button>
                    <div class="my-1 border-t" style="border-color: var(--aui-border);"></div>
                    <button type="button"
                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                            style="color: var(--aui-text);"
                            @click="genMenuOpen = false; $store.gappStudio.requestCli('sync')">
                        <i class="fas fa-sync-alt" style="color: var(--aui-text-muted);"></i>
                        <span>{{ __('Synchroniser schéma SQL (gapp sync)') }}</span>
                    </button>
                </div>
            </div>

            <button type="button" class="aui-btn aui-btn-soft aui-btn-sm gapp-hdr-ctrl" @click="$store.gappStudio.openGuide()">
                <i class="fas fa-book"></i>
                <span>{{ __('Guide') }}</span>
            </button>
            @if(\Illuminate\Support\Facades\Route::has('catalogueDirectives.index'))
                <a href="{{ route('catalogueDirectives.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl">
                    <i class="fas fa-book-open"></i>
                    <span>{{ __('Catalogue Directives') }}</span>
                </a>
            @endif
            @if(\Illuminate\Support\Facades\Route::has('gappEntities.index'))
                <a href="{{ route('gappEntities.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm gapp-hdr-ctrl">
                    <i class="fas fa-cubes"></i>
                    <span>{{ __('Entités Gapp') }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Layout 2 colonnes Explorateur + Workspace --}}
    <div class="gapp-studio-layout">
        <div class="gapp-studio-explorer-col" x-show="$store.gappStudio.explorerOpen">
            @include('PkgGapp::gappStudio._explorer')
        </div>

        <div class="gapp-studio-workspace-col">
            @include('PkgGapp::gappStudio._workspace')
        </div>
    </div>

    {{-- Tiroir latéral Guide MetaData (téléporté dans body) --}}
    <template x-teleport="body">
        <div x-show="$store.gappStudio.drawerOpen"
             x-cloak
             class="fixed inset-0"
             :class="$store.gappStudio.drawerOpen ? 'pointer-events-auto' : 'pointer-events-none'"
             :style="{ zIndex: 1045 }">
            <div x-show="$store.gappStudio.drawerOpen"
                 x-transition.opacity.duration.150ms
                 @click="$store.gappStudio.closeDrawer()"
                 class="fixed inset-0"
                 style="background-color: var(--aui-backdrop);"></div>

            <aside x-show="$store.gappStudio.drawerOpen"
                   x-transition:enter="transform transition ease-out duration-200"
                   x-transition:enter-start="translate-x-full"
                   x-transition:enter-end="translate-x-0"
                   x-transition:leave="transform transition ease-in duration-150"
                   x-transition:leave-start="translate-x-0"
                   x-transition:leave-end="translate-x-full"
                   class="fixed inset-y-0 right-0 flex w-full max-w-md flex-col border-l"
                   style="background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);"
                   aria-label="{{ __('Guide Directives') }}">
                @include('PkgGapp::gappStudio._inspector')
            </aside>
        </div>
    </template>

    {{-- Tiroir latéral Directives Modifiées Non Générées (téléporté dans body) --}}
    <template x-teleport="body">
        <div x-show="$store.gappStudio.pendingDrawerOpen"
             x-cloak
             class="fixed inset-0"
             :class="$store.gappStudio.pendingDrawerOpen ? 'pointer-events-auto' : 'pointer-events-none'"
             :style="{ zIndex: 1046 }">
            <div x-show="$store.gappStudio.pendingDrawerOpen"
                 x-transition.opacity.duration.150ms
                 @click="$store.gappStudio.closePendingDrawer()"
                 class="fixed inset-0"
                 style="background-color: var(--aui-backdrop);"></div>

            <aside x-show="$store.gappStudio.pendingDrawerOpen"
                   x-transition:enter="transform transition ease-out duration-200"
                   x-transition:enter-start="translate-x-full"
                   x-transition:enter-end="translate-x-0"
                   x-transition:leave="transform transition ease-in duration-150"
                   x-transition:leave-start="translate-x-0"
                   x-transition:leave-end="translate-x-full"
                   class="fixed inset-y-0 right-0 flex w-full max-w-lg flex-col border-l"
                   style="background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);"
                   aria-label="{{ __('Directives modifiées non générées') }}">
                @include('PkgGapp::gappStudio._pending_drawer')
            </aside>
        </div>
    </template>

    @include('PkgGapp::gappStudio._meta_modal')
    @include('PkgGapp::gappStudio._cli_dock')
</div>
@endsection
