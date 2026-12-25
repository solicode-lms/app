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
    #gapp-studio-app {
        padding-bottom: 64px;
    }
    .gapp-studio-layout {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }
    .gapp-studio-explorer-col {
        width: 240px;
        flex: 0 0 240px;
    }
    .gapp-studio-workspace-col {
        flex: 1 1 auto;
        min-width: 0;
    }
    @media (max-width: 991.98px) {
        .gapp-studio-layout { flex-direction: column; }
        .gapp-studio-explorer-col { width: 100%; flex: 0 0 auto; }
    }
    .gapp-studio-scroll {
        max-height: calc(100vh - 260px);
        overflow-y: auto;
    }
    .gapp-studio-model-item {
        cursor: pointer;
        border-left: 3px solid transparent;
        transition: background-color 0.12s ease;
    }
    .gapp-studio-model-item:hover { background-color: #f8fafc; }
    .gapp-studio-model-item.is-active {
        background-color: #e8f4fd;
        border-left-color: #17a2b8;
        font-weight: 600;
    }
    .gapp-dnd-row {
        transition: background-color 0.1s ease;
    }
    .gapp-dnd-row.is-dragging {
        opacity: 0.45;
        background-color: #f1f5f9;
    }
    .gapp-dnd-row.is-drag-over {
        border-top: 2px solid #007bff !important;
        background-color: #eff6ff;
    }
    .gapp-genmode-card {
        cursor: pointer;
        border: 1px solid #dee2e6;
        border-radius: 0.35rem;
        padding: 0.55rem 0.75rem;
    }
    .gapp-genmode-card.is-active {
        border-color: #17a2b8;
        background-color: #eef9fc;
    }
    .gapp-guide-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.28);
        z-index: 1040;
    }
    .gapp-guide-drawer {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: 500px;
        max-width: 94vw;
        background: #ffffff;
        z-index: 1045;
        box-shadow: -4px 0 24px rgba(15, 23, 42, 0.18);
        display: flex;
        flex-direction: column;
    }
    .gapp-guide-drawer-body {
        flex: 1 1 auto;
        overflow-y: auto;
    }
    .gapp-studio-dock {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 1035;
        background: #0f172a;
        color: #e2e8f0;
        border-top: 2px solid #1e293b;
        box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.25);
        transition: left 0.3s ease-in-out;
    }
    @media (min-width: 768px) {
        body:not(.sidebar-collapse) .gapp-studio-dock { left: 250px; }
        body.sidebar-collapse .gapp-studio-dock { left: 4.6rem; }
    }
    .gapp-console-resizer {
        height: 6px;
        cursor: ns-resize;
        background: #1e293b;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .gapp-console-resizer:hover {
        background: #334155;
    }
    .gapp-console-resizer-bar {
        width: 44px;
        height: 2px;
        background: #64748b;
        border-radius: 2px;
    }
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
    .gapp-studio-header-select .select2-container--bootstrap4 .select2-selection--single {
        height: calc(1.8125rem + 2px);
        font-size: 0.875rem;
    }
</style>

<div id="gapp-studio-app"
     x-data='gappStudio(@json($studioConfig))'
     @keydown.escape.window="closeDrawer()"
     x-cloak>
    <div class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                    <button type="button"
                            class="btn btn-sm btn-outline-info"
                            @click="toggleExplorer()"
                            :title="explorerOpen ? '{{ __('Masquer l\'explorateur') }}' : '{{ __('Afficher l\'explorateur') }}'">
                        <i class="fas" :class="explorerOpen ? 'fa-angle-double-left' : 'fa-folder-open'"></i>
                        <span class="ml-1 d-none d-sm-inline" x-text="explorerOpen ? '{{ __('Focus 100 %') }}' : '{{ __('Packages') }}'"></span>
                    </button>

                    <h1 class="m-0 text-dark" style="font-size: 1.2rem;">
                        <i class="fas fa-cubes text-info mr-1"></i>{{ __('Gapp Studio') }}
                    </h1>

                    <div class="gapp-studio-header-select ml-1" wire:ignore>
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
                    <span class="badge" :class="canExecuteCli ? 'badge-success' : 'badge-secondary'">
                        <i class="fas fa-terminal mr-1"></i>env={{ $appEnv }} · {{ $canExecuteCli ? __('CLI actif') : __('Lecture seule') }}
                    </span>

                    <span class="badge"
                          :class="dirtyCount > 0 ? 'badge-warning text-dark' : 'badge-success'"
                          x-text="dirtyCount > 0 ? ('Modifiés (' + dirtyCount + ')') : 'SYNCED'"></span>

                    <button type="button"
                            class="btn btn-sm"
                            :class="dirtyCount > 0 ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-secondary'"
                            @click="requestCli('meta:export')"
                            :disabled="!canExecuteCli || cliRunning || dirtyCount === 0"
                            title="{{ __('Exporter les métadonnées vers db_schemas/*.json (gapp meta:export .)') }}">
                        <i class="fas fa-file-export mr-1"></i>
                        <span x-text="dirtyCount > 0 ? ('Exporter (' + dirtyCount + ')') : 'Exporter'"></span>
                    </button>

                    <div class="btn-group">
                        <button type="button"
                                class="btn btn-sm btn-primary text-white font-weight-bold"
                                @click="requestCli('make:crud')"
                                :disabled="!canExecuteCli || cliRunning || !currentModel">
                            <i class="fas fa-bolt mr-1"></i>
                            <span x-text="currentModel ? ('Générer ' + currentModel.name) : '{{ __('Générer') }}'"></span>
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-primary text-white dropdown-toggle dropdown-toggle-split"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                :disabled="!canExecuteCli || cliRunning">
                            <span class="sr-only">{{ __('Actions de génération') }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right small">
                            <a class="dropdown-item" href="#" @click.prevent="requestCli('make:crud')">
                                <i class="fas fa-bolt text-primary mr-2"></i>{{ __('Générer le modèle actif (make:crud)') }}
                            </a>
                            <a class="dropdown-item" href="#" @click.prevent="openBatchModal()">
                                <i class="fas fa-layer-group text-info mr-2"></i>{{ __('Générer plusieurs modèles (Batch)...') }}
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="#" @click.prevent="requestCli('meta:status')">
                                <i class="fas fa-sync-alt text-secondary mr-2"></i>{{ __('Vérifier l\'état Git/BDD (meta:status)') }}
                            </a>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-info" @click="openGuide()">
                        <i class="fas fa-book mr-1"></i>{{ __('Guide') }}
                    </button>
                    <a href="{{ route('eModels.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-table mr-1"></i>{{ __('CRUD EModels') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content pb-4">
        <div class="container-fluid">
            <div class="gapp-studio-layout">
                <div class="gapp-studio-explorer-col" x-show="explorerOpen">
                    @include('PkgGapp::gappStudio._explorer')
                </div>

                <div class="gapp-studio-workspace-col">
                    @include('PkgGapp::gappStudio._workspace')
                </div>
            </div>
        </div>
    </section>

    <div class="gapp-guide-backdrop" x-show="drawerOpen" @click="closeDrawer()"></div>
    <aside class="gapp-guide-drawer" x-show="drawerOpen" aria-label="{{ __('Inspecteur Champ et Guide MetaData') }}">
        @include('PkgGapp::gappStudio._inspector')
    </aside>

    @include('PkgGapp::gappStudio._meta_modal')
    @include('PkgGapp::gappStudio._batch_generate_modal')
    @include('PkgGapp::gappStudio._field_modal')

    <div class="modal fade" id="gapp-studio-custom-warn-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning py-2">
                    <h6 class="modal-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-exclamation-triangle mr-2"></i>{{ __('Personnalisations détectées avant régénération') }}
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body small">
                    <p class="mb-2">
                        {{ __('Le modèle') }} <strong x-text="currentModel?.name || ''"></strong>
                        {{ __('possède des fichiers personnalisés ou Base* déverrouillés :') }}
                    </p>
                    <ul class="mb-2 pl-3">
                        <template x-for="f in [...(currentAudit.affichage_files || []), ...(currentAudit.traitement_files || []), ...(currentAudit.unlocked_base_files || [])]" :key="f">
                            <li><code x-text="f"></code></li>
                        </template>
                    </ul>
                    <p class="text-muted mb-0">{{ __('Confirmez-vous le lancement de gapp make:crud ?') }}</p>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold" @click="confirmPendingCli()">
                        {{ __('Confirmer make:crud') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Console CLI persistante ancrée en bas de page et redimensionnable -->
    <div class="gapp-studio-dock">
        <div class="gapp-console-resizer"
             x-show="consoleOpen"
             @mousedown.prevent="startConsoleResize($event)"
             title="{{ __('Glisser pour ajuster la hauteur de la console') }}">
            <div class="gapp-console-resizer-bar"></div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between px-3 py-1" style="min-height: 38px; gap: 0.4rem;">
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <button type="button"
                        class="btn btn-xs"
                        :class="consoleOpen ? 'btn-info text-white' : 'btn-outline-light'"
                        @click="consoleOpen = !consoleOpen">
                    <i class="fas fa-terminal mr-1"></i>{{ __('Console CLI') }}
                    <i class="fas ml-1" :class="consoleOpen ? 'fa-chevron-down' : 'fa-chevron-up'"></i>
                </button>
                <span class="small text-light" x-show="cliRunning">
                    <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Exécution CLI en cours...') }}
                </span>
                <span class="small text-muted d-none d-md-inline" x-show="!cliRunning && dirtyCount > 0">
                    <i class="fas fa-info-circle text-warning mr-1"></i>
                    <span x-text="dirtyCount + ' modèle(s) modifié(s) en base — cliquez Exporter ou Générer.'"></span>
                </span>
            </div>

            <div class="d-flex align-items-center" style="gap: 0.3rem;">
                <div class="btn-group btn-group-xs mr-1" x-show="consoleOpen">
                    <button type="button" class="btn btn-xs btn-outline-light" @click="setConsoleHeight(180)">S</button>
                    <button type="button" class="btn btn-xs btn-outline-light" @click="setConsoleHeight(300)">M</button>
                    <button type="button" class="btn btn-xs btn-outline-light" @click="setConsoleHeight(440)">L</button>
                </div>
                <button type="button"
                        class="btn btn-xs btn-outline-info"
                        @click="requestCli('meta:status')"
                        :disabled="!canExecuteCli || cliRunning">
                    <i class="fas fa-sync-alt mr-1"></i>meta:status
                </button>
                <button type="button" class="btn btn-xs btn-outline-light" x-show="consoleOpen" @click="cliLogs = ''">
                    {{ __('Vider') }}
                </button>
                <button type="button" class="btn btn-xs btn-outline-light" x-show="consoleOpen" @click="consoleOpen = false">
                    <i class="fas fa-times mr-1"></i>{{ __('Masquer') }}
                </button>
            </div>
        </div>

        <div class="gapp-studio-console-body"
             x-show="consoleOpen"
             x-ref="cliConsole"
             :style="'height:' + consoleHeight + 'px'"
             x-text="cliLogs"></div>
    </div>
</div>
@endsection
