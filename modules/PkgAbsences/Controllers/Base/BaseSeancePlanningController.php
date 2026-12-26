<?php
// Gapp v3



namespace Modules\PkgAbsences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\App\Exports\SeancePlanningExport;
use Modules\PkgAbsences\App\Imports\SeancePlanningImport;
use Modules\PkgAbsences\App\Requests\SeancePlanningRequest;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SeancePlanning.
 *
 * @gapp-version V3
 */
class BaseSeancePlanningController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'seancePlanning';
    protected string $viewPrefix = 'PkgAbsences::seancePlanning';
    protected string $routePrefix = 'seancePlannings';
    protected string $bulkIdsKey = 'seancePlanning_ids';
    protected string $formRequestClass = SeancePlanningRequest::class;
    protected string $singularTranslationKey = 'PkgAbsences::seancePlanning.singular';
    protected string $pluralTranslationKey = 'PkgAbsences::seancePlanning.plural';

    protected array $filterableFields = ['emploi_temps_id', 'groupe_id'];
    protected array $nullableFields = ['remarque'];
    protected array $booleanFields = ['jour_semaine', 'est_confirmee'];
    protected array $defaultFormValues = [
        'emploi_temps_id' => '',
        'groupe_id' => '',
        'jour_semaine' => false,
        'code_seance' => '',
        'est_confirmee' => false,
        'remarque' => '',
    ];

    protected ?string $exportClass = SeancePlanningExport::class;
    protected ?string $importClass = SeancePlanningImport::class;

    protected SeancePlanningService $seancePlanningService;
    protected EmploiTempService $emploiTempService;
    protected GroupeService $groupeService;
    protected ApprenantService $apprenantService;

    /**
     * Initialise les services nécessaires à l'entité SeancePlanning et à ses sélecteurs relationnels.
     */
    public function __construct(
        SeancePlanningService $seancePlanningService,
        EmploiTempService $emploiTempService,
        GroupeService $groupeService,
        ApprenantService $apprenantService
    ) {
        parent::__construct();
        $this->service = $seancePlanningService;
        $this->seancePlanningService = $seancePlanningService;
        $this->emploiTempService = $emploiTempService;
        $this->groupeService = $groupeService;
        $this->apprenantService = $apprenantService;
    }

    /**
     * Crée un(e) seancePlanning validé(e) par `SeancePlanningRequest` via `CrudController::handleStore()`.
     */
    public function store(SeancePlanningRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) seancePlanning validé(e) par `SeancePlanningRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SeancePlanningRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'emploiTemps' => $this->emploiTempService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'seanceFormationPermissions' => $this->buildEntityPermissions('seanceFormation'),
            'apprenants' => $this->apprenantService->allForSelect(),
            'presencePermissions' => $this->buildEntityPermissions('presence'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->seancePlanningService->getRelationsSummary($item);
    }
}
