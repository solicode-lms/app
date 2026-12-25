@extends('layouts.admin-v3')

@section('title', __('Gapp Studio — PkgGapp'))

@section('content')
@php
    $studioConfig = [
        'catalog' => $catalog,
        'initialWorkspace' => $initialWorkspace,
        'definitionsCatalog' => $definitionsCatalog,
        'uiTabsConfig' => $uiTabsConfig,
        'metadataGuides' => $metadataGuides,
        'canExecuteCli' => $canExecuteCli,
        'appEnv' => $appEnv,
        'allowedGenerationModes' => $allowedGenerationModes,
        'fieldTypes' => $fieldTypes,
        'urls' => [
            'workspace' => route('gappStudio.workspace', ['id' => ':id']),
            'toggleMetadata' => route('gappStudio.toggleMetadata'),
            'deleteMetadata' => route('gappStudio.deleteMetadata', ['id' => ':id']),
            'saveEntity' => route('gappStudio.saveEntity', ['id' => ':id']),
            'saveField' => route('gappStudio.saveField', ['id' => ':id']),
            'createField' => route('gappStudio.createField', ['modelId' => ':modelId']),
            'reorderField' => route('gappStudio.reorderField'),
            'runCommand' => route('gappStudio.runCommand'),
            'runBatch' => route('gappStudio.runBatch'),
        ],
    ];
@endphp

<style>
    #gapp-studio-app { padding-bottom: 64px; }
    .gapp-studio-layout { display: flex; align-items: flex-start; gap: 0.75rem; }
    .gapp-studio-explorer-col { width: 240px; flex: 0 0 240px; }
    .gapp-studio-workspace-col { flex: 1 1 auto; min-width: 0; }
    @media (max-width: 991.98px) {
        .gapp-studio-layout { flex-direction: column; }
        .gapp-studio-explorer-col { width: 100%; flex: 0 0 auto; }
    }
    .gapp-studio-scroll { max-height: calc(100vh - 260px); overflow-y: auto; }
    .gapp-studio-model-item { cursor: pointer; border-left: 3px solid transparent; transition: background-color 0.12s ease; }
    .gapp-studio-model-item:hover { background-color: #f8fafc; }
    .gapp-studio-model-item.is-active { background-color: #e8f4fd; border-left-color: #17a2b8; font-weight: 600; }
    .gapp-dnd-row { transition: background-color 0.1s ease; }
    .gapp-dnd-row.is-dragging { opacity: 0.45; background-color: #f1f5f9; }
    .gapp-dnd-row.is-drag-over { border-top: 2px solid #007bff !important; background-color: #eff6ff; }
    .gapp-genmode-card { cursor: pointer; border: 1px solid #dee2e6; border-radius: 0.35rem; padding: 0.55rem 0.75rem; }
    .gapp-genmode-card.is-active { border-color: #17a2b8; background-color: #eef9fc; }

    /* Hauteur uniforme des contrôles de Header (32px strict) */
    .gapp-hdr-ctrl {
        height: 32px !important;
        min-height: 32px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        font-size: 0.82rem !important;
        line-height: 1.2 !important;
    }
    .gapp-hdr-select .select2-container--bootstrap4 .select2-selection--single {
        height: 32px !important;
        min-height: 32px !important;
        display: flex !important;
        align-items: center !important;
        font-size: 0.82rem !important;
    }
    .gapp-hdr-select .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered { line-height: 30px !important; }
    .gapp-hdr-select .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow { height: 30px !important; }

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

    /* Modale Plein Ecran & Scroll interne */
    .gapp-modal-fullscreen { width: 100vw !important; max-width: 100vw !important; height: 100vh !important; margin: 0 !important; }
    .gapp-modal-fullscreen .modal-content { height: 100vh !important; max-height: 100vh !important; border: 0 !important; border-radius: 0 !important; }
    .gapp-modal-fullscreen .modal-body { flex: 1 1 auto !important; overflow: hidden !important; }
    .gapp-modal-scroll-col { max-height: 62vh; overflow-y: auto; }
    .gapp-modal-fullscreen .gapp-modal-scroll-col { max-height: calc(100vh - 185px) !important; height: calc(100vh - 185px) !important; }

    /* Tiroir rapide Guide */
    .gapp-guide-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.28); z-index: 1040; }
    .gapp-guide-drawer {
        position: fixed; top: 0; right: 0; height: 100vh; width: 420px; max-width: 92vw;
        background: #ffffff; z-index: 1045; box-shadow: -4px 0 24px rgba(15, 23, 42, 0.18);
        display: flex; flex-direction: column;
    }
    .gapp-guide-drawer-body { flex: 1 1 auto; overflow-y: auto; }

    /* Console dockée persistante */
    .gapp-studio-dock {
        position: fixed; bottom: 0; left: 0; right: 0; z-index: 1035;
        background: #0f172a; color: #e2e8f0; border-top: 2px solid #1e293b;
        box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.25); transition: left 0.3s ease-in-out;
    }
    @media (min-width: 768px) {
        body:not(.sidebar-collapse) .gapp-studio-dock { left: 250px; }
        body.sidebar-collapse .gapp-studio-dock { left: 4.6rem; }
    }
    .gapp-console-resizer { height: 6px; cursor: ns-resize; background: #1e293b; display: flex; align-items: center; justify-content: center; }
    .gapp-console-resizer:hover { background: #334155; }
    .gapp-console-resizer-bar { width: 44px; height: 2px; background: #64748b; border-radius: 2px; }
    .gapp-studio-console-body {
        background: #020617; color: #e2e8f0; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.76rem; line-height: 1.48; padding: 0.65rem 0.9rem; overflow-y: auto; white-space: pre-wrap;
    }
</style>

<div id="gapp-studio-app"
     x-data='gappStudioShell(@json($studioConfig))'
     @keydown.escape.window="$store.gappStudio.closeDrawer()"
     x-cloak>
    <div class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                <div class="d-flex flex-wrap align-items-center" style="gap: 0.45rem;">
                    <button type="button"
                            class="btn btn-sm btn-outline-info gapp-hdr-ctrl"
                            @click="$store.gappStudio.toggleExplorer()"
                            :title="$store.gappStudio.explorerOpen ? '{{ __('Masquer l\'explorateur') }}' : '{{ __('Afficher l\'explorateur') }}'">
                        <i class="fas" :class="$store.gappStudio.explorerOpen ? 'fa-angle-double-left' : 'fa-folder-open'"></i>
                        <span class="ml-1 d-none d-sm-inline" x-text="$store.gappStudio.explorerOpen ? '{{ __('Focus 100 %') }}' : '{{ __('Packages') }}'"></span>
                    </button>

                    <h1 class="m-0 text-dark d-inline-flex align-items-center gapp-hdr-ctrl" style="font-size: 1.15rem !important;">
                        <i class="fas fa-cubes text-info mr-1"></i>{{ __('Gapp Studio') }}
                    </h1>

                    <div class="gapp-hdr-select" wire:ignore>
                        <select x-ref="modelSelect2" class="form-control form-control-sm" style="width: 260px;">
                            @foreach($catalog as $pkg)
                                <optgroup label="{{ $pkg['name'] }}">
                                    @foreach($pkg['models'] as $m)
                                        <option value="{{ $m['id'] }}" @selected(($initialWorkspace['model']['id'] ?? null) == $m['id'])>
                                            {{ $m['name'] }} ({{ $m['gapp_mode'] }} · {{ $pkg['name'] }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                    <span class="badge gapp-hdr-ctrl px-2"
                          :class="$store.gappStudio.canExecuteCli ? 'badge-success' : 'badge-secondary'">
                        <i class="fas fa-terminal mr-1"></i>env={{ $appEnv }} · {{ $canExecuteCli ? __('CLI actif') : __('Lecture seule') }}
                    </span>

                    <span class="badge gapp-hdr-ctrl px-2"
                          :class="$store.gappStudio.dirtyCount > 0 ? 'badge-warning text-dark' : 'badge-success'"
                          x-text="$store.gappStudio.dirtyCount > 0 ? ('Modifiés (' + $store.gappStudio.dirtyCount + ')') : 'SYNCED'"></span>

                    <button type="button"
                            class="btn btn-sm gapp-hdr-ctrl"
                            :class="$store.gappStudio.dirtyCount > 0 ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-secondary'"
                            @click="$store.gappStudio.requestCli('meta:export')"
                            :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning || $store.gappStudio.dirtyCount === 0"
                            title="{{ __('Exporter les métadonnées vers db_schemas/*.json (gapp meta:export .)') }}">
                        <i class="fas fa-file-export mr-1"></i>
                        <span x-text="$store.gappStudio.dirtyCount > 0 ? ('Exporter (' + $store.gappStudio.dirtyCount + ')') : 'Exporter'"></span>
                    </button>

                    <div class="btn-group">
                        <button type="button"
                                class="btn btn-sm btn-primary text-white font-weight-bold gapp-hdr-ctrl"
                                @click="$store.gappStudio.requestCli('make:crud')"
                                :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning || !$store.gappStudio.currentModel">
                            <i class="fas fa-bolt mr-1"></i>
                            <span x-text="$store.gappStudio.currentModel ? ('Générer ' + $store.gappStudio.currentModel.name) : '{{ __('Générer') }}'"></span>
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-primary text-white dropdown-toggle dropdown-toggle-split gapp-hdr-ctrl"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                :disabled="!$store.gappStudio.canExecuteCli || $store.gappStudio.cliRunning">
                            <span class="sr-only">{{ __('Actions de génération') }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right small">
                            <a class="dropdown-item" href="#" @click.prevent="$store.gappStudio.requestCli('make:crud')">
                                <i class="fas fa-bolt text-primary mr-2"></i>{{ __('Générer le modèle actif (make:crud)') }}
                            </a>
                            <a class="dropdown-item" href="#" @click.prevent="$store.gappStudio.openBatchModal()">
                                <i class="fas fa-layer-group text-info mr-2"></i>{{ __('Générer plusieurs modèles (Batch)...') }}
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="#" @click.prevent="$store.gappStudio.requestCli('meta:status')">
                                <i class="fas fa-sync-alt text-secondary mr-2"></i>{{ __('Vérifier l\'état Git/BDD (meta:status)') }}
                            </a>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-info gapp-hdr-ctrl" @click="$store.gappStudio.openGuide()">
                        <i class="fas fa-book mr-1"></i>{{ __('Guide') }}
                    </button>
                    <a href="{{ route('eModels.index') }}" class="btn btn-sm btn-outline-secondary gapp-hdr-ctrl">
                        <i class="fas fa-table mr-1"></i>{{ __('CRUD EModels') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content pb-4">
        <div class="container-fluid">
            <div class="gapp-studio-layout">
                <div class="gapp-studio-explorer-col" x-show="$store.gappStudio.explorerOpen">
                    @include('PkgGapp::gappStudio._explorer')
                </div>

                <div class="gapp-studio-workspace-col">
                    @include('PkgGapp::gappStudio._workspace')
                </div>
            </div>
        </div>
    </section>

    <div class="gapp-guide-backdrop" x-show="$store.gappStudio.drawerOpen" @click="$store.gappStudio.closeDrawer()"></div>
    <aside class="gapp-guide-drawer" x-show="$store.gappStudio.drawerOpen" aria-label="{{ __('Guide MetaData') }}">
        @include('PkgGapp::gappStudio._inspector')
    </aside>

    @include('PkgGapp::gappStudio._meta_modal')
    @include('PkgGapp::gappStudio._cli_dock')
</div>
@endsection
