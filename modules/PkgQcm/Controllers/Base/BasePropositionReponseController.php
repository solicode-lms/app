<?php
// Gapp v3



namespace Modules\PkgQcm\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgQcm\App\Exports\PropositionReponseExport;
use Modules\PkgQcm\App\Imports\PropositionReponseImport;
use Modules\PkgQcm\App\Requests\PropositionReponseRequest;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\ReponseQcmService;

/**
 * Contrôleur de base généré par Gapp pour l'entité PropositionReponse.
 *
 * @gapp-version V3
 */
class BasePropositionReponseController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'propositionReponse';
    protected string $viewPrefix = 'PkgQcm::propositionReponse';
    protected string $routePrefix = 'propositionReponses';
    protected string $bulkIdsKey = 'propositionReponse_ids';
    protected string $formRequestClass = PropositionReponseRequest::class;
    protected string $singularTranslationKey = 'PkgQcm::propositionReponse.singular';
    protected string $pluralTranslationKey = 'PkgQcm::propositionReponse.plural';

    protected array $filterableFields = ['question_id'];
    protected array $booleanFields = ['is_correcte'];
    protected array $defaultFormValues = [
        'libelle' => '',
        'is_correcte' => false,
        'question_id' => '',
    ];

    protected ?string $exportClass = PropositionReponseExport::class;
    protected ?string $importClass = PropositionReponseImport::class;

    protected PropositionReponseService $propositionReponseService;
    protected QuestionService $questionService;
    protected ReponseQcmService $reponseQcmService;

    /**
     * Initialise les services nécessaires à l'entité PropositionReponse et à ses sélecteurs relationnels.
     */
    public function __construct(
        PropositionReponseService $propositionReponseService,
        QuestionService $questionService,
        ReponseQcmService $reponseQcmService
    ) {
        parent::__construct();
        $this->service = $propositionReponseService;
        $this->propositionReponseService = $propositionReponseService;
        $this->questionService = $questionService;
        $this->reponseQcmService = $reponseQcmService;
    }

    /**
     * Crée un(e) propositionReponse validé(e) par `PropositionReponseRequest` via `CrudController::handleStore()`.
     */
    public function store(PropositionReponseRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) propositionReponse validé(e) par `PropositionReponseRequest` via `CrudController::handleUpdate()`.
     */
    public function update(PropositionReponseRequest $request, string $id)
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
            'questions' => $this->questionService->allForSelect(),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
        ];
    }
}
