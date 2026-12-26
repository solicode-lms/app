<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\App\Exports\ModuleExport;
use Modules\PkgFormation\App\Imports\ModuleImport;
use Modules\PkgFormation\App\Requests\ModuleRequest;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\ModuleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Module.
 *
 * @gapp-version V3
 */
class BaseModuleController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'module';
    protected string $viewPrefix = 'PkgFormation::module';
    protected string $routePrefix = 'modules';
    protected string $bulkIdsKey = 'module_ids';
    protected string $formRequestClass = ModuleRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::module.singular';
    protected string $pluralTranslationKey = 'PkgFormation::module.plural';

    protected array $filterableFields = ['filiere_id'];
    protected array $nullableFields = ['description'];
    protected array $booleanFields = ['isHaveUa'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
        'masse_horaire' => '',
        'filiere_id' => '',
        'isHaveUa' => false,
    ];

    protected ?string $exportClass = ModuleExport::class;
    protected ?string $importClass = ModuleImport::class;

    protected ModuleService $moduleService;
    protected FiliereService $filiereService;
    protected CompetenceService $competenceService;
    protected MicroCompetenceService $microCompetenceService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected FormateurService $formateurService;
    protected PhaseEvaluationService $phaseEvaluationService;

    /**
     * Initialise les services nécessaires à l'entité Module et à ses sélecteurs relationnels.
     */
    public function __construct(
        ModuleService $moduleService,
        FiliereService $filiereService,
        CompetenceService $competenceService,
        MicroCompetenceService $microCompetenceService,
        UniteApprentissageService $uniteApprentissageService,
        FormateurService $formateurService,
        PhaseEvaluationService $phaseEvaluationService
    ) {
        parent::__construct();
        $this->service = $moduleService;
        $this->moduleService = $moduleService;
        $this->filiereService = $filiereService;
        $this->competenceService = $competenceService;
        $this->microCompetenceService = $microCompetenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->formateurService = $formateurService;
        $this->phaseEvaluationService = $phaseEvaluationService;
    }

    /**
     * Crée un(e) module validé(e) par `ModuleRequest` via `CrudController::handleStore()`.
     */
    public function store(ModuleRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) module validé(e) par `ModuleRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ModuleRequest $request, string $id)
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
            'filieres' => $this->filiereService->all(),
            'modules' => $this->moduleService->all(),
            'competencePermissions' => $this->buildEntityPermissions('competence'),
            'competences' => $this->competenceService->all(),
            'microCompetencePermissions' => $this->buildEntityPermissions('microCompetence'),
            'microCompetences' => $this->microCompetenceService->all(),
            'uniteApprentissagePermissions' => $this->buildEntityPermissions('uniteApprentissage'),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'formateurs' => $this->formateurService->all(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'critereEvaluationPermissions' => $this->buildEntityPermissions('critereEvaluation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->moduleService->getRelationsSummary($item);
    }
}
