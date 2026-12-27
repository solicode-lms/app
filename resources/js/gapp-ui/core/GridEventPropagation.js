/**
 * Détermine si une grille `dataGrid` doit se rafraîchir suite à un événement
 * `gapp:saved` ou `gapp:deleted` (même canal, parent ou onglet frère `EditHasMany`).
 *
 * @param {{ entity?: string, channel?: string, mode?: string }} detail
 * @param {{ entity?: string, channel?: string, isMany?: boolean, scope?: Record<string, any> }} gridContext
 * @returns {'self' | 'parent' | 'sibling' | null}
 */
export function shouldRefreshFromChildEvent(detail, gridContext) {
    if (!detail || !gridContext) {
        return null;
    }

    const matchesSelf = detail.channel
        ? detail.channel === gridContext.channel
        : detail.entity === gridContext.entity;

    if (matchesSelf) {
        if (detail.mode === 'inline') {
            return null;
        }
        return 'self';
    }

    if (typeof detail.channel === 'string' && detail.channel.includes('.')) {
        const dotIdx = detail.channel.lastIndexOf('.');
        const parentPrefix = detail.channel.slice(0, dotIdx);
        const hasValidScope = Object.values(gridContext.scope || {}).some(
            (v) => v !== null && v !== undefined && v !== ''
        );

        if (
            gridContext.channel === parentPrefix
            || (Boolean(gridContext.isMany) && gridContext.entity === parentPrefix && hasValidScope)
        ) {
            return 'parent';
        }

        if (
            Boolean(gridContext.isMany)
            && gridContext.channel !== detail.channel
            && gridContext.channel.startsWith(`${parentPrefix}.`)
            && !gridContext.channel.slice(parentPrefix.length + 1).includes('.')
            && hasValidScope
        ) {
            return 'sibling';
        }
    }

    return null;
}
