<?php

namespace Modules\PkgCreationProjet\Services\Traits\MobilisationUa;

use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;

trait MobilisationUaRelationsTrait
{
    /**
     * Synchronise les tâches N2 (Prototype) et N3 (Projet) avec les UA mobilisées.
     */
    public function syncN2N3TasksWithMobilisedUa(int $projetId): void
    {
        $tacheService = new TacheService();

        // Récupérer toutes les tâches N2 et N3 du projet
        $taches = Tache::where('projet_id', $projetId)
            ->whereHas('phaseEvaluation', static function ($q) {
                $q->whereIn('code', ['N2', 'N3']);
            })
            ->get();

        // Mettre à jour les notes N2/N3 et synchroniser RealisationUaPrototype/Projet via hooks
        foreach ($taches as $tache) {
            $tacheService->update($tache->id, [
                'updated_at' => now(),
            ]);
        }
    }
}
