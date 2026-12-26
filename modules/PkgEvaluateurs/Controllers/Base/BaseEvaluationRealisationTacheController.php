<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgEvaluateurs\App\Exports\EvaluationRealisationTacheExport;
use Modules\PkgEvaluateurs\App\Imports\EvaluationRealisationTacheImport;
use Modules\PkgEvaluateurs\App\Requests\EvaluationRealisationTacheRequest;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EvaluationRealisationTache.
 *
 * @gapp-version V3
 */
class BaseEvaluationRealisationTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'evaluationRealisationTache';
    protected string $viewPrefix = 'PkgEvaluateurs::evaluationRealisationTache';
    protected string $routePrefix = 'evaluationRealisationTaches';
    protected string $bulkIdsKey = 'evaluationRealisationTache_ids';
    protected string $formRequestClass = EvaluationRealisationTacheRequest::class;
    protected string $singularTranslationKey = 'PkgEvaluateurs::evaluationRealisationTache.singular';
    protected string $pluralTranslationKey = 'PkgEvaluateurs::evaluationRealisationTache.plural';

    protected array $filterableFields = ['realisation_tache_id', 'evaluateur_id', 'evaluation_realisation_projet_id'];
    protected array $nullableFields = ['note', 'message', 'evaluation_realisation_projet_id'];
    protected array $defaultFormValues = [
        'realisation_tache_id' => '',
        'evaluateur_id' => '',
        'note' => '',
        'message' => '',
        'evaluation_realisation_projet_id' => '',
    ];

    protected ?string $exportClass = EvaluationRealisationTacheExport::class;
    protected ?string $importClass = EvaluationRealisationTacheImport::class;

    protected EvaluationRealisationTacheService $evaluationRealisationTacheService;
    protected RealisationTacheService $realisationTacheService;
    protected EvaluateurService $evaluateurService;
    protected EvaluationRealisationProjetService $evaluationRealisationProjetService;

    /**
     * Initialise les services nécessaires à l'entité EvaluationRealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        EvaluationRealisationTacheService $evaluationRealisationTacheService,
        RealisationTacheService $realisationTacheService,
        EvaluateurService $evaluateurService,
        EvaluationRealisationProjetService $evaluationRealisationProjetService
    ) {
        parent::__construct();
        $this->service = $evaluationRealisationTacheService;
        $this->evaluationRealisationTacheService = $evaluationRealisationTacheService;
        $this->realisationTacheService = $realisationTacheService;
        $this->evaluateurService = $evaluateurService;
        $this->evaluationRealisationProjetService = $evaluationRealisationProjetService;
    }

    /**
     * Crée un(e) evaluationRealisationTache validé(e) par `EvaluationRealisationTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(EvaluationRealisationTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) evaluationRealisationTache validé(e) par `EvaluationRealisationTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EvaluationRealisationTacheRequest $request, string $id)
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
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'evaluationRealisationProjets' => $this->evaluationRealisationProjetService->allForSelect(),
        ];
    }
}
