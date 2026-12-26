import { Select2Adapter } from './Select2Adapter';

/**
 * Adaptateur générique d'iziModal pour les composants Alpine.js de gapp-ui.
 * Conserve l'UX SoliLMS (couleurs AdminLTE #17a2b8, plein écran, pile parent/enfant N-niveaux).
 *
 * IMPORTANT : iziModal doit être initialisé AVANT Alpine.start() (via initAll())
 * sur les conteneurs [data-gapp-modal], avec x-data placé à l'intérieur, afin
 * d'éviter tout double rendu de l'en-tête (.iziModal-header) lors du déplacement DOM.
 */
export class IziModalAdapter {
    static activeStack = [];
    static _escapeBound = false;

    /**
     * Enregistre un écouteur Escape unique fermant uniquement la modale au sommet de la pile.
     */
    static bindGlobalEscape() {
        if (IziModalAdapter._escapeBound) return;
        IziModalAdapter._escapeBound = true;

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || IziModalAdapter.activeStack.length === 0) {
                return;
            }
            const topEntry = IziModalAdapter.activeStack[IziModalAdapter.activeStack.length - 1];
            if (topEntry?.element) {
                IziModalAdapter.close(topEntry.element);
            }
        });
    }

    /**
     * Pré-initialise toutes les modales déclarées dans le document avant Alpine.start().
     */
    static initAll() {
        IziModalAdapter.bindGlobalEscape();
        document.querySelectorAll('[data-gapp-modal]').forEach((element) => {
            IziModalAdapter.ensureInit(element, {
                headerColor: element.dataset.headerColor || '#17a2b8',
                width: parseInt(element.dataset.width || '900', 10) || 900,
            });
        });
    }

    static isActiveUiModal(element) {
        return Boolean(element?.dataset?.auiModalName && window.Alpine?.store?.('activeUi'));
    }

    /**
     * Initialise iziModal sur un élément DOM de manière strictement idempotente.
     * @param {HTMLElement} element
     * @param {object} options
     */
    static ensureInit(element, options = {}) {
        if (IziModalAdapter.isActiveUiModal(element)) {
            const store = window.Alpine.store('activeUi');
            const name = element.dataset.auiModalName;
            const current = store.getModalMeta?.(name) || {};
            if (!current.title && options.title) {
                store.setModalMeta?.(name, { title: options.title });
            }
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.iziModal !== 'function') {
            if (!window.Alpine?.store?.('activeUi')) {
                console.error('[gapp-ui] iziModal ou jQuery non disponible.');
            }
            return;
        }

        IziModalAdapter.bindGlobalEscape();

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
            closeOnEscape: false,
            fullscreen: true,
            borderBottom: true,
            focusInput: false,
            transitionIn: 'fadeIn',
            transitionOut: 'fadeOut',
            overlayClose: options.overlayClose ?? true,
            autoOpen: false,
            onClosing: () => {
                IziModalAdapter.handleClosed(element);
            },
            onClosed: () => {
                IziModalAdapter.handleClosed(element);
                element.dispatchEvent(new CustomEvent('gapp:modal-closed', { bubbles: false }));
            },
        });
    }

    /**
     * Ouvre une modale iziModal et gère l'empilement visuel parent/enfant sans chevauchement d'overlay.
     * @param {HTMLElement} element
     * @param {object} options
     */
    static open(element, options = {}) {
        if (IziModalAdapter.isActiveUiModal(element)) {
            Select2Adapter.closeAll();
            const store = window.Alpine.store('activeUi');
            const name = element.dataset.auiModalName;
            const patch = {};
            if (options.title !== undefined) patch.title = options.title;
            if (options.subtitle !== undefined) patch.subtitle = options.subtitle;
            if (options.fullscreen !== undefined) patch.fullscreen = Boolean(options.fullscreen);
            store.setModalMeta?.(name, patch);
            store.openModal(name);
            IziModalAdapter.scrollToTop(element);
            return;
        }

        const $ = window.jQuery;
        if (!$ || !element) return;

        Select2Adapter.closeAll();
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
        let baseZ = parentEntry ? Math.max(options.zindex || 1050, parentEntry.zindex + 20) : (options.zindex || 1050);

        // [START] Compatibilité V1 -> V3 : bloc à supprimer après migration complète de V1 vers V3
        if (!parentEntry) {
            baseZ = IziModalAdapter.resolveV1BaseZ(element, baseZ);
        }
        // [END] Compatibilité V1 -> V3

        const dynamicZIndex = baseZ + depth * 20;

        if (parentEntry) {
            const $parent = $(parentEntry.element);
            parentEntry.wasFullscreen = $parent.hasClass('isFullscreen');
            parentEntry.originalColor = parentEntry.originalColor || '#17a2b8';
            $parent.iziModal('setHeaderColor', '#6c757d');
            if (!parentEntry.wasFullscreen) {
                $parent.iziModal('setFullscreen', true);
            }
        }

        if (!IziModalAdapter.activeStack.some((item) => item.element === element)) {
            IziModalAdapter.activeStack.push({
                element,
                parentEntry,
                zindex: dynamicZIndex,
                originalColor: options.headerColor || '#17a2b8',
            });
        }

        $el.iziModal('setZindex', dynamicZIndex);
        $el.iziModal('setHeaderColor', options.headerColor || '#17a2b8');
        $el.iziModal('open', { zindex: dynamicZIndex });

        // Force le z-index de l'élément modal au-dessus de son propre overlay (dynamicZIndex - 2)
        element.style.zIndex = String(dynamicZIndex);
        $el.css('z-index', dynamicZIndex);
        const instance = $el.data('iziModal');
        if (instance?.$overlay) {
            instance.$overlay.css('z-index', dynamicZIndex - 2);
        }
        if (instance?.$navigate) {
            instance.$navigate.css('z-index', dynamicZIndex - 1);
        }

        if (options.fullscreen) {
            $el.iziModal('setFullscreen', true);
        }

        IziModalAdapter.scrollToTop(element);
    }

    /**
     * Replace la barre de défilement de la modale tout en haut.
     * @param {HTMLElement} element
     */
    static scrollToTop(element) {
        if (!element) return;
        const reset = () => {
            element.scrollTop = 0;
            const wrap = element.closest('.iziModal-wrap');
            if (wrap) {
                wrap.scrollTop = 0;
            }
            const content = element.querySelector('.iziModal-content');
            if (content) {
                content.scrollTop = 0;
            }
            const body = element.querySelector('.iziModal-body');
            if (body) {
                body.scrollTop = 0;
            }
            const auiBody = element.querySelector('[data-aui-modal-body]');
            if (auiBody) {
                auiBody.scrollTop = 0;
            }
        };

        reset();
        if (typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(reset);
        }
        setTimeout(reset, 60);
    }

    /**
     * Restaure l'état d'une éventuelle modale parente à la fermeture.
     * @param {HTMLElement} element
     */
    static handleClosed(element) {
        Select2Adapter.closeAll();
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
        if (IziModalAdapter.isActiveUiModal(element)) {
            Select2Adapter.closeAll();
            window.Alpine.store('activeUi').closeModal(element.dataset.auiModalName);
            return;
        }

        Select2Adapter.closeAll();
        const $ = window.jQuery;
        if (!$ || !element) return;
        IziModalAdapter.handleClosed(element);
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('close');
        }
    }

    static setTitle(element, title) {
        if (IziModalAdapter.isActiveUiModal(element)) {
            window.Alpine.store('activeUi').setModalMeta?.(element.dataset.auiModalName, { title });
            return;
        }

        const $ = window.jQuery;
        if (!$ || !element) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('setTitle', title);
        }
    }

    static setSubtitle(element, subtitle) {
        if (IziModalAdapter.isActiveUiModal(element)) {
            window.Alpine.store('activeUi').setModalMeta?.(element.dataset.auiModalName, { subtitle });
            return;
        }

        const $ = window.jQuery;
        if (!$ || !element) return;
        const $el = $(element);
        if ($el.data('iziModal')) {
            $el.iziModal('setSubtitle', subtitle);
        }
    }

    static setLoading(element, isLoading) {
        if (!element) return;

        if (IziModalAdapter.isActiveUiModal(element)) {
            window.Alpine.store('activeUi').setModalMeta?.(element.dataset.auiModalName, {
                loading: Boolean(isLoading),
            });
            return;
        }

        let pill = element.querySelector('.gapp-modal-loading-pill');
        if (isLoading) {
            if (!pill) {
                pill = document.createElement('div');
                pill.className = 'gapp-modal-loading-pill';
                pill.setAttribute('aria-live', 'polite');
                pill.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i><span>Requête en cours...</span>';
                element.appendChild(pill);
            }
            pill.style.display = 'inline-flex';
        } else if (pill) {
            pill.style.display = 'none';
        }
    }

    // [START] Compatibilité V1 -> V3 : bloc à supprimer après migration complète de V1 vers V3
    static initIn(rootEl = document) {
        IziModalAdapter.bindGlobalEscape();
        const container = rootEl || document;
        container.querySelectorAll('[data-gapp-modal]').forEach((element) => {
            IziModalAdapter.ensureInit(element, {
                headerColor: element.dataset.headerColor || '#17a2b8',
                width: parseInt(element.dataset.width || '900', 10) || 900,
            });
        });
    }

    static resolveV1BaseZ(element, baseZ) {
        let maxVisibleV1Z = 0;
        document.querySelectorAll('.dynamic-modal, .iziModal').forEach((node) => {
            if (node === element) return;
            const style = window.getComputedStyle(node);
            if (style.display !== 'none' && style.visibility !== 'hidden') {
                const z = parseInt(style.zIndex, 10);
                if (!Number.isNaN(z) && z > maxVisibleV1Z) {
                    maxVisibleV1Z = z;
                }
            }
        });

        return maxVisibleV1Z > 0 ? Math.max(baseZ, maxVisibleV1Z + 20) : baseZ;
    }
    // [END] Compatibilité V1 -> V3
}
