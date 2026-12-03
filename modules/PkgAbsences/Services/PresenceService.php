<?php

namespace Modules\PkgAbsences\Services;

use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\Base\BasePresenceService;
use Modules\PkgApprenants\Services\GroupeService;

/**
 * Classe PresenceService pour gérer la persistance et l'initialisation des présences.
 */
class PresenceService extends BasePresenceService
{
    protected array $index_with_relations = ['apprenant', 'seanceFormation.seancePlanning.groupe', 'seanceFormation.seancePlanning.emploiTemps.formateur'];

    /**
     * Initialise de manière idempotente une ligne de présence (EN_ATTENTE) pour chaque apprenant actif du groupe.
     */
    public function initialiserPresencesPourSeance(SeanceFormation $seanceFormation): int
    {
        $planning = app(SeancePlanningService::class)->find((int) $seanceFormation->seance_planning_id);
        if (!$planning) {
            return 0;
        }

        $groupe = app(GroupeService::class)->find((int) $planning->groupe_id);
        if (!$groupe) {
            return 0;
        }

        $apprenants = $groupe->apprenants()->where('actif', true)->get();
        if ($apprenants->isEmpty()) {
            return 0;
        }

        $existants = $this->allQuery()
            ->where('seance_formation_id', $seanceFormation->id)
            ->pluck('apprenant_id')
            ->all();

        $crees = 0;
        foreach ($apprenants as $apprenant) {
            if (in_array($apprenant->id, $existants, true)) {
                continue;
            }

            $this->create([
                'seance_formation_id' => $seanceFormation->id,
                'apprenant_id' => $apprenant->id,
                'confirme_apprenant_at' => null,
                'est_present' => null,
            ]);
            $crees++;
        }

        return $crees;
    }

    /**
     * Marque automatiquement absents (est_present = false) les apprenants qui n'ont pas confirmé leur présence à la clôture.
     */
    public function marquerNonConfirmesAbsents(int $seanceFormationId): int
    {
        $presences = $this->allQuery()
            ->where('seance_formation_id', $seanceFormationId)
            ->whereNull('confirme_apprenant_at')
            ->whereNull('est_present')
            ->get();

        $count = 0;
        foreach ($presences as $presence) {
            $this->update($presence, ['est_present' => false]);
            $count++;
        }

        return $count;
    }
}
