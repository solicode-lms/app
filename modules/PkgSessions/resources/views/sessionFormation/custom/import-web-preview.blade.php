@extends('layouts.admin-tw')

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

<div class="space-y-4"
     x-data='{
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

    <x-ui.crud-header
        id="import-web-preview-header"
        icon="fas fa-cloud-download-alt"
        title="{{ __('Importation Web') }} — {{ $preview['source']['label'] ?? $preview['niveau'] }}"
        :breadcrumbs="[
            ['label' => __('PkgSessions::PkgSessions.name'), 'url' => '#'],
            ['label' => __('PkgSessions::sessionFormation.plural'), 'url' => route('sessionFormations.index')],
            ['label' => __('Prévisualisation') . ' (' . $preview['filiere']->code . ')']
        ]"
    />

    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-4 py-2.5 text-xs"
         style="border-color: var(--aui-border); background-color: var(--aui-surface);">
        <div class="flex flex-wrap items-center gap-2">
            <span class="aui-badge aui-badge-brand">{{ $preview['source']['label'] ?? $preview['niveau'] }}</span>
            <span class="aui-badge aui-badge-info">{{ $preview['filiere']->code }}</span>
            <a href="{{ $preview['source']['base_url'] }}"
               target="_blank"
               rel="noopener"
               class="inline-flex items-center gap-1 hover:underline"
               style="color: var(--aui-text-muted);">
                <i class="fas fa-link"></i>
                <span>{{ $preview['source']['base_url'] }}</span>
            </a>
        </div>
        <a href="{{ route('sessionFormations.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm">
            <i class="fas fa-arrow-left"></i>
            <span>{{ __('Retour aux sessions') }}</span>
        </a>
    </div>

    @if(session('error'))
        <x-ui.alert tone="danger" :dismissible="true" icon="fas fa-exclamation-triangle">
            {{ session('error') }}
        </x-ui.alert>
    @endif

    @if($hasErrors)
        <div class="aui-card" style="border-color: var(--aui-status-danger-border);">
            <div class="aui-card-header" style="background-color: var(--aui-status-danger-soft);">
                <h3 class="flex items-center gap-2 text-sm font-semibold" style="color: var(--aui-status-danger-text);">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>{{ __('Problèmes détectés dans les fichiers CSV') }} ({{ count($csvErrors) }})</span>
                </h3>
            </div>
            <div class="aui-table-wrap rounded-none border-0">
                <table class="aui-table">
                    <thead>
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
                                <td><strong style="color: var(--aui-text);">{{ $err['file'] }}</strong></td>
                                <td><span class="aui-badge aui-badge-danger aui-tabular">{{ __('Ligne') }} {{ $err['line'] }}</span></td>
                                <td><code class="text-xs font-mono">{{ $err['reference'] }}</code></td>
                                <td class="text-xs" style="color: var(--aui-status-danger-text);">{{ $err['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="aui-card-footer text-xs" style="color: var(--aui-text-muted);">
                {{ __("Corrigez ces problèmes dans les fichiers CSV sources avant d'appliquer l'importation.") }}
            </div>
        </div>
    @endif

    {{-- Cartes KPI de synthèse --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <button type="button" class="text-left" @click="activeTab = 'add'">
            <x-ui.stat-card
                :label="__('À ajouter')"
                :value="$summary['to_add']"
                icon="fas fa-plus-circle"
                tone="success"
            />
        </button>

        <button type="button" class="text-left" @click="activeTab = 'update'">
            <x-ui.stat-card
                :label="__('À modifier')"
                :value="$summary['to_update']"
                icon="fas fa-edit"
                tone="info"
            />
        </button>

        <button type="button" class="text-left" @click="activeTab = 'delete'">
            <x-ui.stat-card
                :label="__('À supprimer')"
                :value="$summary['to_delete']"
                icon="fas fa-trash-alt"
                tone="danger"
                :hint="$summary['blocked_sessions'] > 0 ? ($summary['blocked_sessions'] . ' ' . __('protégée(s) par projet')) : null"
            />
        </button>
    </div>

    {{-- Onglets de détail + recherche --}}
    <div class="aui-card">
        <div class="aui-card-header flex-wrap gap-3">
            <div class="aui-segmented" role="tablist">
                <button type="button"
                        class="aui-segmented-btn"
                        :class="{ 'is-active': activeTab === 'add' }"
                        @click="activeTab = 'add'">
                    <i class="fas fa-plus"></i>
                    <span>{{ __('À ajouter') }}</span>
                    <span class="aui-badge aui-badge-success aui-tabular" x-text="filteredAdd.length"></span>
                </button>
                <button type="button"
                        class="aui-segmented-btn"
                        :class="{ 'is-active': activeTab === 'update' }"
                        @click="activeTab = 'update'">
                    <i class="fas fa-pen"></i>
                    <span>{{ __('À modifier') }}</span>
                    <span class="aui-badge aui-badge-info aui-tabular" x-text="filteredUpdate.length"></span>
                </button>
                <button type="button"
                        class="aui-segmented-btn"
                        :class="{ 'is-active': activeTab === 'delete' }"
                        @click="activeTab = 'delete'">
                    <i class="fas fa-trash"></i>
                    <span>{{ __('À supprimer') }}</span>
                    <span class="aui-badge aui-badge-danger aui-tabular" x-text="filteredDelete.length"></span>
                </button>
            </div>

            <div class="relative flex w-full items-center sm:w-72">
                <span class="pointer-events-none absolute left-2.5 text-xs" style="color: var(--aui-text-muted);">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text"
                       class="aui-input aui-input-sm pl-8 pr-7"
                       x-model="search"
                       placeholder="{{ __('Filtrer par code, référence, nom...') }}">
                <button type="button"
                        x-show="search.length > 0"
                        x-cloak
                        @click="search = ''"
                        class="absolute right-2 flex h-5 w-5 items-center justify-center rounded text-xs"
                        style="color: var(--aui-text-muted);">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        {{-- Onglet À ajouter --}}
        <div x-show="activeTab === 'add'" class="aui-table-wrap rounded-none border-0">
            <table class="aui-table">
                <thead>
                    <tr>
                        <th>{{ __('Entité') }}</th>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Référence') }}</th>
                        <th>{{ __('Titre / Nom') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="filteredAdd.length === 0">
                        <tr>
                            <td colspan="4" class="py-8 text-center text-sm" style="color: var(--aui-text-muted);">
                                {{ __('Aucun élément à ajouter.') }}
                            </td>
                        </tr>
                    </template>
                    <template x-for="item in filteredAdd" :key="'add-' + item.key + '-' + item.reference">
                        <tr>
                            <td><span class="aui-badge aui-badge-success" x-text="item.entity"></span></td>
                            <td x-text="item.code || '-'"></td>
                            <td><code class="text-xs font-mono" x-text="item.reference"></code></td>
                            <td class="font-medium" style="color: var(--aui-text);" x-text="item.label"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Onglet À modifier --}}
        <div x-show="activeTab === 'update'" x-cloak class="aui-table-wrap rounded-none border-0">
            <table class="aui-table">
                <thead>
                    <tr>
                        <th>{{ __('Entité') }}</th>
                        <th>{{ __('Élément') }}</th>
                        <th>{{ __('Modifications (Avant ➔ Après)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="filteredUpdate.length === 0">
                        <tr>
                            <td colspan="3" class="py-8 text-center text-sm" style="color: var(--aui-text-muted);">
                                {{ __('Aucun élément à modifier.') }}
                            </td>
                        </tr>
                    </template>
                    <template x-for="item in filteredUpdate" :key="'upd-' + item.key + '-' + item.reference">
                        <tr>
                            <td><span class="aui-badge aui-badge-info" x-text="item.entity"></span></td>
                            <td>
                                <strong class="font-semibold" style="color: var(--aui-text);" x-text="item.label"></strong>
                                <div class="text-xs" style="color: var(--aui-text-muted);">
                                    <span x-text="item.code"></span> · <code class="font-mono" x-text="item.reference"></code>
                                </div>
                            </td>
                            <td>
                                <ul class="space-y-1 text-xs">
                                    <template x-for="chg in item.changes" :key="chg.field">
                                        <li class="flex flex-wrap items-center gap-1.5">
                                            <strong style="color: var(--aui-text);" x-text="chg.field"></strong>
                                            <span>:</span>
                                            <span class="max-w-[240px] truncate" style="color: var(--aui-status-danger-text);" x-text="chg.old || '(vide)'"></span>
                                            <i class="fas fa-arrow-right text-[10px]" style="color: var(--aui-text-muted);"></i>
                                            <span class="max-w-[240px] truncate" style="color: var(--aui-status-success-text);" x-text="chg.new || '(vide)'"></span>
                                        </li>
                                    </template>
                                </ul>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Onglet À supprimer --}}
        <div x-show="activeTab === 'delete'" x-cloak class="aui-table-wrap rounded-none border-0">
            <table class="aui-table">
                <thead>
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
                        <tr>
                            <td colspan="5" class="py-8 text-center text-sm" style="color: var(--aui-text-muted);">
                                {{ __('Aucun élément obsolète détecté.') }}
                            </td>
                        </tr>
                    </template>
                    <template x-for="item in filteredDelete" :key="'del-' + item.key + '-' + item.reference">
                        <tr :class="{ 'aui-table-row-warning': item.key === 'sessionFormation' && !item.can_delete }">
                            <td><span class="aui-badge aui-badge-danger" x-text="item.entity"></span></td>
                            <td x-text="item.code || '-'"></td>
                            <td><code class="text-xs font-mono" x-text="item.reference"></code></td>
                            <td class="font-medium" style="color: var(--aui-text);" x-text="item.label"></td>
                            <td>
                                <template x-if="item.key === 'sessionFormation' && !item.can_delete">
                                    <span class="aui-badge aui-badge-warning">
                                        <i class="fas fa-lock"></i>
                                        <span x-text="'Utilisée par ' + item.projets_count + ' projet(s) — Conservée'"></span>
                                    </span>
                                </template>
                                <template x-if="item.key === 'sessionFormation' && item.can_delete">
                                    <span class="aui-badge aui-badge-neutral">
                                        <i class="fas fa-check"></i>
                                        <span>{{ __('Non utilisée par un projet — Sera supprimée') }}</span>
                                    </span>
                                </template>
                                <template x-if="item.key !== 'sessionFormation'">
                                    <span class="aui-badge aui-badge-neutral">{{ __('Sera supprimé') }}</span>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="aui-card-footer">
            <a href="{{ route('sessionFormations.index') }}" class="aui-btn aui-btn-secondary">
                <i class="fas fa-times"></i>
                <span>{{ __('Annuler') }}</span>
            </a>

            <form method="POST"
                  action="{{ route('sessionFormations.importWeb.apply', ['niveau' => $preview['niveau']]) }}"
                  @submit="submitting = true">
                @csrf
                <button type="submit"
                        class="aui-btn aui-btn-primary"
                        @if(!$hasChanges || $hasErrors) disabled @endif
                        :disabled="submitting">
                    <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                    <i class="fas fa-check" x-show="!submitting"></i>
                    <span>{{ __("Confirmer et appliquer l'importation") }}</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
