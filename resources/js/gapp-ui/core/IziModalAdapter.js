/**
 * Adaptateur générique d'iziModal pour les composants Alpine.js de gapp-ui.
 * Conserve l'UX SoliLMS (couleurs AdminLTE #17a2b8, plein écran, pile parent/enfant).
 *
 * IMPORTANT : iziModal doit être initialisé AVANT Alpine.start() (via initAll())
 * sur les conteneurs [data-gapp-modal], avec x-data placé à l'intérieur, afin
 * d'éviter tout double rendu de l'en-tête (.iziModal-header) lors du déplacement DOM.
 */
export class IziModalAdapter {
    static activeStack = [];

    /**
     * Pré-initialise toutes les modales déclarées dans le document avant Alpine.start().
     */
    static initAll() {
        document.querySelectorAll('[data-gapp-modal]').forEach((element) => {
            IziModalAdapter.ensureInit(element, {
                headerColor: element.dataset.headerColor || '#17a2b8',
                width: parseInt(element.dataset.width || '900', 10) || 900,
            });
        });
    }

    /**
     * Initialise iziModal sur un élément DOM de manière strictement idempotente.
     * @param {HTMLElement} element
     * @param {object} options
     */
    static ensureInit(element, options = {}) {
        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.iziModal !== 'function') {
            console.error('[gapp-ui] iziModal ou jQuery non disponible.');
            return;
        }

        if (!element || element.dataset.gappModalInitialized === '1' || $(element).data('iziModal')) {
            return;
        }

        element.dataset.gappModalInitialized = '1';

        $(element).iziModal({
            title: options.title || '',
            subtitle: options.subtitle || '',
            headerColor: options.headerColor || '#17a2b8',
            width: options.width || 900,
            minHeight: options.minHeight || 260,
            padding: options.padding ?? 20,
            radius: options.radius ?? 10,
            zindex: options.zindex || 1050,
            appendTo: 'body',
            closeButton: true,
            fullscreen: true,
            borderBottom: true,
            focusInput: false,
            transitionIn: 'fadeIn',
            transitionOut: 'fadeOut',
            overlayClose: options.overlayClose ?? true,
            autoOpen: false,
            onClosed: () => {
                IziModalAdapter.handleClosed(element);
                element.dispatchEvent(new CustomEvent('gapp:modal-closed', { bubbles: false }));
            },
        });
    }

    /**
     * Ouvre une modale iziModal et gère l'empilement visuel parent/enfant.
     * @param {HTMLElement} element
     * @param {object} options
     */
    static open(element, options = {}) {
        const $ = window.jQuery;
        if (!$ || !element) return;

        IziModalAdapter.ensureInit(element, options);
        const $el = $(element);

        if (options.title !== undefined) {
            $el.iziModal('setTitle', options.title);
        }
        if (options.subtitle !== undefined) {
            $el.iziModal('setSubtitle', options.subtitle);
        }

        const openModals = IziModalAdapter.activeStack.filter((item) => item.element !== element);
        const parentEntry = openModals.length > 0 ? openModals[openModals.length - 1] : null;
        const depth = openModals.length;
        const dynamicZIndex = (options.zindex || 1050) + depth * 10;

        if (parentEntry) {
            const $parent = $(parentEntry.element);
            parentEntry.wasFullscreen = $parent.hasClass('isFullscreen');
            parentEntry.originalColor = options.headerColor || '#17a2b8';
            $parent.iziModal('setHeaderColor', '#6c757d');
            if (!parentEntry.wasFullscreen) {
                $parent.iziModal('setFullscreen', true);
            }
        }

        if (!IziModalAdapter.activeStack.some((item) => item.element === element)) {
            IziModalAdapter.activeStack.push({ element, parentEntry, zindex: dynamicZIndex });
        }

        $el.iziModal('setZindex', dynamicZIndex);
        $el.iziModal('setHeaderColor', options.headerColor || '#17a2b8');
        $el.iziModal('open');

        if (options.fullscreen) {
            $el.iziModal('setFullscreen', true);
        }
    }

    /**
     * Restaure l'état d'une éventuelle modale parente à la fermeture.
     * @param {HTMLElement} element
     */
    static handleClosed(element) {
        const $ = window.jQuery;
        const index = IziModalAdapter.activeStack.findIndex((item) => item.element === element);
        if (index === -1) return;

        const [closedEntry] = IziModalAdapter.activeStack.splice(index, 1);
        if ($ && closedEntry?.parentEntry?.element) {
            const $parent = $(closedEntry.parentEntry.element);
            if ($parent.data('iziModal')) {
                $parent.iziModal('setHeaderColor', closedEntry.parentEntry.originalColor || '#17a2b8');
                if (!closedEntry.parentEntry.wasFullscreen) {
                    $parent.iziModal('setFullscreen', false);
                }
            }
        }
    }

    static close(element) {
        const $ = window.jQuery;
        if (!$ || !element) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('close');
        }
    }

    static setTitle(element, title) {
        const $ = window.jQuery;
        if (!$ || !element) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('setTitle', title);
        }
    }

    static setLoading(element, isLoading) {
        const $ = window.jQuery;
        if (!$ || !element) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal(isLoading ? 'startLoading' : 'stopLoading');
        }
    }
}
