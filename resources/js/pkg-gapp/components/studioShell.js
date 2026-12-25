/**
 * Composant Alpine Shell Principal (Header Select2 Modèle, Exporter, Générer & Tiroir Guide rapide).
 */
export function studioShell(config = {}) {
    if (window.Alpine && window.Alpine.store('gappStudio')) {
        window.Alpine.store('gappStudio').bootstrap(config);
    }

    return {
        init() {
            if (document.body) {
                document.body.classList.add('sidebar-collapse');
            }
            this.$nextTick(() => this.initHeaderSelect2());
            this.$watch('$store.gappStudio.selectedModelId', (val) => {
                const el = this.$refs?.modelSelect2;
                const $ = window.jQuery;
                if (el && $ && $.fn?.select2 && $(el).hasClass('select2-hidden-accessible')) {
                    $(el).val(String(val || '')).trigger('change.select2');
                }
            });
        },

        initHeaderSelect2() {
            const el = this.$refs?.modelSelect2;
            const $ = window.jQuery;
            if (!el || !$ || !$.fn?.select2) return;

            const $el = $(el);
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                theme: 'bootstrap4',
                width: '260px',
                placeholder: 'Rechercher un modèle...',
            });
            $el.val(String(this.$store.gappStudio.selectedModelId || '')).trigger('change.select2');
            $el.off('select2:select.gappstudio').on('select2:select.gappstudio', (e) => {
                const chosenId = Number(e?.params?.data?.id || 0);
                if (chosenId > 0) {
                    this.$store.gappStudio.selectModel(chosenId);
                }
            });
        },
    };
}
