/**
 * Composant Alpine Shell Principal (Select filtrable Modèle, Exporter, Générer & Tiroir Guide rapide).
 */
export function studioShell(config = {}) {
    if (window.Alpine && window.Alpine.store('gappStudio')) {
        window.Alpine.store('gappStudio').bootstrap(config);
    }

    return {
        init() {
            if (window.Alpine && window.Alpine.store('activeUi')) {
                window.Alpine.store('activeUi').sidebarCollapsed = true;
            }
            this.$nextTick(() => this.initHeaderSelect());
            this.$watch('$store.gappStudio.selectedModelId', (val) => {
                const el = this.$refs?.modelSelect2;
                if (!el) return;
                el.value = String(val || '');
                if (el._auiBridge && typeof el._auiBridge.refresh === 'function') {
                    el._auiBridge.refresh();
                }
            });
        },

        initHeaderSelect() {
            const el = this.$refs?.modelSelect2;
            if (!el) return;

            el.value = String(this.$store.gappStudio.selectedModelId || '');

            if (window.GappUI?.Select2Adapter?.init) {
                window.GappUI.Select2Adapter.init(el, {
                    placeholder: 'Rechercher un modèle...',
                    allowClear: false,
                });
            }

            if (el.dataset.gappStudioBound !== '1') {
                el.dataset.gappStudioBound = '1';
                el.addEventListener('change', () => {
                    const chosenId = Number(el.value || 0);
                    if (chosenId > 0) {
                        this.$store.gappStudio.selectModel(chosenId);
                    }
                });
            }
        },
    };
}
