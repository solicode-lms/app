<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgEvaluateurs\App\Exports\EvaluationRealisationProjetExport;
use Modules\PkgEvaluateurs\App\Imports\EvaluationRealisationProjetImport;
use Modules\PkgEvaluateurs\App\Requests\EvaluationRealisationProjetRequest;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgEvaluateurs\Services\EtatEvaluationProjetService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgEvaluateurs\Services\EvaluationRealisationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EvaluationRealisationProjet.
 *
 * @gapp-version V3
 */
class BaseEvaluationRealisationProjetController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'embedded_crud';

    protected string $entitySlug = 'evaluationRealisationProjet';
    protected string $viewPrefix = 'PkgEvaluateurs::evaluationRealisationProjet';
    protected string $routePrefix = 'evaluationRealisationProjets';
    protected string $bulkIdsKey = 'evaluationRealisationProjet_ids';
    protected string $formRequestClass = EvaluationRealisationProjetRequest::class;
    protected string $singularTranslationKey = 'PkgEvaluateurs::evaluationRealisationProjet.singular';
    protected string $pluralTranslationKey = 'PkgEvaluateurs::evaluationRealisationProjet.plural';

    protected array $filterableFields = ['realisation_projet_id', 'evaluateur_id', 'etat_evaluation_projet_id'];
    protected array $nullableFields = ['etat_evaluation_projet_id', 'remarques'];
    protected array $defaultFormValues = [
        'realisation_projet_id' => '',
        'evaluateur_id' => '',
        'date_evaluation' => '',
        'etat_evaluation_projet_id' => '',
        'remarques' => '',
    ];

    protected ?string $exportClass = EvaluationRealisationProjetExport::class;
    protected ?string $importClass = EvaluationRealisationProjetImport::class;

    protected EvaluationRealisationProjetService $evaluationRealisationProjetService;
    protected RealisationProjetService $realisationProjetService;
    protected EvaluateurService $evaluateurService;
    protected EtatEvaluationProjetService $etatEvaluationProjetService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité EvaluationRealisationProjet et à ses sélecteurs relationnels.
     */
    public function __construct(
        EvaluationRealisationProjetService $evaluationRealisationProjetService,
        RealisationProjetService $realisationProjetService,
        EvaluateurService $evaluateurService,
        EtatEvaluationProjetService $etatEvaluationProjetService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $evaluationRealisationProjetService;
        $this->evaluationRealisationProjetService = $evaluationRealisationProjetService;
        $this->realisationProjetService = $realisationProjetService;
        $this->evaluateurService = $evaluateurService;
        $this->etatEvaluationProjetService = $etatEvaluationProjetService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) evaluationRealisationProjet validé(e) par `EvaluationRealisationProjetRequest` via `CrudController::handleStore()`.
     */
    public function store(EvaluationRealisationProjetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) evaluationRealisationProjet validé(e) par `EvaluationRealisationProjetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EvaluationRealisationProjetRequest $request, string $id)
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
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'etatEvaluationProjets' => EtatEvaluationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'evaluationRealisationTachePermissions' => $this->buildEntityPermissions('evaluationRealisationTache'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->evaluationRealisationProjetService->getRelationsSummary($item);
    }
}
