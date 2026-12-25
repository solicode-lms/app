/**
 * Composant Alpine Explorateur latéral Package -> Modèle.
 */
export function studioExplorer() {
    return {
        search: '',
        explorerFilter: 'all',
        collapsedPackages: {},

        get filteredCatalog() {
            const store = this.$store.gappStudio;
            const q = (this.search || '').trim().toLowerCase();

            return (store.catalog || [])
                .map((pkg) => {
                    const pkgMatches = pkg.name.toLowerCase().includes(q);
                    const models = (pkg.models || []).filter((m) => {
                        const isCustom = m.affichage_custom || m.traitement_custom;
                        if (this.explorerFilter === 'V3' && m.gapp_mode !== 'V3') return false;
                        if (this.explorerFilter === 'V1' && m.gapp_mode !== 'V1') return false;
                        if (this.explorerFilter === 'custom' && !isCustom) return false;
                        if (this.explorerFilter === 'dirty' && !store.isModelDirty(m.id)) return false;
                        if (q && !pkgMatches && !m.name.toLowerCase().includes(q)) return false;
                        return true;
                    });
                    return { ...pkg, models };
                })
                .filter((pkg) => pkg.models.length > 0);
        },

        togglePackageCollapse(pkgId) {
            this.collapsedPackages[pkgId] = !this.collapsedPackages[pkgId];
        },
    };
}
