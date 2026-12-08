<?php
namespace Modules\PkgTableauBord\Services;
use Modules\PkgTableauBord\Services\Base\BaseRemediationService;
use Modules\PkgTableauBord\Services\Traits\Remediation\RemediationWidgetInterventionTrait;

/**
 * Classe RemediationService pour gérer la persistance de l'entité Remediation.
 */
class RemediationService extends BaseRemediationService
{
    use RemediationWidgetInterventionTrait;
}
