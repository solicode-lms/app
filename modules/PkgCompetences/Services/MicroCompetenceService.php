<?php

namespace Modules\PkgCompetences\Services;

use Modules\Core\Services\Traits\V1CompatibilityTrait;
use Modules\PkgCompetences\Services\Base\BaseMicroCompetenceService;

/**
 * Service métier MicroCompetence — architecture V3 (Base3Service + V1CompatibilityTrait).
 */
class MicroCompetenceService extends BaseMicroCompetenceService
{
    use V1CompatibilityTrait;
}
