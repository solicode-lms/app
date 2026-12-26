<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\App\Exports\CompetenceExport;
use Modules\PkgCompetences\App\Imports\CompetenceImport;
use Modules\PkgCompetences\App\Requests\CompetenceRequest;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\ModuleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Competence.
 *
 * @gapp-version V3
 */
class BaseCompetenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'competence';
    protected string $viewPrefix = 'PkgCompetences::competence';
    protected string $routePrefix = 'competences';
    protected string $bulkIdsKey = 'competence_ids';
    protected string $formRequestClass = CompetenceRequest::class;
    protected string $singularTranslationKey = 'PkgCompetences::competence.singular';
    protected string $pluralTranslationKey = 'PkgCompetences::competence.plural';

    protected array $filterableFields = ['Module.Filiere_id', 'module_id'];
    protected array $nullableFields = ['mini_code', 'description'];
    protected array $defaultFormValues = [
        'code' => '',
        'mini_code' => '',
        'nom' => '',
        'module_id' => '',
        'description' => '',
    ];

    protected ?string $exportClass = CompetenceExport::class;
    protected ?string $importClass = CompetenceImport::class;

    protected CompetenceService $competenceService;
    protected ModuleService $moduleService;
    protected MicroCompetenceService $microCompetenceService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected FormateurService $formateurService;
    protected PhaseEvaluationService $phaseEvaluationService;

    /**
     * Initialise les services nécessaires à l'entité Competence et à ses sélecteurs relationnels.
     */
    public function __construct(
        CompetenceService $competenceService,
        ModuleService $moduleService,
        MicroCompetenceService $microCompetenceService,
        UniteApprentissageService $uniteApprentissageService,
        FormateurService $formateurService,
        PhaseEvaluationService $phaseEvaluationService
    ) {
        parent::__construct();
        $this->service = $competenceService;
        $this->competenceService = $competenceService;
        $this->moduleService = $moduleService;
        $this->microCompetenceService = $microCompetenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->formateurService = $formateurService;
        $this->phaseEvaluationService = $phaseEvaluationService;
    }

    /**
     * Crée un(e) competence validé(e) par `CompetenceRequest` via `CrudController::handleStore()`.
     */
    public function store(CompetenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) competence validé(e) par `CompetenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(CompetenceRequest $request, string $id)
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
            'modules' => $this->moduleService->all(),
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
        return $this->competenceService->getRelationsSummary($item);
    }
}
