import { LoadingIndicator } from "../components/LoadingIndicator";
import { NotificationHandler } from "../components/NotificationHandler";
import EventUtil from "../utils/EventUtil";

export class NotificationUI {
    static autoRefreshStarted = false;
    static customTableTimers = new Map();

    constructor(config, indexUI) {
        this.config = config;
        this.indexUI = indexUI;
        this.loader = new LoadingIndicator("#notificationUI");
        this.isTabActive = true; // ✅ On considère actif par défaut
        this.isCustomPollingInFlight = false;
        this.initVisibilityDetection(); // ➡️ Ajouter la détection
    }

    /**
     * Initialise les événements pour les notifications.
     */
    init() {
        this.loadNotifications();
        if (!NotificationUI.autoRefreshStarted) {
            this.startAutoRefresh();
            NotificationUI.autoRefreshStarted = true;
        }
        this.startCustomTableAutoRefresh();
    }

    /**
     * Lance un polling discret dédié pour les CRUDs configurés avec tableRefreshInterval (ex: 1000 ms)
     * sans affecter le polling global de 30 secondes des autres CRUDs.
     */
    startCustomTableAutoRefresh() {
        const intervalMs = Number(this.config?.tableRefreshInterval);
        if (!intervalMs || intervalMs <= 0) {
            return;
        }

        const is_xdebug = this.config.viewStateService.getVariable("app.is_xdebug");
        if (is_xdebug) {
            return;
        }

        const key = this.config.crudSelector || this.config.entity_name;
        if (!key) {
            return;
        }

        if (NotificationUI.customTableTimers.has(key)) {
            clearInterval(NotificationUI.customTableTimers.get(key));
            NotificationUI.customTableTimers.delete(key);
        }

        const timerId = setInterval(() => {
            const crudEl = document.querySelector(this.config.crudSelector);
            if (!crudEl) {
                clearInterval(timerId);
                NotificationUI.customTableTimers.delete(key);
                return;
            }

            if (!this.isTabActive || document.hidden || this.isCustomPollingInFlight) {
                return;
            }

            const isModalOpen = $(".dynamic-modal:visible").length > 0;
            const isInsideModal = $(crudEl).closest(".dynamic-modal").length > 0;

            // Pause le polling de la liste principale quand une modale dynamique est ouverte,
            // et pause le CRUD embarqué dans la modale quand celle-ci est fermée.
            if (!this.config.isMany && isModalOpen) {
                return;
            }
            if (isInsideModal && !isModalOpen) {
                return;
            }

            this.isCustomPollingInFlight = true;
            const req = this.indexUI.tableUI.loadListAction.loadEntities(undefined, {}, true);
            if (req && typeof req.always === "function") {
                req.always(() => {
                    this.isCustomPollingInFlight = false;
                });
            } else {
                this.isCustomPollingInFlight = false;
            }
        }, intervalMs);

        NotificationUI.customTableTimers.set(key, timerId);
    }

    /**
     * Lance un auto-refresh toutes les 5 secondes.
     */
    startAutoRefresh() {

        const is_xdebug = this.config.viewStateService.getVariable("app.is_xdebug");

        if(!is_xdebug){
            setInterval(() => {
                if (this.isTabActive) { // ✅ Ne charger que si l'onglet est actif
                    this.loadNotifications();
                    this.indexUI.tableUI.loadListAction.loadEntities(undefined, {},true);
                }
            }, 30000); // 30 secondes
        }
       
    }
    
    /**
     * Charge les notifications depuis le serveur.
     */
    loadNotifications() {
        if (!this.config.getUserNotificationsUrl) {
            return;
        }

        const dropdown = document.querySelector('#notificationDropdown');
        const wasOpen = dropdown && dropdown.getAttribute('aria-expanded') === 'true';

        // this.loader.show();

        $.ajax({
            url: this.config.getUserNotificationsUrl,
            method: "GET",
        })
        .done((html) => {
            this.updateNotificationUI(html);
            if (wasOpen) {
                const newDropdown = document.querySelector('#notificationDropdown');
                $(newDropdown).dropdown('show');
            }
        })
        .fail((xhr) => {
           
            const errorMessage = xhr.responseText || "Erreur lors du chargement des notifications.";
            console.log("NotificationUI : " + errorMessage);
            console.log(xhr);
            // il générer parfois une erreur 500
            // NotificationHandler.showAlert("error", "Erreur Notifications", errorMessage);
        })
        .always(() => {
            // this.loader.hide();
        });
    }

    /**
     * Met à jour l'UI avec le HTML reçu.
     * @param {string} html - HTML du composant notifications.
     */
    updateNotificationUI(html) {
        const container = document.querySelector("#notificationUI");
        if (!container) return;

        container.innerHTML = html;
    }

 

    /**
     * Initialise la détection de visibilité du navigateur.
     */
    initVisibilityDetection() {
        EventUtil.bindEvent('visibilitychange', document, () => {
            this.isTabActive = !document.hidden;
        });
    
        // window.addEventListener('focus', () => {
        //     this.isTabActive = true;
        // });
    
        // window.addEventListener('blur', () => {
        //     this.isTabActive = false;
        // });
    }
}
