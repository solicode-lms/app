@extends('layouts.admin-v3')

@section('title', __('Droits & Permissions par Acteur'))

@section('content')
@php
    $matrixConfig = [
        'roles' => $catalog['roles'] ?? [],
        'sysModules' => $catalog['sys_modules'] ?? [],
        'unassignedPermissions' => $catalog['unassigned_permissions'] ?? [],
        'initialRoleId' => $initialRoleId,
        'canEdit' => $canEdit ?? false,
        'urls' => [
            'showTemplate' => route('roles.permissionsMatrix.show', ['role' => ':id']),
            'updateTemplate' => route('roles.permissionsMatrix.update', ['role' => ':id']),
        ],
    ];
@endphp

<div id="role-permissions-matrix"
     x-data='permissionsMatrix(@json($matrixConfig))'
     x-cloak>
    <x-crud-header
        id="permissions-matrix-header"
        icon="fas fa-shield-alt"
        iconColor="text-info"
        title="{{ __('Droits & Permissions par Acteur') }}"
        :breadcrumbs="[
            ['label' => __('PkgAutorisation::PkgAutorisation.name'), 'url' => '#'],
            ['label' => __('PkgAutorisation::role.plural'), 'url' => route('roles.index')],
            ['label' => __('Matrice par acteur')]
        ]"
    />

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                {{-- Volet gauche : Acteurs & Copie --}}
                <div class="col-12 col-lg-3 mb-3">
                    <div class="card card-outline card-info mb-3">
                        <div class="card-header d-flex align-items-center justify-content-between py-2">
                            <h3 class="card-title font-weight-bold mb-0">
                                <i class="fas fa-users-cog mr-1 text-info"></i> {{ __('Acteurs (Rôles)') }}
                            </h3>
                            <a href="{{ route('roles.index') }}" class="btn btn-xs btn-default" title="{{ __('Retour aux rôles') }}">
                                <i class="fas fa-arrow-left mr-1"></i>{{ __('Rôles') }}
                            </a>
                        </div>
                        <div class="card-body p-2">
                            <div class="input-group input-group-sm mb-2">
                                <input type="text"
                                       class="form-control"
                                       x-model="roleSearch"
                                       placeholder="{{ __('Filtrer un acteur...') }}">
                                <div class="input-group-append" x-show="roleSearch" x-cloak>
                                    <button type="button" class="btn btn-default" @click="roleSearch = ''">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="list-group list-group-flush" style="max-height: 430px; overflow-y: auto;">
                                <template x-for="role in filteredRoles" :key="role.id">
                                    <button type="button"
                                            class="list-group-item list-group-item-action py-2 px-2 d-flex align-items-center justify-content-between"
                                            :class="{ 'active bg-info border-info text-white': Number(role.id) === Number(selectedRoleId) }"
                                            @click="selectRole(role.id)">
                                        <div class="text-truncate mr-2">
                                            <span class="font-weight-bold" x-text="role.name"></span>
                                            <span class="badge badge-warning ml-1"
                                                  x-show="role.name === 'root'"
                                                  title="{{ __('Bypass global Gate actif') }}">
                                                bypass
                                            </span>
                                            <div class="small"
                                                 :class="Number(role.id) === Number(selectedRoleId) ? 'text-white-50' : 'text-muted'">
                                                <span x-text="role.users_count"></span> {{ __('utilisateur(s)') }}
                                            </div>
                                        </div>
                                        <span class="badge badge-pill"
                                              :class="Number(role.id) === Number(selectedRoleId) ? 'badge-light text-info' : 'badge-secondary'"
                                              x-text="Number(role.id) === Number(selectedRoleId) ? draftPermissionIds.length : (role.permission_ids || []).length">
                                        </span>
                                    </button>
                                </template>

                                <div class="text-center text-muted small py-3" x-show="filteredRoles.length === 0">
                                    {{ __('Aucun rôle trouvé.') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Outil copier les droits depuis un autre acteur --}}
                    <div class="card card-outline card-secondary" x-show="canEdit && activeRole">
                        <div class="card-header py-2">
                            <h3 class="card-title font-weight-bold mb-0 small">
                                <i class="fas fa-copy mr-1 text-secondary"></i> {{ __('Copier les droits depuis…') }}
                            </h3>
                        </div>
                        <div class="card-body p-2">
                            <div class="form-group mb-2">
                                <select class="form-control form-control-sm" x-model="copySourceRoleId">
                                    <option value="">{{ __('Choisir un acteur source') }}</option>
                                    <template x-for="candidate in copyCandidateRoles" :key="candidate.id">
                                        <option :value="candidate.id"
                                                x-text="candidate.name + ' (' + (candidate.permission_ids || []).length + ')'"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="btn-group btn-group-sm w-100 mb-2" role="group">
                                <button type="button"
                                        class="btn"
                                        :class="copyMode === 'replace' ? 'btn-info' : 'btn-outline-secondary'"
                                        @click="copyMode = 'replace'">
                                    {{ __('Remplacer') }}
                                </button>
                                <button type="button"
                                        class="btn"
                                        :class="copyMode === 'merge' ? 'btn-info' : 'btn-outline-secondary'"
                                        @click="copyMode = 'merge'">
                                    {{ __('Fusionner') }}
                                </button>
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-outline-info btn-block"
                                    :disabled="!copySourceRoleId"
                                    @click="copyFromRole()">
                                <i class="fas fa-check mr-1"></i> {{ __('Appliquer au brouillon') }}
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Volet droit : Barre sticky + Arborescence --}}
                <div class="col-12 col-lg-9">
                    <div class="card card-outline card-info mb-3 sticky-top" style="top: 8px; z-index: 20;">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                                <div class="d-flex flex-wrap align-items-center">
                                    <h5 class="mb-0 mr-2 font-weight-bold" x-text="activeRole ? activeRole.name : '—'"></h5>
                                    <span class="badge badge-info mr-2" x-show="activeRole">
                                        <span x-text="draftPermissionIds.length"></span> {{ __('permission(s)') }}
                                    </span>
                                    <span class="badge badge-warning mr-2" x-show="isRootRole" x-cloak>
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        {{ __('Rôle root : bypass Gate actif sur toute l’application') }}
                                    </span>
                                    <span class="badge badge-light border mr-2" x-show="isDirty" x-cloak>
                                        <span class="text-success font-weight-bold" x-text="'+' + diffSummary.added"></span>
                                        <span class="mx-1">/</span>
                                        <span class="text-danger font-weight-bold" x-text="'-' + diffSummary.removed"></span>
                                    </span>
                                </div>

                                <div class="d-flex align-items-center mt-2 mt-sm-0">
                                    <button type="button"
                                            class="btn btn-sm btn-default mr-2"
                                            :disabled="!isDirty || saving"
                                            @click="resetChanges()">
                                        <i class="fas fa-undo mr-1"></i> {{ __('Annuler') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-info"
                                            :disabled="!canEdit || !isDirty || saving || loadingRole"
                                            @click="save()">
                                        <i class="fas fa-spinner fa-spin mr-1" x-show="saving" x-cloak></i>
                                        <i class="fas fa-save mr-1" x-show="!saving"></i>
                                        {{ __('Enregistrer') }}
                                    </button>
                                </div>
                            </div>

                            <div class="row align-items-center">
                                <div class="col-12 col-md-5 mb-2 mb-md-0">
                                    <div class="input-group input-group-sm">
                                        <input type="text"
                                               class="form-control"
                                               x-model="treeSearch"
                                               placeholder="{{ __('Rechercher module, domaine, feature ou permission (ex: index-)...') }}">
                                        <div class="input-group-append" x-show="treeSearch" x-cloak>
                                            <button type="button" class="btn btn-default" @click="treeSearch = ''">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-md-3 mb-2 mb-md-0">
                                    <select class="form-control form-control-sm" x-model="treeFilter">
                                        <option value="all">{{ __('Tous les droits') }}</option>
                                        <option value="granted">{{ __('Accordés uniquement') }}</option>
                                        <option value="partial">{{ __('Partiels uniquement') }}</option>
                                        <option value="missing">{{ __('Manquants / non accordés') }}</option>
                                    </select>
                                </div>

                                <div class="col-12 col-md-4 text-md-right">
                                    <button type="button" class="btn btn-xs btn-outline-secondary mr-1" @click="expandAll()">
                                        <i class="fas fa-plus-square mr-1"></i> {{ __('Tout déplier') }}
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" @click="collapseAll()">
                                        <i class="fas fa-minus-square mr-1"></i> {{ __('Tout replier') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arborescence Modules -> Domaines -> Fonctionnalités -> Permissions --}}
                    <div x-show="loadingRole" class="text-center py-5 text-muted" x-cloak>
                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                        <div>{{ __('Chargement des permissions...') }}</div>
                    </div>

                    <div x-show="!loadingRole">
                        <template x-for="mod in visibleModules" :key="mod.id">
                            <div class="card mb-3 shadow-sm" :style="'border-left: 4px solid ' + mod.color">
                                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center flex-grow-1" style="cursor: pointer;" @click="toggleModule(mod.id)">
                                        <div class="custom-control custom-checkbox mr-2" @click.stop>
                                            <input type="checkbox"
                                                   class="custom-control-input"
                                                   :id="'matrix-mod-' + mod.id"
                                                   :disabled="!canEdit"
                                                   :checked="isAllChecked(modulePermissionIds(mod))"
                                                   x-effect="$el.indeterminate = isIndeterminate(modulePermissionIds(mod))"
                                                   @change="toggleGroup(modulePermissionIds(mod))">
                                            <label class="custom-control-label" :for="'matrix-mod-' + mod.id"></label>
                                        </div>
                                        <i class="fas mr-2 text-muted"
                                           :class="isModuleOpen(mod.id) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                        <strong class="mr-2" x-text="mod.name"></strong>
                                        <span class="badge badge-info"
                                              x-text="countGranted(modulePermissionIds(mod)) + ' / ' + modulePermissionIds(mod).length"></span>
                                    </div>
                                </div>

                                <div class="card-body py-2 px-3" x-show="isModuleOpen(mod.id)" x-cloak>
                                    <template x-for="domain in visibleDomainsForModule(mod)" :key="domain.id">
                                        <div class="border rounded p-2 mb-2 bg-light">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                                                <div class="d-flex align-items-center">
                                                    <div class="custom-control custom-checkbox mr-2">
                                                        <input type="checkbox"
                                                               class="custom-control-input"
                                                               :id="'matrix-dom-' + domain.id"
                                                               :disabled="!canEdit"
                                                               :checked="isAllChecked(domainPermissionIds(domain))"
                                                               x-effect="$el.indeterminate = isIndeterminate(domainPermissionIds(domain))"
                                                               @change="toggleGroup(domainPermissionIds(domain))">
                                                        <label class="custom-control-label font-weight-bold"
                                                               :for="'matrix-dom-' + domain.id"
                                                               x-text="domain.name"></label>
                                                    </div>
                                                    <span class="badge badge-secondary ml-1"
                                                          x-text="countGranted(domainPermissionIds(domain)) + ' / ' + domainPermissionIds(domain).length"></span>
                                                </div>

                                                <div class="btn-group btn-group-xs mt-1 mt-sm-0" x-show="canEdit">
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-success"
                                                            @click="grantPermissions(domainPermissionIds(domain))">
                                                        {{ __('Tout') }}
                                                    </button>
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-info"
                                                            title="{{ __('Coche uniquement les permissions index-* et show-*') }}"
                                                            @click="applyDomainReadOnly(domain)">
                                                        {{ __('Lecture seule') }}
                                                    </button>
                                                    <button type="button"
                                                            class="btn btn-xs btn-outline-secondary"
                                                            @click="revokePermissions(domainPermissionIds(domain))">
                                                        {{ __('Aucun') }}
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="pl-2">
                                                <template x-for="feature in visibleFeaturesForDomain(domain, mod)" :key="feature.id">
                                                    <div class="bg-white border rounded px-2 py-1 mb-1">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <div class="d-flex align-items-center flex-wrap">
                                                                <div class="custom-control custom-checkbox mr-2">
                                                                    <input type="checkbox"
                                                                           class="custom-control-input"
                                                                           :id="'matrix-feat-' + feature.id"
                                                                           :disabled="!canEdit"
                                                                           :checked="isAllChecked(featurePermissionIds(feature))"
                                                                           x-effect="$el.indeterminate = isIndeterminate(featurePermissionIds(feature))"
                                                                           @change="toggleGroup(featurePermissionIds(feature))">
                                                                    <label class="custom-control-label font-weight-normal"
                                                                           :for="'matrix-feat-' + feature.id"
                                                                           x-text="feature.name"></label>
                                                                </div>
                                                                <span class="badge badge-warning mr-2"
                                                                      x-show="isIndeterminate(featurePermissionIds(feature))"
                                                                      x-text="'partiel ' + countGranted(featurePermissionIds(feature)) + '/' + featurePermissionIds(feature).length">
                                                                </span>
                                                                <span class="badge badge-success mr-2"
                                                                      x-show="isAllChecked(featurePermissionIds(feature))"
                                                                      x-text="featurePermissionIds(feature).length + '/' + featurePermissionIds(feature).length">
                                                                </span>
                                                                <small class="text-muted"
                                                                       x-show="feature.description"
                                                                       x-text="feature.description"></small>
                                                            </div>

                                                            <button type="button"
                                                                    class="btn btn-xs btn-link text-muted"
                                                                    @click="toggleFeature(feature.id)"
                                                                    title="{{ __('Afficher/masquer les permissions atomiques') }}">
                                                                <span class="small mr-1" x-text="(feature.permissions || []).length + ' perm.'"></span>
                                                                <i class="fas" :class="isFeatureOpen(feature) ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                                            </button>
                                                        </div>

                                                        <div class="mt-2 pt-2 border-top row" x-show="isFeatureOpen(feature)" x-cloak>
                                                            <template x-for="perm in feature.permissions" :key="perm.id">
                                                                <div class="col-12 col-sm-6 col-md-4 mb-1">
                                                                    <div class="custom-control custom-checkbox">
                                                                        <input type="checkbox"
                                                                               class="custom-control-input"
                                                                               :id="'matrix-perm-' + feature.id + '-' + perm.id"
                                                                               :disabled="!canEdit"
                                                                               :checked="hasPermission(perm.id)"
                                                                               @change="togglePermission(perm.id)">
                                                                        <label class="custom-control-label small font-weight-normal text-monospace"
                                                                               :for="'matrix-perm-' + feature.id + '-' + perm.id"
                                                                               x-text="perm.name"></label>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Permissions sans fonctionnalité --}}
                        <div class="card card-outline card-secondary mb-3"
                             x-show="visibleUnassignedPermissions.length > 0"
                             x-cloak>
                            <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between"
                                 style="cursor: pointer;"
                                 @click="showUnassigned = !showUnassigned">
                                <div class="d-flex align-items-center">
                                    <div class="custom-control custom-checkbox mr-2" @click.stop>
                                        <input type="checkbox"
                                               class="custom-control-input"
                                               id="matrix-unassigned-all"
                                               :disabled="!canEdit"
                                               :checked="isAllChecked(unassignedPermissionIds())"
                                               x-effect="$el.indeterminate = isIndeterminate(unassignedPermissionIds())"
                                               @change="toggleGroup(unassignedPermissionIds())">
                                        <label class="custom-control-label" for="matrix-unassigned-all"></label>
                                    </div>
                                    <i class="fas mr-2 text-muted"
                                       :class="showUnassigned || treeSearch.trim() !== '' ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                    <strong>{{ __('Permissions sans fonctionnalité') }}</strong>
                                    <span class="badge badge-secondary ml-2"
                                          x-text="countGranted(unassignedPermissionIds()) + ' / ' + unassignedPermissionIds().length"></span>
                                </div>
                            </div>

                            <div class="card-body py-2 px-3" x-show="showUnassigned || treeSearch.trim() !== ''" x-cloak>
                                <div class="row">
                                    <template x-for="perm in visibleUnassignedPermissions" :key="perm.id">
                                        <div class="col-12 col-sm-6 col-md-4 mb-1">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox"
                                                       class="custom-control-input"
                                                       :id="'matrix-unassigned-perm-' + perm.id"
                                                       :disabled="!canEdit"
                                                       :checked="hasPermission(perm.id)"
                                                       @change="togglePermission(perm.id)">
                                                <label class="custom-control-label small font-weight-normal text-monospace"
                                                       :for="'matrix-unassigned-perm-' + perm.id"
                                                       x-text="perm.name"></label>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border text-center text-muted py-4"
                             x-show="visibleModules.length === 0 && visibleUnassignedPermissions.length === 0"
                             x-cloak>
                            <i class="fas fa-search mr-1"></i> {{ __('Aucune permission ne correspond aux critères actuels.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
