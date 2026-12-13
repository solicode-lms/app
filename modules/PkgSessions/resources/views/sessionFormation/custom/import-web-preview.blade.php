@extends('layouts.admin-v3')

@section('title', __('Prévisualisation Import Web') . ' - ' . $preview['niveau'])

@section('content')
@php
    $summary = $preview['summary'];
    $csvErrors = $preview['errors'] ?? [];
    $hasErrors = count($csvErrors) > 0;
    $hasChanges = ($summary['to_add'] + $summary['to_update'] + $summary['to_delete']) > 0;
    $defaultTab = $summary['to_add'] > 0
        ? 'add'
        : ($summary['to_update'] > 0 ? 'update' : ($summary['to_delete'] > 0 || $summary['blocked_sessions'] > 0 ? 'delete' : 'add'));

    $alpinePayload = [
        'activeTab' => $defaultTab,
        'search' => '',
        'submitting' => false,
        'toAdd' => $preview['to_add'],
        'toUpdate' => $preview['to_update'],
        'toDelete' => $preview['to_delete'],
    ];
@endphp

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-8">
                <h1 class="m-0">
                    <i class="fas fa-cloud-download-alt text-primary mr-2"></i>
                    {{ __('Importation Web') }} —
                    <span class="badge badge-primary">{{ $preview['source']['label'] ?? $preview['niveau'] }}</span>
                    <span class="badge badge-info ml-1">{{ $preview['filiere']->code }}</span>
                </h1>
                <p class="text-muted small mb-0 mt-1">
                    <i class="fas fa-link mr-1"></i>
                    <a href="{{ $preview['source']['base_url'] }}" target="_blank" rel="noopener">{{ $preview['source']['base_url'] }}</a>
                </p>
            </div>
            <div class="col-sm-4 text-sm-right mt-2 mt-sm-0">
                <a href="{{ route('sessionFormations.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> {{ __('Retour aux sessions') }}
                </a>
            </div>
        </div>
    </div>
</div>

<section class="content" x-data='{
    ...@json($alpinePayload),
    matchesSearch(item) {
        const q = (this.search || "").trim().toLowerCase();
        if (!q) return true;
        return [item.entity, item.code, item.reference, item.label]
            .some(v => String(v || "").toLowerCase().includes(q));
    },
    get filteredAdd() { return this.toAdd.filter(i => this.matchesSearch(i)); },
    get filteredUpdate() { return this.toUpdate.filter(i => this.matchesSearch(i)); },
    get filteredDelete() { return this.toDelete.filter(i => this.matchesSearch(i)); }
}'>
    <div class="container-fluid">
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        @if($hasErrors)
            <div class="card card-danger card-outline">
                <div class="card-header">
                    <h3 class="card-title text-danger">
                        <i class="fas fa-exclamation-circle mr-1"></i>
                        {{ __('Problèmes détectés dans les fichiers CSV') }} ({{ count($csvErrors) }})
                    </h3>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __('Fichier CSV') }}</th>
                                <th>{{ __('Ligne') }}</th>
                                <th>{{ __('Référence') }}</th>
                                <th>{{ __('Problème') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($csvErrors as $err)
                                <tr>
                                    <td><strong>{{ $err['file'] }}</strong></td>
                                    <td><span class="badge badge-danger">{{ __('Ligne') }} {{ $err['line'] }}</span></td>
                                    <td><code>{{ $err['reference'] }}</code></td>
                                    <td class="text-danger">{{ $err['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">
                    {{ __("Corrigez ces problèmes dans les fichiers CSV sources avant d'appliquer l'importation.") }}
                </div>
            </div>
        @endif

        <!-- Cartes de synthèse KPI -->
        <div class="row">
            <div class="col-md-4">
                <div class="small-box bg-success" style="cursor: pointer;" @click="activeTab = 'add'">
                    <div class="inner">
                        <h3>{{ $summary['to_add'] }}</h3>
                        <p>{{ __('À ajouter') }}</p>
                    </div>
                    <div class="icon"><i class="fas fa-plus-circle"></i></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-box bg-info" style="cursor: pointer;" @click="activeTab = 'update'">
                    <div class="inner">
                        <h3>{{ $summary['to_update'] }}</h3>
                        <p>{{ __('À modifier') }}</p>
                    </div>
                    <div class="icon"><i class="fas fa-edit"></i></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="small-box bg-danger" style="cursor: pointer;" @click="activeTab = 'delete'">
                    <div class="inner">
                        <h3>{{ $summary['to_delete'] }}</h3>
                        <p>
                            {{ __('À supprimer') }}
                            @if($summary['blocked_sessions'] > 0)
                                <span class="badge badge-warning ml-1">{{ $summary['blocked_sessions'] }} {{ __('protégée(s) par projet') }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="icon"><i class="fas fa-trash-alt"></i></div>
                </div>
            </div>
        </div>

        <!-- Onglets de détail + recherche -->
        <div class="card card-outline card-primary">
            <div class="card-header p-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <ul class="nav nav-pills mb-2 mb-md-0">
                        <li class="nav-item">
                            <a class="nav-link" :class="{ 'active bg-success': activeTab === 'add' }" href="#" @click.prevent="activeTab = 'add'">
                                <i class="fas fa-plus mr-1"></i> {{ __('À ajouter') }}
                                <span class="badge badge-light ml-1" x-text="filteredAdd.length"></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" :class="{ 'active bg-info': activeTab === 'update' }" href="#" @click.prevent="activeTab = 'update'">
                                <i class="fas fa-pen mr-1"></i> {{ __('À modifier') }}
                                <span class="badge badge-light ml-1" x-text="filteredUpdate.length"></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" :class="{ 'active bg-danger': activeTab === 'delete' }" href="#" @click.prevent="activeTab = 'delete'">
                                <i class="fas fa-trash mr-1"></i> {{ __('À supprimer') }}
                                <span class="badge badge-light ml-1" x-text="filteredDelete.length"></span>
                            </a>
                        </li>
                    </ul>

                    <div class="input-group input-group-sm" style="max-width: 280px;">
                        <input type="text" class="form-control" x-model="search" placeholder="{{ __('Filtrer par code, référence, nom...') }}">
                        <div class="input-group-append" x-show="search.length > 0" x-cloak>
                            <button class="btn btn-default" type="button" @click="search = ''"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <!-- Onglet À ajouter -->
                <div x-show="activeTab === 'add'" class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __('Entité') }}</th>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Référence') }}</th>
                                <th>{{ __('Titre / Nom') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="filteredAdd.length === 0">
                                <tr><td colspan="4" class="text-center text-muted py-4">{{ __('Aucun élément à ajouter.') }}</td></tr>
                            </template>
                            <template x-for="item in filteredAdd" :key="'add-' + item.key + '-' + item.reference">
                                <tr>
                                    <td><span class="badge badge-success" x-text="item.entity"></span></td>
                                    <td x-text="item.code || '-'"></td>
                                    <td><code x-text="item.reference"></code></td>
                                    <td x-text="item.label"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Onglet À modifier -->
                <div x-show="activeTab === 'update'" x-cloak class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __('Entité') }}</th>
                                <th>{{ __('Élément') }}</th>
                                <th>{{ __('Modifications (Avant ➔ Après)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="filteredUpdate.length === 0">
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('Aucun élément à modifier.') }}</td></tr>
                            </template>
                            <template x-for="item in filteredUpdate" :key="'upd-' + item.key + '-' + item.reference">
                                <tr>
                                    <td><span class="badge badge-info" x-text="item.entity"></span></td>
                                    <td>
                                        <strong x-text="item.label"></strong>
                                        <div class="small text-muted">
                                            <span x-text="item.code"></span> · <code x-text="item.reference"></code>
                                        </div>
                                    </td>
                                    <td>
                                        <ul class="list-unstyled mb-0 small">
                                            <template x-for="chg in item.changes" :key="chg.field">
                                                <li class="mb-1">
                                                    <strong x-text="chg.field"></strong> :
                                                    <span class="text-danger text-truncate d-inline-block align-bottom" style="max-width: 240px;" x-text="chg.old || '(vide)'"></span>
                                                    <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                                    <span class="text-success text-truncate d-inline-block align-bottom" style="max-width: 240px;" x-text="chg.new || '(vide)'"></span>
                                                </li>
                                            </template>
                                        </ul>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Onglet À supprimer -->
                <div x-show="activeTab === 'delete'" x-cloak class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __('Entité') }}</th>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Référence') }}</th>
                                <th>{{ __('Titre / Nom') }}</th>
                                <th>{{ __('Statut / Projets') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="filteredDelete.length === 0">
                                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('Aucun élément obsolète détecté.') }}</td></tr>
                            </template>
                            <template x-for="item in filteredDelete" :key="'del-' + item.key + '-' + item.reference">
                                <tr :class="{ 'table-warning': item.key === 'sessionFormation' && !item.can_delete }">
                                    <td><span class="badge badge-danger" x-text="item.entity"></span></td>
                                    <td x-text="item.code || '-'"></td>
                                    <td><code x-text="item.reference"></code></td>
                                    <td x-text="item.label"></td>
                                    <td>
                                        <template x-if="item.key === 'sessionFormation' && !item.can_delete">
                                            <span class="badge badge-warning">
                                                <i class="fas fa-lock mr-1"></i>
                                                <span x-text="'Utilisée par ' + item.projets_count + ' projet(s) — Conservée'"></span>
                                            </span>
                                        </template>
                                        <template x-if="item.key === 'sessionFormation' && item.can_delete">
                                            <span class="badge badge-secondary">
                                                <i class="fas fa-check mr-1"></i> {{ __('Non utilisée par un projet — Sera supprimée') }}
                                            </span>
                                        </template>
                                        <template x-if="item.key !== 'sessionFormation'">
                                            <span class="badge badge-light border">{{ __('Sera supprimé') }}</span>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-between align-items-center">
                <a href="{{ route('sessionFormations.index') }}" class="btn btn-default">
                    <i class="fas fa-times mr-1"></i> {{ __('Annuler') }}
                </a>

                <form method="POST"
                      action="{{ route('sessionFormations.importWeb.apply', ['niveau' => $preview['niveau']]) }}"
                      @submit="submitting = true">
                    @csrf
                    <button type="submit"
                            class="btn btn-primary"
                            @if(!$hasChanges || $hasErrors) disabled @endif
                            :disabled="submitting">
                        <i class="fas fa-spinner fa-spin mr-1" x-show="submitting" x-cloak></i>
                        <i class="fas fa-check mr-1" x-show="!submitting"></i>
                        {{ __("Confirmer et appliquer l'importation") }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
