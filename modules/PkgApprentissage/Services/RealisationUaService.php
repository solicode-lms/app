<?php

namespace Modules\PkgApprentissage\Services;

use Modules\PkgApprentissage\Services\Base\BaseRealisationUaService;
use Modules\PkgApprentissage\Services\Traits\RealisationUa\RealisationUaLifecycleTrait;
use Modules\PkgApprentissage\Services\Traits\RealisationUa\RealisationUaProgressionTrait;
use Modules\PkgApprentissage\Services\Traits\RealisationUa\RealisationUaStatsTrait;

/**
 * Service métier RealisationUa — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationUaService extends BaseRealisationUaService
{
    use RealisationUaLifecycleTrait;
    use RealisationUaProgressionTrait;
    use RealisationUaStatsTrait;

    protected array $index_with_relations = [
        'uniteApprentissage',
        'realisationMicroCompetence',
        'etatRealisationUa.sysColor',
    ];
}
