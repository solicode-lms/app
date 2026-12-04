/**
 * Adaptateur générique d'iziModal pour les composants Alpine.js de gapp-ui.
 * Conserve l'UX SoliLMS (couleurs AdminLTE #17a2b8, plein écran, pile parent/enfant).
 */
export class IziModalAdapter {
    static activeStack = [];

    /**
     * Initialise iziModal sur un élément DOM s'il ne l'est pas encore.
     * @param {HTMLElement} element
     * @param {object} options
     */
    static ensureInit(element, options = {}) {
        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.iziModal !== 'function') {
            console.error('[gapp-ui] iziModal ou jQuery non disponible.');
            return;
        }

        const $el = $(element);
        if ($el.data('iziModal')) {
            return;
        }

        const onClosedCallback = options.onClosed;

        $el.iziModal({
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
                if (typeof onClosedCallback === 'function') {
                    onClosedCallback();
                }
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
        if (!$) return;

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
            IziModalAdapter.activeStack.push({ element, parentEntry });
        }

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
        if (!$) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('close');
        }
    }

    static setTitle(element, title) {
        const $ = window.jQuery;
        if (!$) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('setTitle', title);
        }
    }

    static setLoading(element, isLoading) {
        const $ = window.jQuery;
        if (!$) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal(isLoading ? 'startLoading' : 'stopLoading');
        }
    }
}
