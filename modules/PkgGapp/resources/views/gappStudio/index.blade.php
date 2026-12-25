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
    .gapp-studio-grid {
        display: grid;
        grid-template-columns: 270px minmax(0, 1fr) 330px;
        gap: 0.75rem;
        align-items: start;
    }
    @media (max-width: 1199.98px) {
        .gapp-studio-grid { grid-template-columns: 240px minmax(0, 1fr); }
        .gapp-studio-inspector { grid-column: 1 / -1; }
    }
    @media (max-width: 767.98px) {
        .gapp-studio-grid { grid-template-columns: 1fr; }
    }
    .gapp-studio-scroll {
        max-height: calc(100vh - 235px);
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
        min-height: 96px;
        max-height: 160px;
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
</style>

<div id="gapp-studio-app" x-data='gappStudio(@json($studioConfig))' x-cloak>
    <div class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h1 class="m-0 text-dark" style="font-size: 1.35rem;">
                        <i class="fas fa-cubes text-info mr-2"></i>{{ __('Gapp Studio') }}
                        <small class="text-muted font-weight-normal" style="font-size: 0.85rem;">— {{ __('Pilotage unifié Package ➔ Modèle') }}</small>
                    </h1>
                </div>
                <div class="d-flex align-items-center mt-2 mt-sm-0" style="gap: 0.5rem;">
                    <span class="badge" :class="canExecuteCli ? 'badge-success' : 'badge-secondary'">
                        <i class="fas fa-terminal mr-1"></i>env={{ $appEnv }} · {{ $canExecuteCli ? __('CLI actif') : __('Lecture seule') }}
                    </span>
                    <span class="badge" :class="hasPendingExport ? 'badge-warning' : 'badge-success'"
                          x-text="hasPendingExport ? '{{ __('Modifications non exportées') }}' : 'SYNCED'"></span>
                    <a href="{{ route('eModels.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-table mr-1"></i>{{ __('CRUD EModels') }}
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-info" @click="requestCli('meta:status')" :disabled="!canExecuteCli || cliRunning">
                        <i class="fas fa-sync-alt mr-1"></i>{{ __('meta:status') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <section class="content pb-4">
        <div class="container-fluid">
            <div class="gapp-studio-grid">
                @include('PkgGapp::gappStudio._explorer')
                @include('PkgGapp::gappStudio._workspace')
                @include('PkgGapp::gappStudio._inspector')
            </div>
        </div>
    </section>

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
