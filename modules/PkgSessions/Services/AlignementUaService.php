<?php
namespace Modules\PkgSessions\Services;
use Modules\PkgSessions\Services\Base\BaseAlignementUaService;
use Modules\PkgSessions\Services\Traits\AlignementUa\AlignementUaWidgetPlanificationTrait;

/**
 * Classe AlignementUaService pour gérer la persistance de l'entité AlignementUa.
 */
class AlignementUaService extends BaseAlignementUaService
{
    use AlignementUaWidgetPlanificationTrait;
}
