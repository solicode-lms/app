<?php

namespace Modules\PkgAbsences\Services;

use Modules\PkgAbsences\Services\Base\BasePresenceService;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceActionsTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceFilterTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceStateTrait;

/**
 * Service de gestion des présences et absences.
 *
 * @uses PresenceActionsTrait Initialisation, confirmation apprenant, validation formateur et clôture
 * @uses PresenceStateTrait Calcul dynamique des 4 états et indicateur d'activité
 * @uses PresenceFilterTrait Filtres TableUI/FilterUI et cloisonnement par rôle
 */
class PresenceService extends BasePresenceService
{
    use PresenceActionsTrait;
    use PresenceStateTrait;
    use PresenceFilterTrait;

    protected array $index_with_relations = [
        'apprenant',
        'seanceFormation.seancePlanning.groupe',
        'seanceFormation.seancePlanning.emploiTemps.formateur',
    ];
}
