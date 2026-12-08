<?php
namespace Modules\PkgTableauBord\Services;
use Modules\PkgTableauBord\Services\Base\BaseLogActiviteFormateurService;
use Modules\PkgTableauBord\Services\Traits\LogActiviteFormateur\LogActiviteFormateurWidgetChargeTrait;

/**
 * Classe LogActiviteFormateurService pour gérer la persistance de l'entité LogActiviteFormateur.
 */
class LogActiviteFormateurService extends BaseLogActiviteFormateurService
{
    use LogActiviteFormateurWidgetChargeTrait;
}
