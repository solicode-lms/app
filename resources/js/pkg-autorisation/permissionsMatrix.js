import Swal from 'sweetalert2';
import { HttpClient } from '../gapp-ui/core/HttpClient';
import { Notifier } from '../gapp-ui/core/Notifier';

/**
 * Composant Alpine.js pour la matrice Droits & Permissions par Acteur.
 * Permet d'éditer les permissions Spatie d'un rôle par Module -> Domaine -> Fonctionnalité -> Permission atomique.
 */
export function permissionsMatrix(config = {}) {
    return {
        roles: Array.isArray(config.roles) ? config.roles : [],
        sysModules: Array.isArray(config.sysModules) ? config.sysModules : [],
        unassignedPermissions: Array.isArray(config.unassignedPermissions) ? config.unassignedPermissions : [],
        urls: config.urls || {},
        canEdit: Boolean(config.canEdit),

        selectedRoleId: null,
        roleSearch: '',
        treeSearch: '',
        treeFilter: 'all',

        originalPermissionIds: [],
        draftPermissionIds: [],

        openModuleIds: [],
        openFeatureIds: [],
        showUnassigned: false,

        copySourceRoleId: '',
        copyMode: 'replace',

        loadingRole: false,
        saving: false,

        init() {
            const requestedId = config.initialRoleId ? Number(config.initialRoleId) : null;
            const requestedRole = requestedId
                ? this.roles.find((role) => Number(role.id) === requestedId)
                : null;
            const defaultRole = requestedRole
                || this.roles.find((role) => role.name !== 'root')
                || this.roles[0]
                || null;

            if (defaultRole) {
                this.applyRoleSelection(defaultRole);
            }

            if (this.sysModules.length > 0) {
                this.openModuleIds = [Number(this.sysModules[0].id)];
            }
        },

        applyRoleSelection(role) {
            this.selectedRoleId = Number(role.id);
            const ids = Array.isArray(role.permission_ids)
                ? [...new Set(role.permission_ids.map(Number))]
                : [];
            this.originalPermissionIds = [...ids];
            this.draftPermissionIds = [...ids];
            this.copySourceRoleId = '';
        },

        get activeRole() {
            return this.roles.find((role) => Number(role.id) === Number(this.selectedRoleId)) || null;
        },

        get isRootRole() {
            return this.activeRole?.name === 'root';
        },

        get filteredRoles() {
            const q = this.roleSearch.trim().toLowerCase();
            if (!q) {
                return this.roles;
            }
            return this.roles.filter((role) => String(role.name || '').toLowerCase().includes(q));
        },

        get copyCandidateRoles() {
            return this.roles.filter((role) => Number(role.id) !== Number(this.selectedRoleId));
        },

        get draftSet() {
            return new Set(this.draftPermissionIds.map(Number));
        },

        get originalSet() {
            return new Set(this.originalPermissionIds.map(Number));
        },

        get diffSummary() {
            const draft = this.draftSet;
            const original = this.originalSet;
            let added = 0;
            let removed = 0;

            draft.forEach((id) => {
                if (!original.has(id)) {
                    added += 1;
                }
            });
            original.forEach((id) => {
                if (!draft.has(id)) {
                    removed += 1;
                }
            });

            return { added, removed };
        },

        get isDirty() {
            const { added, removed } = this.diffSummary;
            return added > 0 || removed > 0;
        },

        hasPermission(id) {
            return this.draftSet.has(Number(id));
        },

        togglePermission(id) {
            if (!this.canEdit) return;
            const numId = Number(id);
            if (this.draftSet.has(numId)) {
                this.draftPermissionIds = this.draftPermissionIds.filter((item) => Number(item) !== numId);
            } else {
                this.draftPermissionIds = [...new Set([...this.draftPermissionIds.map(Number), numId])];
            }
        },

        grantPermissions(ids) {
            if (!this.canEdit || !Array.isArray(ids) || ids.length === 0) return;
            const next = new Set(this.draftPermissionIds.map(Number));
            ids.forEach((id) => next.add(Number(id)));
            this.draftPermissionIds = Array.from(next);
        },

        revokePermissions(ids) {
            if (!this.canEdit || !Array.isArray(ids) || ids.length === 0) return;
            const toRemove = new Set(ids.map(Number));
            this.draftPermissionIds = this.draftPermissionIds
                .map(Number)
                .filter((id) => !toRemove.has(id));
        },

        countGranted(ids) {
            if (!Array.isArray(ids) || ids.length === 0) return 0;
            const set = this.draftSet;
            let count = 0;
            ids.forEach((id) => {
                if (set.has(Number(id))) {
                    count += 1;
                }
            });
            return count;
        },

        isAllChecked(ids) {
            return Array.isArray(ids) && ids.length > 0 && this.countGranted(ids) === ids.length;
        },

        isIndeterminate(ids) {
            if (!Array.isArray(ids) || ids.length === 0) return false;
            const count = this.countGranted(ids);
            return count > 0 && count < ids.length;
        },

        toggleGroup(ids) {
            if (!this.canEdit || !Array.isArray(ids) || ids.length === 0) return;
            if (this.isAllChecked(ids)) {
                this.revokePermissions(ids);
            } else {
                this.grantPermissions(ids);
            }
        },

        featurePermissionIds(feature) {
            return (feature?.permissions || []).map((perm) => Number(perm.id));
        },

        domainPermissionIds(domain) {
            const ids = [];
            (domain?.features || []).forEach((feature) => {
                (feature.permissions || []).forEach((perm) => ids.push(Number(perm.id)));
            });
            return [...new Set(ids)];
        },

        modulePermissionIds(mod) {
            const ids = [];
            (mod?.domains || []).forEach((domain) => {
                this.domainPermissionIds(domain).forEach((id) => ids.push(id));
            });
            return [...new Set(ids)];
        },

        unassignedPermissionIds() {
            return this.unassignedPermissions.map((perm) => Number(perm.id));
        },

        applyDomainReadOnly(domain) {
            if (!this.canEdit || !domain) return;
            const allIds = this.domainPermissionIds(domain);
            const readOnlyIds = [];
            (domain.features || []).forEach((feature) => {
                (feature.permissions || []).forEach((perm) => {
                    const name = String(perm.name || '');
                    if (name.startsWith('index-') || name.startsWith('show-')) {
                        readOnlyIds.push(Number(perm.id));
                    }
                });
            });

            const toRemove = new Set(allIds);
            const next = new Set(this.draftPermissionIds.map(Number).filter((id) => !toRemove.has(id)));
            readOnlyIds.forEach((id) => next.add(id));
            this.draftPermissionIds = Array.from(next);
        },

        isModuleOpen(moduleId) {
            if (this.treeSearch.trim() !== '') {
                return true;
            }
            return this.openModuleIds.includes(Number(moduleId));
        },

        toggleModule(moduleId) {
            const id = Number(moduleId);
            if (this.openModuleIds.includes(id)) {
                this.openModuleIds = this.openModuleIds.filter((item) => item !== id);
            } else {
                this.openModuleIds = [...this.openModuleIds, id];
            }
        },

        isFeatureOpen(feature) {
            const q = this.treeSearch.trim().toLowerCase();
            if (q !== '' && (feature.permissions || []).some((p) => String(p.name || '').toLowerCase().includes(q))) {
                return true;
            }
            return this.openFeatureIds.includes(Number(feature.id));
        },

        toggleFeature(featureId) {
            const id = Number(featureId);
            if (this.openFeatureIds.includes(id)) {
                this.openFeatureIds = this.openFeatureIds.filter((item) => item !== id);
            } else {
                this.openFeatureIds = [...this.openFeatureIds, id];
            }
        },

        expandAll() {
            this.openModuleIds = this.sysModules.map((mod) => Number(mod.id));
            this.showUnassigned = true;
        },

        collapseAll() {
            this.openModuleIds = [];
            this.openFeatureIds = [];
            this.showUnassigned = false;
        },

        matchesFeatureSearch(feature, domain, mod) {
            const q = this.treeSearch.trim().toLowerCase();
            if (!q) return true;

            if (String(mod?.name || '').toLowerCase().includes(q)) return true;
            if (String(mod?.slug || '').toLowerCase().includes(q)) return true;
            if (String(domain?.name || '').toLowerCase().includes(q)) return true;
            if (String(feature?.name || '').toLowerCase().includes(q)) return true;
            if (String(feature?.description || '').toLowerCase().includes(q)) return true;

            return (feature?.permissions || []).some((perm) =>
                String(perm.name || '').toLowerCase().includes(q)
            );
        },

        matchesFeatureFilter(feature, domain) {
            const ids = this.featurePermissionIds(feature);
            if (ids.length === 0) return false;

            switch (this.treeFilter) {
                case 'granted':
                    return this.isAllChecked(ids);
                case 'partial': {
                    if (this.isIndeterminate(ids)) return true;
                    const domainIds = this.domainPermissionIds(domain);
                    const domainHasPartialFeature = (domain?.features || []).some((f) =>
                        this.isIndeterminate(this.featurePermissionIds(f))
                    );
                    return this.isIndeterminate(domainIds) && !domainHasPartialFeature;
                }
                case 'missing':
                    return this.countGranted(ids) < ids.length;
                default:
                    return true;
            }
        },

        visibleFeaturesForDomain(domain, mod) {
            return (domain?.features || []).filter(
                (feature) => this.matchesFeatureSearch(feature, domain, mod)
                    && this.matchesFeatureFilter(feature, domain)
            );
        },

        visibleDomainsForModule(mod) {
            return (mod?.domains || []).filter(
                (domain) => this.visibleFeaturesForDomain(domain, mod).length > 0
            );
        },

        get visibleModules() {
            return this.sysModules.filter((mod) => this.visibleDomainsForModule(mod).length > 0);
        },

        get visibleUnassignedPermissions() {
            const q = this.treeSearch.trim().toLowerCase();
            return this.unassignedPermissions.filter((perm) => {
                if (q && !String(perm.name || '').toLowerCase().includes(q)) {
                    return false;
                }
                const checked = this.hasPermission(perm.id);
                if (this.treeFilter === 'granted') return checked;
                if (this.treeFilter === 'missing') return !checked;
                if (this.treeFilter === 'partial') return false;
                return true;
            });
        },

        async confirmDiscardChanges() {
            const result = await Swal.fire({
                title: 'Modifications non enregistrées',
                text: 'Vous avez des modifications en attente pour cet acteur. Voulez-vous les abandonner ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#17a2b8',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Abandonner et changer',
                cancelButtonText: 'Rester ici',
                reverseButtons: true,
                didOpen: (popup) => Notifier.elevateSwalContainer(popup),
            });

            return Boolean(result.isConfirmed);
        },

        async selectRole(roleId) {
            const targetId = Number(roleId);
            if (!targetId || targetId === Number(this.selectedRoleId) || this.loadingRole) {
                return;
            }

            if (this.isDirty) {
                const confirmed = await this.confirmDiscardChanges();
                if (!confirmed) {
                    return;
                }
            }

            const showUrl = this.urls.showTemplate?.replace(':id', String(targetId));
            if (!showUrl) {
                const fallbackRole = this.roles.find((r) => Number(r.id) === targetId);
                if (fallbackRole) {
                    this.applyRoleSelection(fallbackRole);
                }
                return;
            }

            this.loadingRole = true;
            try {
                const payload = await HttpClient.get(showUrl);
                if (payload?.role) {
                    const idx = this.roles.findIndex((r) => Number(r.id) === Number(payload.role.id));
                    if (idx !== -1) {
                        this.roles[idx] = { ...this.roles[idx], ...payload.role };
                    }
                    this.applyRoleSelection(payload.role);
                    const url = new URL(window.location.href);
                    url.searchParams.set('role_id', String(targetId));
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (error) {
                Notifier.error(error.message || 'Impossible de charger les permissions du rôle.');
            } finally {
                this.loadingRole = false;
            }
        },

        copyFromRole() {
            if (!this.canEdit || !this.copySourceRoleId) return;
            const source = this.roles.find((role) => Number(role.id) === Number(this.copySourceRoleId));
            if (!source) return;

            const sourceIds = Array.isArray(source.permission_ids) ? source.permission_ids.map(Number) : [];
            if (this.copyMode === 'merge') {
                this.grantPermissions(sourceIds);
            } else {
                this.draftPermissionIds = [...new Set(sourceIds)];
            }

            Notifier.info(`Droits de « ${source.name} » appliqués en brouillon. Cliquez sur Enregistrer pour valider.`);
        },

        resetChanges() {
            this.draftPermissionIds = [...this.originalPermissionIds];
        },

        async save() {
            if (!this.canEdit || !this.selectedRoleId || this.saving || !this.isDirty) {
                return;
            }

            const updateUrl = this.urls.updateTemplate?.replace(':id', String(this.selectedRoleId));
            if (!updateUrl) return;

            this.saving = true;
            try {
                const payload = await HttpClient.put(updateUrl, {
                    permission_ids: this.draftPermissionIds.map(Number),
                });

                const savedIds = Array.isArray(payload?.role?.permission_ids)
                    ? payload.role.permission_ids.map(Number)
                    : [...this.draftPermissionIds.map(Number)];

                this.originalPermissionIds = [...savedIds];
                this.draftPermissionIds = [...savedIds];

                const idx = this.roles.findIndex((r) => Number(r.id) === Number(this.selectedRoleId));
                if (idx !== -1) {
                    this.roles[idx] = { ...this.roles[idx], permission_ids: [...savedIds] };
                }

                Notifier.success(payload?.message || 'Permissions mises à jour avec succès.');
            } catch (error) {
                Notifier.error(error.message || 'Erreur lors de la sauvegarde des permissions.');
            } finally {
                this.saving = false;
            }
        },
    };
}
