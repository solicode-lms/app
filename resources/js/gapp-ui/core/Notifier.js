import Swal from 'sweetalert2';

/**
 * Normalise un message (pouvant contenir du HTML léger type `</br>`, `<br>`, `<p>`, `<ul>/<li>`)
 * en texte brut multi-lignes sûr (XSS-safe pour `x-text` + `whitespace-pre-line`).
 *
 * @param {unknown} value
 * @returns {string}
 */
export function normalizeNotificationText(value) {
    if (value === null || value === undefined) {
        return '';
    }

    const raw = String(value);
    if (raw === '') {
        return '';
    }

    const withBreaks = raw
        .replace(/\r\n?/g, '\n')
        .replace(/<\s*\/?\s*br\s*\/?\s*>/gi, '\n')
        .replace(/<\s*li[^>]*>/gi, '\n• ')
        .replace(/<\s*\/\s*li\s*>/gi, '\n')
        .replace(/<\s*\/\s*(p|div|h[1-6]|ul|ol)\s*>/gi, '\n')
        .replace(/<\s*(p|div|ul|ol)[^>]*>/gi, '\n');

    let plain = withBreaks;
    if (typeof DOMParser !== 'undefined') {
        try {
            const doc = new DOMParser().parseFromString(withBreaks, 'text/html');
            plain = doc.body?.textContent ?? withBreaks;
        } catch (_) {
            plain = withBreaks.replace(/<[^>]*>/g, '');
        }
    } else {
        plain = withBreaks.replace(/<[^>]*>/g, '');
    }

    return plain
        .replace(/\r\n?/g, '\n')
        .replace(/[ \t]+\n/g, '\n')
        .replace(/\n[ \t]+/g, '\n')
        .replace(/[ \t]{2,}/g, ' ')
        .replace(/\n{2,}/g, '\n')
        .trim();
}

/**
 * Service centralisé de notifications toast et de confirmation UX pour gapp-ui.
 */
export class Notifier {
    /**
     * Calcule un z-index supérieur à toute modale ouverte (iziModal / V1 / Bootstrap).
     * @returns {number}
     */
    static resolveTopZIndex() {
        let maxZ = 200000;
        if (typeof document === 'undefined') {
            return maxZ;
        }

        document.querySelectorAll('.iziModal, .dynamic-modal, .modal.show').forEach((node) => {
            const z = parseInt(window.getComputedStyle(node).zIndex, 10);
            if (!Number.isNaN(z) && z >= maxZ) {
                maxZ = z + 100;
            }
        });

        return maxZ;
    }

    static elevateSwalContainer(popup) {
        const container = popup?.closest('.swal2-container');
        if (container) {
            container.style.zIndex = String(Notifier.resolveTopZIndex());
        }
    }

    /**
     * Affiche un toast non bloquant en haut à droite.
     * @param {'success'|'error'|'warning'|'info'} icon
     * @param {string} message
     */
    static toast(icon, message) {
        const cleanMessage = normalizeNotificationText(message);
        const activeUi = typeof window !== 'undefined' ? window.Alpine?.store?.('activeUi') : null;
        if (activeUi && typeof activeUi.notify === 'function') {
            activeUi.notify({
                type: icon === 'error' ? 'danger' : icon,
                message: cleanMessage,
            });
            return;
        }

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon,
            title: cleanMessage,
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
            didOpen: (popup) => Notifier.elevateSwalContainer(popup),
        });
    }

    static success(message = 'Opération réalisée avec succès.') {
        Notifier.toast('success', message);
    }

    static info(message) {
        Notifier.toast('info', message);
    }

    static warning(message) {
        Notifier.toast('warning', message);
    }

    static error(message = "Une erreur s'est produite.", details = '') {
        const cleanMessage = normalizeNotificationText(message);
        const cleanDetails = normalizeNotificationText(details);
        const activeUi = typeof window !== 'undefined' ? window.Alpine?.store?.('activeUi') : null;
        if (activeUi && typeof activeUi.notify === 'function') {
            activeUi.notify({
                type: 'danger',
                title: 'Erreur',
                message: cleanMessage,
                details: cleanDetails,
                duration: 8000,
            });
            return;
        }

        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: cleanMessage,
            confirmButtonText: 'OK',
            confirmButtonColor: '#17a2b8',
            didOpen: (popup) => Notifier.elevateSwalContainer(popup),
        });
    }

    /**
     * Affiche une boîte de confirmation avant une suppression.
     * @param {{ title?: string, text?: string, confirmButtonText?: string, cancelButtonText?: string }} options
     * @returns {Promise<boolean>}
     */
    static async confirmDelete(options = {}) {
        const result = await Swal.fire({
            title: options.title || 'Confirmer la suppression',
            text: options.text || 'Cette action est irréversible. Voulez-vous continuer ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: options.confirmButtonText || 'Oui, supprimer',
            cancelButtonText: options.cancelButtonText || 'Annuler',
            reverseButtons: true,
            didOpen: (popup) => Notifier.elevateSwalContainer(popup),
        });

        return Boolean(result.isConfirmed);
    }
}
