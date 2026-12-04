<?php
namespace Modules\PkgApprenants\Services;

use Modules\Core\Services\Traits\QueryV3Trait;
use Modules\PkgApprenants\Services\Base\BaseNationaliteService;

/**
 * Classe NationaliteService pour gérer la persistance de l'entité Nationalite.
 */
class NationaliteService extends BaseNationaliteService
{
    /**
     * Ajout du trait QueryV3Trait pour permettre l'interrogation et la pagination
     * stateless (sans dépendre de ViewStateService) dans le CRUD V3 de Nationalite,
     * tout en conservant intacte la classe générée BaseNationaliteService.
     */
    use QueryV3Trait;
}
