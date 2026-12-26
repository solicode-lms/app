<?php
// Gapp v3



namespace Modules\PkgQcm\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgQcm\App\Exports\QuestionExport;
use Modules\PkgQcm\App\Imports\QuestionImport;
use Modules\PkgQcm\App\Requests\QuestionRequest;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\QuestionService;
use Modules\PkgQcm\Services\RealisationQcmService;
use Modules\PkgQcm\Services\ReponseQcmService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Question.
 *
 * @gapp-version V3
 */
class BaseQuestionController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'question';
    protected string $viewPrefix = 'PkgQcm::question';
    protected string $routePrefix = 'questions';
    protected string $bulkIdsKey = 'question_ids';
    protected string $formRequestClass = QuestionRequest::class;
    protected string $singularTranslationKey = 'PkgQcm::question.singular';
    protected string $pluralTranslationKey = 'PkgQcm::question.plural';

    protected array $filterableFields = ['qcm_id', 'unite_apprentissage_id'];
    protected array $nullableFields = ['bareme', 'qcm_id', 'unite_apprentissage_id'];
    protected array $booleanFields = ['is_actif'];
    protected array $defaultFormValues = [
        'enonce' => '',
        'type' => '',
        'is_actif' => false,
        'bareme' => '',
        'qcm_id' => '',
        'unite_apprentissage_id' => '',
    ];

    protected ?string $exportClass = QuestionExport::class;
    protected ?string $importClass = QuestionImport::class;

    protected QuestionService $questionService;
    protected QcmService $qcmService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected ReponseQcmService $reponseQcmService;
    protected RealisationQcmService $realisationQcmService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;

    /**
     * Initialise les services nécessaires à l'entité Question et à ses sélecteurs relationnels.
     */
    public function __construct(
        QuestionService $questionService,
        QcmService $qcmService,
        UniteApprentissageService $uniteApprentissageService,
        ReponseQcmService $reponseQcmService,
        RealisationQcmService $realisationQcmService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService
    ) {
        parent::__construct();
        $this->service = $questionService;
        $this->questionService = $questionService;
        $this->qcmService = $qcmService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->reponseQcmService = $reponseQcmService;
        $this->realisationQcmService = $realisationQcmService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
    }

    /**
     * Crée un(e) question validé(e) par `QuestionRequest` via `CrudController::handleStore()`.
     */
    public function store(QuestionRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) question validé(e) par `QuestionRequest` via `CrudController::handleUpdate()`.
     */
    public function update(QuestionRequest $request, string $id)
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
            'qcms' => $this->qcmService->allForSelect(),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'reponseQcms' => $this->reponseQcmService->allForSelect(),
            'propositionReponsePermissions' => $this->buildEntityPermissions('propositionReponse'),
            'realisationQcms' => $this->realisationQcmService->allForSelect(),
            'propositionReponses' => $this->propositionReponseService->allForSelect(),
            'realisationUaPrototypes' => $this->realisationUaPrototypeService->allForSelect(),
            'reponseQcmPermissions' => $this->buildEntityPermissions('reponseQcm'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->questionService->getRelationsSummary($item);
    }
}
