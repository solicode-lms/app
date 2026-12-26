<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgCompetences\App\Exports\UniteApprentissageExport;
use Modules\PkgCompetences\App\Imports\UniteApprentissageImport;
use Modules\PkgCompetences\App\Requests\UniteApprentissageRequest;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgQcm\Services\PropositionReponseService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgQcm\Services\RealisationQcmService;
use Modules\PkgQcm\Services\ReponseQcmService;

/**
 * Contrôleur de base généré par Gapp pour l'entité UniteApprentissage.
 *
 * @gapp-version V3
 */
class BaseUniteApprentissageController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'uniteApprentissage';
    protected string $viewPrefix = 'PkgCompetences::uniteApprentissage';
    protected string $routePrefix = 'uniteApprentissages';
    protected string $bulkIdsKey = 'uniteApprentissage_ids';
    protected string $formRequestClass = UniteApprentissageRequest::class;
    protected string $singularTranslationKey = 'PkgCompetences::uniteApprentissage.singular';
    protected string $pluralTranslationKey = 'PkgCompetences::uniteApprentissage.plural';

    protected array $filterableFields = ['MicroCompetence.Competence.Module.filiere_id', 'micro_competence_id'];
    protected array $nullableFields = ['code', 'lien', 'description'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'code' => '',
        'type_ua' => '',
        'nom' => '',
        'micro_competence_id' => '',
        'lien' => '',
        'description' => '',
    ];

    protected ?string $exportClass = UniteApprentissageExport::class;
    protected ?string $importClass = UniteApprentissageImport::class;

    protected UniteApprentissageService $uniteApprentissageService;
    protected MicroCompetenceService $microCompetenceService;
    protected FormateurService $formateurService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected QcmService $qcmService;
    protected ReponseQcmService $reponseQcmService;
    protected RealisationQcmService $realisationQcmService;
    protected PropositionReponseService $propositionReponseService;
    protected RealisationUaPrototypeService $realisationUaPrototypeService;

    /**
     * Initialise les services nécessaires à l'entité UniteApprentissage et à ses sélecteurs relationnels.
     */
    public function __construct(
        UniteApprentissageService $uniteApprentissageService,
        MicroCompetenceService $microCompetenceService,
        FormateurService $formateurService,
        PhaseEvaluationService $phaseEvaluationService,
        QcmService $qcmService,
        ReponseQcmService $reponseQcmService,
        RealisationQcmService $realisationQcmService,
        PropositionReponseService $propositionReponseService,
        RealisationUaPrototypeService $realisationUaPrototypeService
    ) {
        parent::__construct();
        $this->service = $uniteApprentissageService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->microCompetenceService = $microCompetenceService;
        $this->formateurService = $formateurService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->qcmService = $qcmService;
        $this->reponseQcmService = $reponseQcmService;
        $this->realisationQcmService = $realisationQcmService;
        $this->propositionReponseService = $propositionReponseService;
        $this->realisationUaPrototypeService = $realisationUaPrototypeService;
    }

    /**
     * Crée un(e) uniteApprentissage validé(e) par `UniteApprentissageRequest` via `CrudController::handleStore()`.
     */
    public function store(UniteApprentissageRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) uniteApprentissage validé(e) par `UniteApprentissageRequest` via `CrudController::handleUpdate()`.
     */
    public function update(UniteApprentissageRequest $request, string $id)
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
            'microCompetences' => $this->microCompetenceService->allForSelect(),
            'formateurs' => $this->formateurService->allForSelect(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'phaseEvaluations' => $this->phaseEvaluationService->allForSelect(),
            'critereEvaluationPermissions' => $this->buildEntityPermissions('critereEvaluation'),
            'qcms' => $this->qcmService->allForSelect(),
            'questionPermissions' => $this->buildEntityPermissions('question'),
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
        return $this->uniteApprentissageService->getRelationsSummary($item);
    }
}
