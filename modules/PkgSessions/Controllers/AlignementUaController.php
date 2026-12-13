<?php


namespace Modules\PkgSessions\Controllers;

use Modules\PkgSessions\Controllers\Base\BaseAlignementUaController;

class AlignementUaController extends BaseAlignementUaController
{
    /**
     * Retourne les valeurs par défaut et les unités d'apprentissage non alignées pour `entityFormModal`.
     */
    public function create()
    {
        $this->authorizeAction('create');
        $owned = $this->resolveOwnedFormConfig();

        $uaNonAlignees = $this->uniteApprentissageService
            ->uniteApprentissageNonAligneeQuery()
            ->get()
            ->map(fn ($ua) => [
                'id' => $ua->id,
                'toString' => (string) $ua,
            ])
            ->values();

        return response()->json([
            'item' => array_merge($this->defaultFormFields(), $owned['defaults']),
            'lockedFields' => $owned['lockedFields'],
            'options' => [
                'unite_apprentissage_id' => $uaNonAlignees,
            ],
        ]);
    }
}
