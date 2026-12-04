<?php
namespace Modules\PkgApprenants\Services;

use Modules\Core\Services\Traits\StatelessQueryTrait;
use Modules\PkgApprenants\Services\Base\BaseNationaliteService;

/**
 * Classe NationaliteService pour gérer la persistance de l'entité Nationalite.
 */
class NationaliteService extends BaseNationaliteService
{
    /**
     * Ajout du trait StatelessQueryTrait pour permettre l'interrogation et la pagination
     * stateless (sans dépendre de ViewStateService) dans le CRUD de Nationalite,
     * tout en conservant intacte la classe générée BaseNationaliteService.
     */
    use StatelessQueryTrait;
}
