@extends('layouts.admin-tw')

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
     class="space-y-4"
     x-data='permissionsMatrix(@json($matrixConfig))'
     x-cloak>
    <x-ui.crud-header
        id="permissions-matrix-header"
        icon="fas fa-shield-alt"
        title="{{ __('Droits & Permissions par Acteur') }}"
        :breadcrumbs="[
            ['label' => __('PkgAutorisation::PkgAutorisation.name'), 'url' => '#'],
            ['label' => __('PkgAutorisation::role.plural'), 'url' => route('roles.index')],
            ['label' => __('Matrice par acteur')]
        ]"
    />

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
        {{-- Volet gauche : Acteurs & Copie --}}
        <div class="space-y-4 lg:col-span-3">
            <div class="aui-card">
                <div class="aui-card-header">
                    <h3 class="flex items-center gap-2 text-sm font-semibold" style="color: var(--aui-text);">
                        <i class="fas fa-users-cog" style="color: var(--aui-brand);"></i>
                        <span>{{ __('Acteurs (Rôles)') }}</span>
                    </h3>
                    <a href="{{ route('roles.index') }}" class="aui-btn aui-btn-secondary aui-btn-xs" title="{{ __('Retour aux rôles') }}">
                        <i class="fas fa-arrow-left"></i>
                        <span>{{ __('Rôles') }}</span>
                    </a>
                </div>

                <div class="aui-card-body space-y-2.5 p-3">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-2.5 text-xs" style="color: var(--aui-text-muted);">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text"
                               class="aui-input aui-input-sm pl-8 pr-7"
                               x-model="roleSearch"
                               placeholder="{{ __('Filtrer un acteur...') }}">
                        <button type="button"
                                x-show="roleSearch"
                                x-cloak
                                @click="roleSearch = ''"
                                class="absolute right-2 flex h-5 w-5 items-center justify-center rounded text-xs"
                                style="color: var(--aui-text-muted);">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="max-h-[430px] space-y-1 overflow-y-auto pr-0.5">
                        <template x-for="role in filteredRoles" :key="role.id">
                            <button type="button"
                                    class="flex w-full items-center justify-between gap-2 rounded-lg border px-3 py-2 text-left transition-colors"
                                    :style="Number(role.id) === Number(selectedRoleId)
                                        ? 'background-color: var(--aui-brand); border-color: var(--aui-brand); color: var(--aui-text-on-brand);'
                                        : 'background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text);'"
                                    @click="selectRole(role.id)">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="truncate text-sm font-semibold" x-text="role.name"></span>
                                        <span class="aui-badge aui-badge-warning"
                                              x-show="role.name === 'root'"
                                              title="{{ __('Bypass global Gate actif') }}">
                                            bypass
                                        </span>
                                    </div>
                                    <div class="text-xs opacity-75">
                                        <span x-text="role.users_count"></span> {{ __('utilisateur(s)') }}
                                    </div>
                                </div>
                                <span class="aui-badge aui-tabular"
                                      :class="Number(role.id) === Number(selectedRoleId) ? 'aui-badge-neutral' : 'aui-badge-brand'"
                                      x-text="Number(role.id) === Number(selectedRoleId) ? draftPermissionIds.length : (role.permission_ids || []).length">
                                </span>
                            </button>
                        </template>

                        <div class="py-4 text-center text-xs" style="color: var(--aui-text-muted);" x-show="filteredRoles.length === 0">
                            {{ __('Aucun rôle trouvé.') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Outil copier les droits depuis un autre acteur --}}
            <div class="aui-card" x-show="canEdit && activeRole">
                <div class="aui-card-header">
                    <h3 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-secondary);">
                        <i class="fas fa-copy"></i>
                        <span>{{ __('Copier les droits depuis…') }}</span>
                    </h3>
                </div>
                <div class="aui-card-body space-y-2.5 p-3">
                    <select class="aui-select aui-select-sm" x-model="copySourceRoleId">
                        <option value="">{{ __('Choisir un acteur source') }}</option>
                        <template x-for="candidate in copyCandidateRoles" :key="candidate.id">
                            <option :value="candidate.id"
                                    x-text="candidate.name + ' (' + (candidate.permission_ids || []).length + ')'"></option>
                        </template>
                    </select>

                    <div class="aui-segmented w-full" role="group">
                        <button type="button"
                                class="aui-segmented-btn flex-1 justify-center"
                                :class="{ 'is-active': copyMode === 'replace' }"
                                @click="copyMode = 'replace'">
                            {{ __('Remplacer') }}
                        </button>
                        <button type="button"
                                class="aui-segmented-btn flex-1 justify-center"
                                :class="{ 'is-active': copyMode === 'merge' }"
                                @click="copyMode = 'merge'">
                            {{ __('Fusionner') }}
                        </button>
                    </div>

                    <button type="button"
                            class="aui-btn aui-btn-soft aui-btn-sm w-full justify-center"
                            :disabled="!copySourceRoleId"
                            @click="copyFromRole()">
                        <i class="fas fa-check"></i>
                        <span>{{ __('Appliquer au brouillon') }}</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Volet droit : Barre sticky + Arborescence --}}
        <div class="space-y-4 lg:col-span-9">
            <div class="aui-card sticky top-2 z-20">
                <div class="aui-card-body space-y-3 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--aui-text);" x-text="activeRole ? activeRole.name : '—'"></h2>
                            <span class="aui-badge aui-badge-brand aui-tabular" x-show="activeRole">
                                <span x-text="draftPermissionIds.length"></span>
                                <span>{{ __('permission(s)') }}</span>
                            </span>
                            <span class="aui-badge aui-badge-warning" x-show="isRootRole" x-cloak>
                                <i class="fas fa-exclamation-triangle"></i>
                                <span>{{ __('Rôle root : bypass Gate actif sur toute l’application') }}</span>
                            </span>
                            <span class="aui-badge aui-badge-neutral aui-tabular" x-show="isDirty" x-cloak>
                                <span style="color: var(--aui-status-success-text);" x-text="'+' + diffSummary.added"></span>
                                <span class="mx-1">/</span>
                                <span style="color: var(--aui-status-danger-text);" x-text="'-' + diffSummary.removed"></span>
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                    class="aui-btn aui-btn-secondary aui-btn-sm"
                                    :disabled="!isDirty || saving"
                                    @click="resetChanges()">
                                <i class="fas fa-undo"></i>
                                <span>{{ __('Annuler') }}</span>
                            </button>
                            <button type="button"
                                    class="aui-btn aui-btn-primary aui-btn-sm"
                                    :disabled="!canEdit || !isDirty || saving || loadingRole"
                                    @click="save()">
                                <i class="fas fa-spinner fa-spin" x-show="saving" x-cloak></i>
                                <i class="fas fa-save" x-show="!saving"></i>
                                <span>{{ __('Enregistrer') }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-center gap-2.5 md:grid-cols-12">
                        <div class="md:col-span-5">
                            <div class="relative flex items-center">
                                <span class="pointer-events-none absolute left-2.5 text-xs" style="color: var(--aui-text-muted);">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text"
                                       class="aui-input aui-input-sm pl-8 pr-7"
                                       x-model="treeSearch"
                                       placeholder="{{ __('Rechercher module, domaine, feature ou permission (ex: index-)...') }}">
                                <button type="button"
                                        x-show="treeSearch"
                                        x-cloak
                                        @click="treeSearch = ''"
                                        class="absolute right-2 flex h-5 w-5 items-center justify-center rounded text-xs"
                                        style="color: var(--aui-text-muted);">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>

                        <div class="md:col-span-3">
                            <select class="aui-select aui-select-sm" x-model="treeFilter">
                                <option value="all">{{ __('Tous les droits') }}</option>
                                <option value="granted">{{ __('Accordés uniquement') }}</option>
                                <option value="partial">{{ __('Partiels uniquement') }}</option>
                                <option value="missing">{{ __('Manquants / non accordés') }}</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap items-center justify-start gap-1.5 md:col-span-4 md:justify-end">
                            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="expandAll()">
                                <i class="fas fa-plus-square"></i>
                                <span>{{ __('Tout déplier') }}</span>
                            </button>
                            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="collapseAll()">
                                <i class="fas fa-minus-square"></i>
                                <span>{{ __('Tout replier') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Chargement --}}
            <div x-show="loadingRole" class="aui-card py-10 text-center" style="color: var(--aui-text-muted);" x-cloak>
                <i class="fas fa-spinner fa-spin text-xl"></i>
                <p class="mt-2 text-xs">{{ __('Chargement des permissions...') }}</p>
            </div>

            {{-- Arborescence Modules -> Domaines -> Fonctionnalités -> Permissions --}}
            <div x-show="!loadingRole" class="space-y-3">
                <template x-for="mod in visibleModules" :key="mod.id">
                    <div class="aui-card overflow-hidden" :style="{ borderLeftWidth: '4px', borderLeftColor: mod.color || 'var(--aui-brand)' }">
                        <div class="aui-card-header cursor-pointer transition-colors hover:bg-[var(--aui-surface-hover)]"
                             @click="toggleModule(mod.id)">
                            <div class="flex flex-1 items-center gap-2.5">
                                <input type="checkbox"
                                       class="aui-checkbox"
                                       :id="'matrix-mod-' + mod.id"
                                       :disabled="!canEdit"
                                       :checked="isAllChecked(modulePermissionIds(mod))"
                                       x-effect="$el.indeterminate = isIndeterminate(modulePermissionIds(mod))"
                                       @click.stop
                                       @change="toggleGroup(modulePermissionIds(mod))">
                                <i class="fas text-xs"
                                   style="color: var(--aui-text-muted);"
                                   :class="isModuleOpen(mod.id) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <strong class="text-sm font-semibold" style="color: var(--aui-text);" x-text="mod.name"></strong>
                                <span class="aui-badge aui-badge-brand aui-tabular"
                                      x-text="countGranted(modulePermissionIds(mod)) + ' / ' + modulePermissionIds(mod).length"></span>
                            </div>
                        </div>

                        <div class="aui-card-body space-y-3 p-3.5" x-show="isModuleOpen(mod.id)" x-cloak>
                            <template x-for="domain in visibleDomainsForModule(mod)" :key="domain.id">
                                <div class="rounded-lg border p-3"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                        <label :for="'matrix-dom-' + domain.id" class="flex cursor-pointer items-center gap-2">
                                            <input type="checkbox"
                                                   class="aui-checkbox"
                                                   :id="'matrix-dom-' + domain.id"
                                                   :disabled="!canEdit"
                                                   :checked="isAllChecked(domainPermissionIds(domain))"
                                                   x-effect="$el.indeterminate = isIndeterminate(domainPermissionIds(domain))"
                                                   @change="toggleGroup(domainPermissionIds(domain))">
                                            <span class="text-sm font-semibold" style="color: var(--aui-text);" x-text="domain.name"></span>
                                            <span class="aui-badge aui-badge-neutral aui-tabular"
                                                  x-text="countGranted(domainPermissionIds(domain)) + ' / ' + domainPermissionIds(domain).length"></span>
                                        </label>

                                        <div class="flex flex-wrap items-center gap-1" x-show="canEdit">
                                            <button type="button"
                                                    class="aui-btn aui-btn-soft aui-btn-xs"
                                                    @click="grantPermissions(domainPermissionIds(domain))">
                                                {{ __('Tout') }}
                                            </button>
                                            <button type="button"
                                                    class="aui-btn aui-btn-secondary aui-btn-xs"
                                                    title="{{ __('Coche uniquement les permissions index-* et show-*') }}"
                                                    @click="applyDomainReadOnly(domain)">
                                                {{ __('Lecture seule') }}
                                            </button>
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-xs"
                                                    @click="revokePermissions(domainPermissionIds(domain))">
                                                {{ __('Aucun') }}
                                            </button>
                                        </div>
                                    </div>

                                    <div class="space-y-1.5 pl-2">
                                        <template x-for="feature in visibleFeaturesForDomain(domain, mod)" :key="feature.id">
                                            <div class="rounded-md border px-3 py-2"
                                                 style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <label :for="'matrix-feat-' + feature.id" class="flex cursor-pointer items-center gap-2 text-xs font-medium" style="color: var(--aui-text);">
                                                            <input type="checkbox"
                                                                   class="aui-checkbox"
                                                                   :id="'matrix-feat-' + feature.id"
                                                                   :disabled="!canEdit"
                                                                   :checked="isAllChecked(featurePermissionIds(feature))"
                                                                   x-effect="$el.indeterminate = isIndeterminate(featurePermissionIds(feature))"
                                                                   @change="toggleGroup(featurePermissionIds(feature))">
                                                            <span x-text="feature.name"></span>
                                                        </label>
                                                        <span class="aui-badge aui-badge-warning aui-tabular"
                                                              x-show="isIndeterminate(featurePermissionIds(feature))"
                                                              x-text="'partiel ' + countGranted(featurePermissionIds(feature)) + '/' + featurePermissionIds(feature).length">
                                                        </span>
                                                        <span class="aui-badge aui-badge-success aui-tabular"
                                                              x-show="isAllChecked(featurePermissionIds(feature))"
                                                              x-text="featurePermissionIds(feature).length + '/' + featurePermissionIds(feature).length">
                                                        </span>
                                                        <span class="text-xs" style="color: var(--aui-text-muted);"
                                                              x-show="feature.description"
                                                              x-text="feature.description"></span>
                                                    </div>

                                                    <button type="button"
                                                            class="aui-btn aui-btn-ghost aui-btn-xs"
                                                            @click="toggleFeature(feature.id)"
                                                            title="{{ __('Afficher/masquer les permissions atomiques') }}">
                                                        <span x-text="(feature.permissions || []).length + ' perm.'"></span>
                                                        <i class="fas" :class="isFeatureOpen(feature) ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                                    </button>
                                                </div>

                                                <div class="mt-2.5 grid grid-cols-1 gap-1.5 border-t pt-2.5 sm:grid-cols-2 md:grid-cols-3"
                                                     style="border-color: var(--aui-border);"
                                                     x-show="isFeatureOpen(feature)"
                                                     x-cloak>
                                                    <template x-for="perm in feature.permissions" :key="perm.id">
                                                        <label :for="'matrix-perm-' + feature.id + '-' + perm.id"
                                                               class="flex cursor-pointer items-center gap-2 rounded px-1.5 py-1 text-xs font-mono transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                               style="color: var(--aui-text-secondary);">
                                                            <input type="checkbox"
                                                                   class="aui-checkbox shrink-0"
                                                                   :id="'matrix-perm-' + feature.id + '-' + perm.id"
                                                                   :disabled="!canEdit"
                                                                   :checked="hasPermission(perm.id)"
                                                                   @change="togglePermission(perm.id)">
                                                            <span class="truncate" x-text="perm.name"></span>
                                                        </label>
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
                <div class="aui-card overflow-hidden"
                     x-show="visibleUnassignedPermissions.length > 0"
                     x-cloak>
                    <div class="aui-card-header cursor-pointer transition-colors hover:bg-[var(--aui-surface-hover)]"
                         @click="showUnassigned = !showUnassigned">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox"
                                   class="aui-checkbox"
                                   id="matrix-unassigned-all"
                                   :disabled="!canEdit"
                                   :checked="isAllChecked(unassignedPermissionIds())"
                                   x-effect="$el.indeterminate = isIndeterminate(unassignedPermissionIds())"
                                   @click.stop
                                   @change="toggleGroup(unassignedPermissionIds())">
                            <i class="fas text-xs"
                               style="color: var(--aui-text-muted);"
                               :class="showUnassigned || treeSearch.trim() !== '' ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                            <strong class="text-sm font-semibold" style="color: var(--aui-text);">{{ __('Permissions sans fonctionnalité') }}</strong>
                            <span class="aui-badge aui-badge-neutral aui-tabular"
                                  x-text="countGranted(unassignedPermissionIds()) + ' / ' + unassignedPermissionIds().length"></span>
                        </div>
                    </div>

                    <div class="aui-card-body p-3.5" x-show="showUnassigned || treeSearch.trim() !== ''" x-cloak>
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2 md:grid-cols-3">
                            <template x-for="perm in visibleUnassignedPermissions" :key="perm.id">
                                <label :for="'matrix-unassigned-perm-' + perm.id"
                                       class="flex cursor-pointer items-center gap-2 rounded px-1.5 py-1 text-xs font-mono transition-colors hover:bg-[var(--aui-surface-hover)]"
                                       style="color: var(--aui-text-secondary);">
                                    <input type="checkbox"
                                           class="aui-checkbox shrink-0"
                                           :id="'matrix-unassigned-perm-' + perm.id"
                                           :disabled="!canEdit"
                                           :checked="hasPermission(perm.id)"
                                           @change="togglePermission(perm.id)">
                                    <span class="truncate" x-text="perm.name"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="aui-card py-10 text-center text-xs"
                     style="color: var(--aui-text-muted);"
                     x-show="visibleModules.length === 0 && visibleUnassignedPermissions.length === 0"
                     x-cloak>
                    <i class="fas fa-search mb-2 text-lg"></i>
                    <div>{{ __('Aucune permission ne correspond aux critères actuels.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
