<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgCompetences\App\Exports\MicroCompetenceExport;
use Modules\PkgCompetences\App\Imports\MicroCompetenceImport;
use Modules\PkgCompetences\App\Requests\MicroCompetenceRequest;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\FormateurService;

/**
 * Contrôleur de base généré par Gapp pour l'entité MicroCompetence.
 *
 * @gapp-version V3
 */
class BaseMicroCompetenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'microCompetence';
    protected string $viewPrefix = 'PkgCompetences::microCompetence';
    protected string $routePrefix = 'microCompetences';
    protected string $bulkIdsKey = 'microCompetence_ids';
    protected string $formRequestClass = MicroCompetenceRequest::class;
    protected string $singularTranslationKey = 'PkgCompetences::microCompetence.singular';
    protected string $pluralTranslationKey = 'PkgCompetences::microCompetence.plural';

    protected array $filterableFields = ['competence.module.filiere_id', 'competence_id'];
    protected array $nullableFields = ['sous_titre', 'competence_id', 'lien', 'description'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'code' => '',
        'titre' => '',
        'sous_titre' => '',
        'competence_id' => '',
        'lien' => '',
        'description' => '',
    ];

    protected ?string $exportClass = MicroCompetenceExport::class;
    protected ?string $importClass = MicroCompetenceImport::class;

    protected MicroCompetenceService $microCompetenceService;
    protected CompetenceService $competenceService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected FormateurService $formateurService;
    protected PhaseEvaluationService $phaseEvaluationService;

    /**
     * Initialise les services nécessaires à l'entité MicroCompetence et à ses sélecteurs relationnels.
     */
    public function __construct(
        MicroCompetenceService $microCompetenceService,
        CompetenceService $competenceService,
        UniteApprentissageService $uniteApprentissageService,
        FormateurService $formateurService,
        PhaseEvaluationService $phaseEvaluationService
    ) {
        parent::__construct();
        $this->service = $microCompetenceService;
        $this->microCompetenceService = $microCompetenceService;
        $this->competenceService = $competenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->formateurService = $formateurService;
        $this->phaseEvaluationService = $phaseEvaluationService;
    }

    /**
     * Crée un(e) microCompetence validé(e) par `MicroCompetenceRequest` via `CrudController::handleStore()`.
     */
    public function store(MicroCompetenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) microCompetence validé(e) par `MicroCompetenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(MicroCompetenceRequest $request, string $id)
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
            'competences' => $this->competenceService->all(),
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
        return $this->microCompetenceService->getRelationsSummary($item);
    }
}
