@extends('layouts.admin-v3')

@section('title', __('Gapp Studio — PkgGapp'))

@section('content')
@php
    $studioConfig = [
        'catalog' => $catalog,
        'initialWorkspace' => $initialWorkspace,
        'metadataGuides' => $metadataGuides,
        'canExecuteCli' => $canExecuteCli,
        'appEnv' => $appEnv,
        'allowedGenerationModes' => $allowedGenerationModes,
        'urls' => [
            'workspace' => route('gappStudio.workspace', ['id' => ':id']),
            'toggleMetadata' => route('gappStudio.toggleMetadata'),
            'reorderField' => route('gappStudio.reorderField'),
            'runCommand' => route('gappStudio.runCommand'),
        ],
    ];
@endphp

<style>
    .gapp-studio-layout {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }
    .gapp-studio-explorer-col {
        width: 230px;
        flex: 0 0 230px;
    }
    .gapp-studio-workspace-col {
        flex: 1 1 auto;
        min-width: 0;
    }
    @media (max-width: 991.98px) {
        .gapp-studio-layout {
            flex-direction: column;
        }
        .gapp-studio-explorer-col {
            width: 100%;
            flex: 0 0 auto;
        }
    }
    .gapp-studio-scroll {
        max-height: calc(100vh - 220px);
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
    .gapp-studio-console {
        background: #0f172a;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        line-height: 1.45;
        border-radius: 0.25rem;
        padding: 0.6rem 0.75rem;
        min-height: 90px;
        max-height: 180px;
        overflow-y: auto;
        white-space: pre-wrap;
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
        width: 360px;
        max-width: 92vw;
        background: #ffffff;
        z-index: 1045;
        box-shadow: -4px 0 20px rgba(15, 23, 42, 0.16);
        display: flex;
        flex-direction: column;
    }
    .gapp-guide-drawer-body {
        flex: 1 1 auto;
        overflow-y: auto;
    }
</style>

<div id="gapp-studio-app"
     x-data='gappStudio(@json($studioConfig))'
     @keydown.escape.window="closeGuide()"
     x-cloak>
    <div class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                    <button type="button"
                            class="btn btn-sm btn-outline-info"
                            @click="toggleExplorer()"
                            :title="explorerOpen ? '{{ __('Masquer l\'explorateur (mode 100 %)') }}' : '{{ __('Afficher l\'explorateur Packages') }}'">
                        <i class="fas" :class="explorerOpen ? 'fa-angle-double-left' : 'fa-folder-tree'"></i>
                        <span class="ml-1 d-none d-sm-inline" x-text="explorerOpen ? '{{ __('Focus 100 %') }}' : '{{ __('Packages') }}'"></span>
                    </button>

                    <h1 class="m-0 text-dark" style="font-size: 1.25rem;">
                        <i class="fas fa-cubes text-info mr-1"></i>{{ __('Gapp Studio') }}
                    </h1>

                    <div x-show="!explorerOpen" class="ml-1">
                        <select class="form-control form-control-sm"
                                style="min-width: 220px;"
                                :value="selectedModelId"
                                @change="selectModel($event.target.value)">
                            <template x-for="pkg in catalog" :key="'sel-' + pkg.id">
                                <optgroup :label="pkg.name">
                                    <template x-for="m in pkg.models" :key="'opt-' + m.id">
                                        <option :value="m.id" x-text="m.name + ' (' + m.gapp_mode + ')'"></option>
                                    </template>
                                </optgroup>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                    <span class="badge" :class="canExecuteCli ? 'badge-success' : 'badge-secondary'">
                        <i class="fas fa-terminal mr-1"></i>env={{ $appEnv }} · {{ $canExecuteCli ? __('CLI actif') : __('Lecture seule') }}
                    </span>
                    <span class="badge" :class="hasPendingExport ? 'badge-warning' : 'badge-success'"
                          x-text="hasPendingExport ? '{{ __('Modifications non exportées') }}' : 'SYNCED'"></span>
                    <button type="button" class="btn btn-sm btn-outline-info" @click="openGuide()">
                        <i class="fas fa-book mr-1"></i>{{ __('Guide MetaData') }}
                    </button>
                    <button type="button" class="btn btn-sm" :class="consoleOpen ? 'btn-dark' : 'btn-outline-secondary'" @click="consoleOpen = !consoleOpen">
                        <i class="fas fa-terminal mr-1"></i>{{ __('Console') }}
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

    <div class="gapp-guide-backdrop" x-show="guideDrawerOpen" @click="closeGuide()"></div>
    <aside class="gapp-guide-drawer" x-show="guideDrawerOpen" aria-label="{{ __('Inspecteur Guide MetaData') }}">
        @include('PkgGapp::gappStudio._inspector')
    </aside>

    <div class="modal fade" id="gapp-studio-custom-warn-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning py-2">
                    <h6 class="modal-title font-weight-bold mb-0">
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
                    <button type="button" class="btn btn-sm btn-warning font-weight-bold" @click="confirmPendingCli()">
                        {{ __('Confirmer gapp make:crud') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
