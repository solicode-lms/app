<?php

namespace Modules\PkgSessions\Controllers;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgSessions\Controllers\Base\BaseSessionFormationController;

class SessionFormationController extends BaseSessionFormationController
{
    /**
     * Ajoute les sources d'importation Web paramétrables (N1, N2, N3) aux données de l'index V3.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return array_merge(parent::indexViewData(), [
            'webImportSources' => $this->sessionFormationService->getWebImportSources(),
        ]);
    }

    /**
     * Affiche la page de prévisualisation différentielle (ajouts, modifications, suppressions) avant import Web.
     *
     * @DynamicPermissionIgnore
     */
    public function previewWebImport(string $niveau)
    {
        $this->authorizeAction('import');

        try {
            $preview = $this->sessionFormationService->previewWebImport($niveau);
        } catch (BlException $e) {
            return redirect()
                ->route('sessionFormations.index')
                ->with('error', $e->getMessage());
        }

        return view('PkgSessions::sessionFormation.custom.import-web-preview', [
            'preview' => $preview,
            'webImportSources' => $this->sessionFormationService->getWebImportSources(),
        ]);
    }

    /**
     * Applique l'importation Web (ajouts, mises à jour et suppressions autorisées) après confirmation.
     *
     * @DynamicPermissionIgnore
     */
    public function applyWebImport(string $niveau)
    {
        $this->authorizeAction('import');

        try {
            $result = $this->sessionFormationService->applyWebImport($niveau);
        } catch (BlException $e) {
            return redirect()
                ->route('sessionFormations.importWeb.preview', ['niveau' => $niveau])
                ->with('error', $e->getMessage());
        }

        $message = sprintf(
            'Importation %s terminée : %d ajouté(s), %d modifié(s), %d supprimé(s)%s.',
            $niveau,
            $result['added'],
            $result['updated'],
            $result['deleted'],
            $result['skipped_sessions'] > 0
                ? " ({$result['skipped_sessions']} session(s) conservée(s) car liée(s) à des projets)"
                : ''
        );

        return redirect()
            ->route('sessionFormations.index')
            ->with('success', $message);
    }
}
