import Swal from 'sweetalert2';

/**
 * Service centralisé de notifications toast et de confirmation UX pour gapp-ui.
 */
export class Notifier {
    /**
     * Affiche un toast non bloquant en haut à droite.
     * @param {'success'|'error'|'warning'|'info'} icon
     * @param {string} message
     */
    static toast(icon, message) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon,
            title: message,
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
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

    static error(message = "Une erreur s'est produite.") {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: message,
            confirmButtonText: 'OK',
            confirmButtonColor: '#17a2b8',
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
        });

        return Boolean(result.isConfirmed);
    }
}
