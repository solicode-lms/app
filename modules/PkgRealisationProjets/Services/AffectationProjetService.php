<?php

namespace Modules\PkgRealisationProjets\Services;

use Modules\PkgQcm\Models\Qcm;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Services\Base\BaseAffectationProjetService;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetCalculTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetCrudTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetGetterTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetJobTrait;
use Modules\PkgRealisationProjets\Services\Traits\AffectationProjet\AffectationProjetWidgetTrait;

/**
 * Service métier AffectationProjet — architecture V3 (Base3Service / V1CompatibilityTrait) et traits métier.
 *
 * @gapp-version V3
 */
class AffectationProjetService extends BaseAffectationProjetService
{
    use AffectationProjetCrudTrait {
        createInstance as protected createAffectationInstance;
    }
    use AffectationProjetJobTrait;
    use AffectationProjetGetterTrait;
    use AffectationProjetCalculTrait;
    use AffectationProjetWidgetTrait;

    protected array $index_with_relations = [
        'projet',
        'groupe',
        'anneeFormation',
        'evaluateurs',
    ];

    public function createInstance(array $data = [])
    {
        $instance = $this->createAffectationInstance($data);

        if (!isset($data['seuil_blocage_minutes']) && is_null($instance->seuil_blocage_minutes)) {
            $instance->seuil_blocage_minutes = AffectationProjet::getMoyenneSeuilBlocage();
        }

        if (!isset($data['seuil_live_coding']) && is_null($instance->seuil_live_coding)) {
            $instance->seuil_live_coding = 50;
        }

        return $instance;
    }

    /**
     * Filtre les affectations de projets pour un QCM donné selon le formateur propriétaire du QCM
     * (utilisé par `scopeDataInEditContext` sur `AffectationQcmProjet.affectation_projet_id`).
     */
    public function getData(string $filter, $value)
    {
        if ($filter === 'qcm_id') {
            return $this->model::withScope(function () use ($value) {
                $query = $this->applyOwnershipScope($this->model->newQuery());
                $qcm = Qcm::find((int) $value);
                if ($qcm && $qcm->formateur_id) {
                    $query->whereHas('projet', static function ($projetQuery) use ($qcm): void {
                        $projetQuery->where('formateur_id', $qcm->formateur_id);
                    });
                }

                return $this->defaultSort($query)->get();
            });
        }

        return parent::getData($filter, $value);
    }
}
