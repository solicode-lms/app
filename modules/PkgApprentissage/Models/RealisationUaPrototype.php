<?php


namespace Modules\PkgApprentissage\Models;
use Modules\PkgApprentissage\Models\Base\BaseRealisationUaPrototype;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

class RealisationUaPrototype extends BaseRealisationUaPrototype
{


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        // Colonne dynamique : realisation_projet_id
        $sql = "SELECT rt.realisation_projet_id
                FROM realisation_taches rt
                WHERE rt.id = realisation_ua_prototypes.realisation_tache_id";
        static::addDynamicAttribute('realisation_projet_id', $sql);
    }

    protected static function booted()
    {
        static::saving(function ($model) {
            // Charger la tâche liée
            $tache =  \Modules\PkgRealisationTache\Models\RealisationTache::find($model->realisation_tache_id);

            // Récupérer l’état actuel de la tâche (et son workflow)
            $etat = $tache?->etatRealisationTache;
            $workflow = $etat?->workflowTache;

            if (!$workflow) return;

            // Récupérer une seule fois l’ordre de IN_PROGRESS
            static $ordreInProgress = null;
            if (is_null($ordreInProgress)) {
                $ordreInProgress = \Modules\PkgRealisationTache\Models\WorkflowTache::where('code', WorkflowTacheEnum::IN_PROGRESS->value)->value('ordre')
                    ?? WorkflowTacheEnum::IN_PROGRESS->defaultOrdre();
            }

            // Affecter date_debut si ordre de workflow ≥ IN_PROGRESS
            if (is_null($model->date_debut) && $workflow->ordre >= $ordreInProgress) {
                $model->date_debut = now();
            }

            // Affecter date_fin si code de workflow = APPROVED
            if (is_null($model->date_fin) && $workflow->code === WorkflowTacheEnum::APPROVED->value) {
                $model->date_fin = now();
            }

            // Toujours mettre à jour dernier_update si colonne présente
            if (in_array('dernier_update', $model->getFillable())) {
                $model->dernier_update = now();
            }
        });
    }

}
