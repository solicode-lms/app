<?php
// Gapp v3



namespace Modules\PkgAbsences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\App\Exports\SeanceFormationExport;
use Modules\PkgAbsences\App\Imports\SeanceFormationImport;
use Modules\PkgAbsences\App\Requests\SeanceFormationRequest;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SeanceFormation.
 *
 * @gapp-version V3
 */
class BaseSeanceFormationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'seanceFormation';
    protected string $viewPrefix = 'PkgAbsences::seanceFormation';
    protected string $routePrefix = 'seanceFormations';
    protected string $bulkIdsKey = 'seanceFormation_ids';
    protected string $formRequestClass = SeanceFormationRequest::class;
    protected string $singularTranslationKey = 'PkgAbsences::seanceFormation.singular';
    protected string $pluralTranslationKey = 'PkgAbsences::seanceFormation.plural';

    protected array $filterableFields = ['seance_planning_id'];
    protected array $nullableFields = ['remarque'];
    protected array $booleanFields = ['est_cloturee', 'forcer_confirmation_apprenant', 'est_creee_automatiquement'];
    protected array $defaultFormValues = [
        'seance_planning_id' => '',
        'date_seance' => '',
        'remarque' => '',
        'est_cloturee' => false,
        'forcer_confirmation_apprenant' => false,
        'est_creee_automatiquement' => false,
    ];

    protected ?string $exportClass = SeanceFormationExport::class;
    protected ?string $importClass = SeanceFormationImport::class;

    protected SeanceFormationService $seanceFormationService;
    protected SeancePlanningService $seancePlanningService;
    protected ApprenantService $apprenantService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité SeanceFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        SeanceFormationService $seanceFormationService,
        SeancePlanningService $seancePlanningService,
        ApprenantService $apprenantService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $seanceFormationService;
        $this->seanceFormationService = $seanceFormationService;
        $this->seancePlanningService = $seancePlanningService;
        $this->apprenantService = $apprenantService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) seanceFormation validé(e) par `SeanceFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(SeanceFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) seanceFormation validé(e) par `SeanceFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SeanceFormationRequest $request, string $id)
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
            'seancePlannings' => $this->seancePlanningService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'presencePermissions' => $this->buildEntityPermissions('presence'),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->seanceFormationService->getRelationsSummary($item);
    }
}
