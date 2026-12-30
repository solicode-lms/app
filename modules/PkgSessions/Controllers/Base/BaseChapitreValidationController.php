<?php
// Gapp v3



namespace Modules\PkgSessions\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgSessions\App\Exports\ChapitreValidationExport;
use Modules\PkgSessions\App\Imports\ChapitreValidationImport;
use Modules\PkgSessions\App\Requests\ChapitreValidationRequest;
use Modules\PkgSessions\Services\ChapitreValidationService;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ChapitreValidation.
 *
 * @gapp-version V3
 */
class BaseChapitreValidationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'chapitreValidation';
    protected string $viewPrefix = 'PkgSessions::chapitreValidation';
    protected string $routePrefix = 'chapitreValidations';
    protected string $bulkIdsKey = 'chapitreValidation_ids';
    protected string $formRequestClass = ChapitreValidationRequest::class;
    protected string $singularTranslationKey = 'PkgSessions::chapitreValidation.singular';
    protected string $pluralTranslationKey = 'PkgSessions::chapitreValidation.plural';

    protected array $filterableFields = ['chapitre_id', 'workflow_validation_session_id', 'user_id', 'formateur_id'];
    protected array $nullableFields = ['formateur_id', 'validated_at', 'remarques'];
    protected array $defaultFormValues = [
        'chapitre_id' => '',
        'workflow_validation_session_id' => '',
        'user_id' => '',
        'formateur_id' => '',
        'validated_at' => '',
        'remarques' => '',
    ];

    protected ?string $exportClass = ChapitreValidationExport::class;
    protected ?string $importClass = ChapitreValidationImport::class;

    protected ChapitreValidationService $chapitreValidationService;
    protected ChapitreService $chapitreService;
    protected WorkflowValidationSessionService $workflowValidationSessionService;
    protected UserService $userService;
    protected FormateurService $formateurService;

    /**
     * Initialise les services nécessaires à l'entité ChapitreValidation et à ses sélecteurs relationnels.
     */
    public function __construct(
        ChapitreValidationService $chapitreValidationService,
        ChapitreService $chapitreService,
        WorkflowValidationSessionService $workflowValidationSessionService,
        UserService $userService,
        FormateurService $formateurService
    ) {
        parent::__construct();
        $this->service = $chapitreValidationService;
        $this->chapitreValidationService = $chapitreValidationService;
        $this->chapitreService = $chapitreService;
        $this->workflowValidationSessionService = $workflowValidationSessionService;
        $this->userService = $userService;
        $this->formateurService = $formateurService;
    }

    /**
     * Crée un(e) chapitreValidation validé(e) par `ChapitreValidationRequest` via `CrudController::handleStore()`.
     */
    public function store(ChapitreValidationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) chapitreValidation validé(e) par `ChapitreValidationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ChapitreValidationRequest $request, string $id)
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
            'chapitres' => $this->chapitreService->allForSelect(),
            'workflowValidationSessions' => $this->workflowValidationSessionService->allForSelect(),
            'users' => $this->userService->allForSelect(),
            'formateurs' => $this->formateurService->allForSelect(),
        ];
    }
}
