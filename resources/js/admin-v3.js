import Alpine from 'alpinejs';
import 'izimodal/css/iziModal.min.css';
import 'flatpickr/dist/flatpickr.min.css';
import iziModalPlugin from 'izimodal/js/iziModal.min.js';
import AsideMenu from './AsideMenu';
import { registerAlpineCrud } from './gapp-ui/registerAlpineCrud';
import { registerPkgGapp } from './pkg-gapp/registerPkgGapp';
import { permissionsMatrix } from './pkg-autorisation/permissionsMatrix';
import { IziModalAdapter } from './gapp-ui/core/IziModalAdapter';
import { Notifier } from './gapp-ui/core/Notifier';
import { initThemeSwitcher } from './core/themeSwitcher';

// Attacher iziModal sur l'instance globale jQuery (chargée avant Vite par AdminLTE)
if (window.jQuery && !window.jQuery.fn.iziModal) {
    if (typeof iziModalPlugin === 'function' && iziModalPlugin.length === 2) {
        iziModalPlugin(window, window.jQuery);
    } else if (typeof iziModalPlugin === 'function') {
        window.jQuery.fn.iziModal = iziModalPlugin;
    }
}

window.Alpine = Alpine;
registerAlpineCrud(Alpine);
registerPkgGapp(Alpine);
Alpine.data('permissionsMatrix', permissionsMatrix);

document.addEventListener('DOMContentLoaded', () => {
    AsideMenu.init();

    // Pré-initialiser iziModal AVANT Alpine.start() pour éviter tout double header
    IziModalAdapter.initAll();

    if (Array.isArray(window.notifications)) {
        window.notifications.forEach((notification) => {
            if (!notification?.message) return;
            switch (notification.type) {
                case 'success':
                    Notifier.success(notification.message);
                    break;
                case 'error':
                    Notifier.error(notification.message);
                    break;
                case 'warning':
                    Notifier.warning(notification.message);
                    break;
                default:
                    Notifier.info(notification.message);
                    break;
            }
        });
    }

    initThemeSwitcher();
    Alpine.start();
});
