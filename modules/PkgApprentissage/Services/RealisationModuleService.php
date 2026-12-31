<?php

namespace Modules\PkgApprentissage\Services;

use Modules\PkgApprentissage\Services\Base\BaseRealisationModuleService;
use Modules\PkgApprentissage\Services\Traits\RealisationModule\RealisationModuleProgressionTrait;
use Modules\PkgApprentissage\Services\Traits\RealisationModule\RealisationModuleScopeTrait;
use Modules\PkgApprentissage\Services\Traits\RealisationModule\RealisationModuleStatsTrait;

/**
 * Service métier RealisationModule — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationModuleService extends BaseRealisationModuleService
{
    use RealisationModuleScopeTrait;
    use RealisationModuleProgressionTrait;
    use RealisationModuleStatsTrait;

    protected array $index_with_relations = [
        'module',
        'apprenant',
        'etatRealisationModule.sysColor',
        'realisationCompetences.realisationMicroCompetences',
    ];
}
