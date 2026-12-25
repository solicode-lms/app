import { createStudioStore } from './studioStore';
import { studioShell } from './components/studioShell';
import { studioExplorer } from './components/studioExplorer';
import { studioWorkspace } from './components/studioWorkspace';
import { studioMetaModal } from './components/studioMetaModal';
import { studioCliDock } from './components/studioCliDock';

/**
 * Enregistre le Store et les 5 composants Alpine dédiés à Gapp Studio.
 */
export function registerPkgGapp(Alpine) {
    Alpine.store('gappStudio', createStudioStore());
    Alpine.data('gappStudioShell', studioShell);
    Alpine.data('gappStudioExplorer', studioExplorer);
    Alpine.data('gappStudioWorkspace', studioWorkspace);
    Alpine.data('gappStudioMetaModal', studioMetaModal);
    Alpine.data('gappStudioCliDock', studioCliDock);
}
