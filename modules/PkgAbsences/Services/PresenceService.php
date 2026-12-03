<?php

namespace Modules\PkgAbsences\Services;

use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\Base\BasePresenceService;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceActionsTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceFilterTrait;
use Modules\PkgAbsences\Services\Traits\Presence\PresenceStateTrait;
use Modules\PkgApprenants\Models\Apprenant;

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

    protected ?int $tableRefreshInterval = 3000;

    protected array $index_with_relations = [
        'apprenant',
        'seanceFormation.seancePlanning.groupe',
        'seanceFormation.seancePlanning.emploiTemps.formateur',
    ];

    /**
     * Trie par défaut par nom d'apprenant (nom, prénom croissants) puis par date de séance décroissante.
     */
    public function defaultSort($query)
    {
        return $query
            ->orderBy(
                Apprenant::withoutGlobalScopes()
                    ->select('nom')
                    ->whereColumn('apprenants.id', 'presences.apprenant_id')
                    ->limit(1),
                'asc'
            )
            ->orderBy(
                Apprenant::withoutGlobalScopes()
                    ->select('prenom')
                    ->whereColumn('apprenants.id', 'presences.apprenant_id')
                    ->limit(1),
                'asc'
            )
            ->orderBy(
                SeanceFormation::select('date_seance')
                    ->whereColumn('seance_formations.id', 'presences.seance_formation_id')
                    ->limit(1),
                'desc'
            )
            ->orderBy('presences.id', 'desc');
    }

    public function prepareDataForIndexView(array $params = []): array
    {
        $data = parent::prepareDataForIndexView($params);
        $interval = $this->getTableRefreshInterval();
        $data['tableRefreshInterval'] = $interval;
        $data['presence_compact_value']['tableRefreshInterval'] = $interval;

        return $data;
    }
}
