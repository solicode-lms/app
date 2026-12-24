<?php

namespace Modules\PkgRealisationProjets\Services;

use Modules\PkgRealisationProjets\Services\Base\BaseAffectationProjetService;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetCrudTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetJobTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetGetterTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetCalculTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetWidgetTrait;

/**
 * Classe AffectationProjetService pour gérer la persistance de l'entité AffectationProjet.
 * 
 * @uses AffectationProjetCrudTrait Gestion du cycle de vie (create, update, delete) et hooks CRUD.
 * @uses AffectationProjetJobTrait Gestion des jobs asynchrones et listeners.
 * @uses AffectationProjetGetterTrait Méthodes de récupération et scopes complexes.
 * @uses AffectationProjetCalculTrait Calculs et détermination de la date de lancement.
 * @uses AffectationProjetWidgetTrait Requêtes widgets Formateur.
 */
class AffectationProjetService extends BaseAffectationProjetService
{
    use AffectationProjetCrudTrait, 
        AffectationProjetJobTrait, 
        AffectationProjetGetterTrait,
        AffectationProjetCalculTrait,
        AffectationProjetWidgetTrait;

    protected array $index_with_relations = [
        'evaluateurs'
    ];

    public function createInstance(array $data = [])
    {
        $instance = parent::createInstance($data);

        if (!isset($data['seuil_blocage_minutes']) && is_null($instance->seuil_blocage_minutes)) {
            $instance->seuil_blocage_minutes = \Modules\PkgRealisationProjets\Models\AffectationProjet::getMoyenneSeuilBlocage();
        }

        if (!isset($data['seuil_live_coding']) && is_null($instance->seuil_live_coding)) {
            $instance->seuil_live_coding = 50;
        }

        return $instance;
    }
}
