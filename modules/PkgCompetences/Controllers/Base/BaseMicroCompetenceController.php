<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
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
    protected FormateurService $formateurService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ApprenantService $apprenantService;
    protected RealisationCompetenceService $realisationCompetenceService;
    protected UniteApprentissageService $uniteApprentissageService;

    /**
     * Initialise les services nécessaires à l'entité MicroCompetence et à ses sélecteurs relationnels.
     */
    public function __construct(
        MicroCompetenceService $microCompetenceService,
        CompetenceService $competenceService,
        FormateurService $formateurService,
        PhaseEvaluationService $phaseEvaluationService,
        ApprenantService $apprenantService,
        RealisationCompetenceService $realisationCompetenceService,
        UniteApprentissageService $uniteApprentissageService
    ) {
        parent::__construct();
        $this->service = $microCompetenceService;
        $this->microCompetenceService = $microCompetenceService;
        $this->competenceService = $competenceService;
        $this->formateurService = $formateurService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->apprenantService = $apprenantService;
        $this->realisationCompetenceService = $realisationCompetenceService;
        $this->uniteApprentissageService = $uniteApprentissageService;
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
            'competences' => $this->competenceService->allForSelect(),
            'uniteApprentissagePermissions' => $this->buildEntityPermissions('uniteApprentissage'),
            'formateurs' => $this->formateurService->allForSelect(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'phaseEvaluations' => $this->phaseEvaluationService->allForSelect(),
            'critereEvaluationPermissions' => $this->buildEntityPermissions('critereEvaluation'),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetences' => $this->realisationCompetenceService->allForSelect(),
            'realisationMicroCompetencePermissions' => $this->buildEntityPermissions('realisationMicroCompetence'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'etatRealisationUas' => EtatRealisationUa::with('sysColor')->orderBy('ordre')->get(),
            'realisationUaPermissions' => $this->buildEntityPermissions('realisationUa'),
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
