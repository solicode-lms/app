/**
 * Helpers de regroupement, filtrage et rendu d'impact pour l'onglet Audit Custom & Verrous.
 */

export function buildAuditEntries(audit = {}) {
    const unlocked = Array.isArray(audit.unlocked_base_files) ? audit.unlocked_base_files : [];
    const unlockedSet = new Set(unlocked);
    const affichage = (Array.isArray(audit.custom_view_files) ? audit.custom_view_files : (audit.affichage_files || []))
        .filter((p) => !unlockedSet.has(p));
    const traitement = (Array.isArray(audit.custom_code_files) ? audit.custom_code_files : (audit.traitement_files || []))
        .filter((p) => !unlockedSet.has(p));

    const validatedMeta = audit.validated_files_meta && typeof audit.validated_files_meta === 'object'
        ? audit.validated_files_meta
        : {};
    const fileAuditMeta = audit.file_audit_meta && typeof audit.file_audit_meta === 'object'
        ? audit.file_audit_meta
        : {};

    const toEntry = (path, category) => {
        const clean = String(path || '');
        const idx = clean.lastIndexOf('/');
        const basename = idx === -1 ? clean : clean.slice(idx + 1);
        const dir = idx === -1 ? '' : clean.slice(0, idx);
        const lower = clean.toLowerCase();
        const lang = lower.endsWith('.blade.php') ? 'Blade' : (lower.endsWith('.php') ? 'PHP' : 'Code');
        const valMeta = category !== 'unlocked' ? (validatedMeta[clean] || null) : null;
        const execMeta = fileAuditMeta[clean] || {};

        return {
            path: clean,
            basename,
            dir,
            category,
            lang,
            validated: Boolean(valMeta?.validated),
            validationDate: valMeta?.date || null,
            validationReason: valMeta?.reason || null,
            executionStatus: execMeta.execution_status || (category === 'unlocked' ? 'unlocked_base' : 'executed_with_parent'),
            parentBehavior: execMeta.parent_behavior || '',
            gappChangesExecuted: execMeta.gapp_changes_executed ?? null,
            badgeLabel: execMeta.badge_label || (category === 'unlocked' ? 'Lock ouvert' : lang),
            summaryFr: execMeta.summary_fr || '',
            details: execMeta.details || {},
        };
    };

    return {
        affichage: affichage.map((p) => toEntry(p, 'affichage')),
        traitement: traitement.map((p) => toEntry(p, 'traitement')),
        unlocked: unlocked.map((p) => toEntry(p, 'unlocked')),
    };
}

export function buildAuditGroups(audit = {}, filter = 'all') {
    const entries = buildAuditEntries(audit);

    const applySubFilter = (files) => {
        if (filter === 'validated') return files.filter((f) => f.validated);
        if (filter === 'blocked') {
            return files.filter((f) => ['replaces_parent', 'partial_parent', 'orphan_not_executed', 'unlocked_base'].includes(f.executionStatus));
        }
        return files;
    };

    const groups = [
        {
            key: 'affichage',
            label: 'Custom View (Affichage Blade)',
            icon: 'fa-palette',
            color: 'var(--aui-brand)',
            files: applySubFilter(entries.affichage),
        },
        {
            key: 'traitement',
            label: 'Custom Code (Override développeur)',
            icon: 'fa-cogs',
            color: 'var(--aui-status-info-text)',
            files: applySubFilter(entries.traitement),
        },
        {
            key: 'unlocked',
            label: 'Fichiers Base* avec Lock retiré',
            icon: 'fa-unlock-alt',
            color: 'var(--aui-status-danger-text)',
            files: filter === 'validated' ? [] : entries.unlocked,
        },
    ];

    return groups.filter((g) => {
        if (g.files.length === 0) return false;
        if (['affichage', 'traitement', 'unlocked'].includes(filter) && g.key !== filter) return false;
        return true;
    });
}

export function executionBadgeClass(status) {
    switch (status) {
        case 'executed_with_parent':
            return 'aui-badge-success';
        case 'partial_parent':
        case 'replaces_parent':
            return 'aui-badge-warning';
        case 'unlocked_base':
            return 'aui-badge-danger';
        default:
            return 'aui-badge-neutral';
    }
}
