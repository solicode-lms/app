<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\App\Exports\CritereEvaluationExport;
use Modules\PkgCompetences\App\Imports\CritereEvaluationImport;
use Modules\PkgCompetences\App\Requests\CritereEvaluationRequest;
use Modules\PkgCompetences\Services\CritereEvaluationService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;

/**
 * Contrôleur de base généré par Gapp pour l'entité CritereEvaluation.
 *
 * @gapp-version V3
 */
class BaseCritereEvaluationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'critereEvaluation';
    protected string $viewPrefix = 'PkgCompetences::critereEvaluation';
    protected string $routePrefix = 'critereEvaluations';
    protected string $bulkIdsKey = 'critereEvaluation_ids';
    protected string $formRequestClass = CritereEvaluationRequest::class;
    protected string $singularTranslationKey = 'PkgCompetences::critereEvaluation.singular';
    protected string $pluralTranslationKey = 'PkgCompetences::critereEvaluation.plural';

    protected array $filterableFields = ['phase_evaluation_id', 'unite_apprentissage_id'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'intitule' => '',
        'bareme' => '',
        'phase_evaluation_id' => '',
        'unite_apprentissage_id' => '',
    ];

    protected ?string $exportClass = CritereEvaluationExport::class;
    protected ?string $importClass = CritereEvaluationImport::class;

    protected CritereEvaluationService $critereEvaluationService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected UniteApprentissageService $uniteApprentissageService;

    /**
     * Initialise les services nécessaires à l'entité CritereEvaluation et à ses sélecteurs relationnels.
     */
    public function __construct(
        CritereEvaluationService $critereEvaluationService,
        PhaseEvaluationService $phaseEvaluationService,
        UniteApprentissageService $uniteApprentissageService
    ) {
        parent::__construct();
        $this->service = $critereEvaluationService;
        $this->critereEvaluationService = $critereEvaluationService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->uniteApprentissageService = $uniteApprentissageService;
    }

    /**
     * Crée un(e) critereEvaluation validé(e) par `CritereEvaluationRequest` via `CrudController::handleStore()`.
     */
    public function store(CritereEvaluationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) critereEvaluation validé(e) par `CritereEvaluationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(CritereEvaluationRequest $request, string $id)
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
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
        ];
    }
}
