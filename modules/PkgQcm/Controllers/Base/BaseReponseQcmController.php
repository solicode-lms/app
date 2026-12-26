<?php
// Gapp v3



namespace Modules\PkgQcm\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgQcm\App\Exports\ReponseQcmExport;
use Modules\PkgQcm\App\Imports\ReponseQcmImport;
use Modules\PkgQcm\App\Requests\ReponseQcmRequest;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\RealisationQcmService;
use Modules\PkgQcm\Services\ReponseQcmService;

/**
 * Contrôleur de base généré par Gapp pour l'entité ReponseQcm.
 *
 * @gapp-version V3
 */
class BaseReponseQcmController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'reponseQcm';
    protected string $viewPrefix = 'PkgQcm::reponseQcm';
    protected string $routePrefix = 'reponseQcms';
    protected string $bulkIdsKey = 'reponseQcm_ids';
    protected string $formRequestClass = ReponseQcmRequest::class;
    protected string $singularTranslationKey = 'PkgQcm::reponseQcm.singular';
    protected string $pluralTranslationKey = 'PkgQcm::reponseQcm.plural';

    protected array $filterableFields = ['realisation_qcm_id', 'question_id'];
    protected array $defaultFormValues = [
        'realisation_qcm_id' => '',
        'question_id' => '',
        'date_reponse' => '',
        'propositionReponses' => [],
        'realisationUaPrototypes' => [],
    ];

    protected ?string $exportClass = ReponseQcmExport::class;
    protected ?string $importClass = ReponseQcmImport::class;

    protected ReponseQcmService $reponseQcmService;
    protected RealisationQcmService $realisationQcmService;
    protected QuestionService $questionService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;

    /**
     * Initialise les services nécessaires à l'entité ReponseQcm et à ses sélecteurs relationnels.
     */
    public function __construct(
        ReponseQcmService $reponseQcmService,
        RealisationQcmService $realisationQcmService,
        QuestionService $questionService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService
    ) {
        parent::__construct();
        $this->service = $reponseQcmService;
        $this->reponseQcmService = $reponseQcmService;
        $this->realisationQcmService = $realisationQcmService;
        $this->questionService = $questionService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
    }

    /**
     * Crée un(e) reponseQcm validé(e) par `ReponseQcmRequest` via `CrudController::handleStore()`.
     */
    public function store(ReponseQcmRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) reponseQcm validé(e) par `ReponseQcmRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ReponseQcmRequest $request, string $id)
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
            'realisationQcms' => $this->realisationQcmService->allForSelect(),
            'questions' => $this->questionService->allForSelect(),
            'propositionReponses' => $this->propositionReponseService->allForSelect(),
            'realisationUaPrototypes' => $this->realisationUaPrototypeService->allForSelect(),
        ];
    }
}
