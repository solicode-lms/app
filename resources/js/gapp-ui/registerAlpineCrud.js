import { dataGrid } from './alpine/dataGrid';
import { entityFormModal } from './alpine/entityFormModal';
import { entityDetailModal } from './alpine/entityDetailModal';
import { HttpClient } from './core/HttpClient';
import { IziModalAdapter } from './core/IziModalAdapter';
import { Notifier } from './core/Notifier';
import { RichTextAdapter } from './core/RichTextAdapter';
import { Select2Adapter } from './core/Select2Adapter';
import { DateTimeAdapter } from './core/DateTimeAdapter';
import { UrlQuerySync } from './core/UrlQuerySync';
import { TraitementPoller } from './core/TraitementPoller';
import { FieldHandlerRegistry } from './core/FieldHandlerRegistry';

/**
 * Enregistre le store `context` et les composants réutilisables gapp-ui auprès d'Alpine.js.
 * @param {import('alpinejs').Alpine} Alpine
 */
export function registerAlpineCrud(Alpine) {
    let initialContext = {};
    const contextEl = document.getElementById('gapp-ui-context');
    if (contextEl && contextEl.textContent) {
        try {
            initialContext = JSON.parse(contextEl.textContent);
        } catch {
            initialContext = {};
        }
    }

    Alpine.store('context', initialContext);

    Alpine.data('dataGrid', dataGrid);
    Alpine.data('entityFormModal', entityFormModal);
    Alpine.data('entityDetailModal', entityDetailModal);

    window.GappHandlers = FieldHandlerRegistry;
    window.GappUI = {
        HttpClient,
        IziModalAdapter,
        Notifier,
        RichTextAdapter,
        Select2Adapter,
        DateTimeAdapter,
        UrlQuerySync,
        TraitementPoller,
        Handlers: FieldHandlerRegistry,
    };
}
